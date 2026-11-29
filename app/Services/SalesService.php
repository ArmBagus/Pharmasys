<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\BranchSetting;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SalesService
{
    public function getSaleDateColumn(): string
    {
        if (Schema::hasColumn('sales', 'sale_date')) {
            return 'sale_date';
        }

        if (Schema::hasColumn('sales', 'transaction_date')) {
            return 'transaction_date';
        }

        return 'created_at';
    }

    public function getPosProducts(int $branchId, int $companyId): Collection
    {
        $today = now()->toDateString();

        $batchesByProduct = ProductBatch::where('branch_id', $branchId)
            ->where('quantity_remaining', '>', 0)
            ->whereDate('expiry_date', '>', $today)
            ->whereIn('status', ['active', 'near_expiry'])
            ->orderBy('expiry_date', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->groupBy('product_id');

        return Product::where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('product_name')
            ->get()
            ->map(function (Product $product) use ($batchesByProduct) {
                $productBatches = $batchesByProduct->get($product->id, collect());
                $availableStock = (int) $productBatches->sum('quantity_remaining');
                $nearestBatch = $productBatches->first();

                return [
                    'id' => $product->id,
                    'product_code' => $product->product_code,
                    'product_name' => $product->product_name,
                    'generic_name' => $product->generic_name,
                    'unit' => $product->unit,
                    'selling_price' => (float) $product->selling_price,
                    'is_core_product' => (bool) $product->is_core_product,
                    'available_stock' => $availableStock,
                    'nearest_batch' => $nearestBatch ? [
                        'batch_number' => $nearestBatch->batch_number,
                        'expiry_date' => \Illuminate\Support\Carbon::parse($nearestBatch->expiry_date)->format('d M Y'),
                        'qty' => (int) $nearestBatch->quantity_remaining,
                    ] : null,
                    'batches' => $productBatches->map(fn($b) => [
                        'batch_number' => $b->batch_number,
                        'expiry_date' => \Illuminate\Support\Carbon::parse($b->expiry_date)->format('d M Y'),
                        'qty' => (int) $b->quantity_remaining,
                    ])->values(),
                ];
            });
    }

    public function createSale(array $data, int $branchId, int $userId, ?string $ipAddress = null): Sale
    {
        return DB::transaction(function () use ($data, $branchId, $userId, $ipAddress) {
            $today = now()->toDateString();
            $invoiceNumber = $this->generateInvoiceNumber($branchId);
            $subtotal = 0.0;
            $allocatedLines = [];

            $groupedItems = [];
            foreach ($data['items'] as $row) {
                $pid = (int) $row['product_id'];
                if (!isset($groupedItems[$pid])) {
                    $groupedItems[$pid] = [
                        'product_id' => $pid,
                        'quantity' => 0,
                        'discount_pct' => (float) ($row['discount_pct'] ?? 0),
                    ];
                }
                $groupedItems[$pid]['quantity'] += (int) $row['quantity'];
            }

            foreach ($groupedItems as $itemInput) {
                $product = Product::findOrFail($itemInput['product_id']);
                $neededQty = $itemInput['quantity'];
                $discountPct = $itemInput['discount_pct'];
                $unitPrice = (float) $product->selling_price;

                $batches = ProductBatch::where('branch_id', $branchId)
                    ->where('product_id', $product->id)
                    ->where('quantity_remaining', '>', 0)
                    ->whereDate('expiry_date', '>', $today)
                    ->whereIn('status', ['active', 'near_expiry'])
                    ->orderBy('expiry_date', 'asc')
                    ->orderBy('id', 'asc')
                    ->lockForUpdate()
                    ->get();

                $totalAvailable = (int) $batches->sum('quantity_remaining');
                if ($totalAvailable < $neededQty) {
                    throw ValidationException::withMessages([
                        'items' => "Stok FEFO aktif untuk {$product->product_name} tidak mencukupi (Tersedia: {$totalAvailable} {$product->unit}, Diminta: {$neededQty} {$product->unit}).",
                    ]);
                }

                $remainingToAllocate = $neededQty;
                foreach ($batches as $batch) {
                    if ($remainingToAllocate <= 0) {
                        break;
                    }

                    $takeQty = min($remainingToAllocate, (int) $batch->quantity_remaining);
                    $lineGross = $takeQty * $unitPrice;
                    $lineDiscount = $lineGross * ($discountPct / 100);
                    $lineSubtotal = round($lineGross - $lineDiscount, 2);
                    $subtotal += $lineSubtotal;

                    $allocatedLines[] = [
                        'product' => $product,
                        'batch' => $batch,
                        'quantity' => $takeQty,
                        'unit_price' => $unitPrice,
                        'discount_pct' => $discountPct,
                        'subtotal' => $lineSubtotal,
                    ];

                    $remainingToAllocate -= $takeQty;
                }
            }

            $headerDiscount = (float) ($data['discount_amount'] ?? 0);
            $taxAmount = (float) ($data['tax_amount'] ?? 0);
            $totalAmount = max(0, round(($subtotal - $headerDiscount) + $taxAmount, 2));
            $amountPaid = (float) $data['amount_paid'];

            if ($data['payment_method'] === 'cash' && $amountPaid < $totalAmount) {
                throw ValidationException::withMessages([
                    'amount_paid' => 'Nominal tunai yang dibayarkan kurang dari Total Tagihan (Rp ' . number_format($totalAmount, 0, ',', '.') . ').',
                ]);
            }

            $effectivePaid = $data['payment_method'] === 'cash' ? $amountPaid : max($amountPaid, $totalAmount);
            $changeAmount = max(0, round($effectivePaid - $totalAmount, 2));

            $existingSaleCols = Schema::getColumnListing('sales');
            $salePayload = [
                'branch_id' => $branchId,
                'customer_name' => trim($data['customer_name'] ?? '') ?: 'Pelanggan Umum',
                'payment_method' => $data['payment_method'],
                'subtotal' => $subtotal,
                'discount_amount' => $headerDiscount,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'change_amount' => $changeAmount,
                'status' => 'completed',
                'notes' => $data['notes'] ?? null,
            ];

            $dateCol = $this->getSaleDateColumn();
            if ($dateCol !== 'created_at') {
                $salePayload[$dateCol] = now();
            }

            foreach (['cashier_id', 'user_id', 'created_by'] as $col) {
                if (in_array($col, $existingSaleCols, true)) {
                    $salePayload[$col] = $userId;
                    break;
                }
            }

            foreach (['invoice_number', 'sale_number', 'transaction_number', 'code'] as $col) {
                if (in_array($col, $existingSaleCols, true)) {
                    $salePayload[$col] = $invoiceNumber;
                    break;
                }
            }

            foreach (['amount_paid', 'paid_amount', 'cash_received'] as $col) {
                if (in_array($col, $existingSaleCols, true)) {
                    $salePayload[$col] = $effectivePaid;
                    break;
                }
            }

            $salePayload = array_intersect_key($salePayload, array_flip($existingSaleCols));
            $sale = Sale::create($salePayload);

            $existingItemCols = Schema::getColumnListing('sale_items');

            foreach ($allocatedLines as $line) {
                /** @var ProductBatch $batch */
                $batch = $line['batch'];
                /** @var Product $product */
                $product = $line['product'];
                $takeQty = $line['quantity'];

                $itemPayload = [
                    'product_id' => $product->id,
                    'quantity' => $takeQty,
                    'unit_price' => $line['unit_price'],
                    'discount_pct' => $line['discount_pct'],
                    'subtotal' => $line['subtotal'],
                ];

                if (in_array('batch_id', $existingItemCols, true)) {
                    $itemPayload['batch_id'] = $batch->id;
                } elseif (in_array('product_batch_id', $existingItemCols, true)) {
                    $itemPayload['product_batch_id'] = $batch->id;
                }

                if (in_array('cost_price', $existingItemCols, true)) {
                    $itemPayload['cost_price'] = $batch->purchase_price;
                }

                $itemPayload = array_intersect_key($itemPayload, array_flip($existingItemCols));
                $sale->items()->create($itemPayload);

                $batch->quantity_remaining = max(0, (int) $batch->quantity_remaining - $takeQty);
                if ($batch->quantity_remaining === 0) {
                    $batch->status = 'depleted';
                }
                $batch->save();

                $balanceAfter = (int) ProductBatch::where('branch_id', $branchId)
                    ->where('product_id', $product->id)
                    ->sum('quantity_remaining');

                StockMovement::create([
                    'branch_id' => $branchId,
                    'product_id' => $product->id,
                    'batch_id' => $batch->id,
                    'created_by' => $userId,
                    'movement_type' => 'OUT',
                    'reference_type' => 'sales',
                    'reference_id' => $sale->id,
                    'quantity' => $takeQty,
                    'balance_after' => $balanceAfter,
                    'description' => "Penjualan POS #{$invoiceNumber} (FEFO Batch {$batch->batch_number})",
                ]);
            }

            ActivityLog::create([
                'branch_id' => $branchId,
                'user_id' => $userId,
                'action' => 'CREATE_SALE',
                'module' => 'sales',
                'description' => "Transaksi POS {$invoiceNumber} senilai Rp " . number_format($totalAmount, 0, ',', '.'),
                'ip_address' => $ipAddress,
            ]);

            return $sale->load(['items.product', 'items.batch', 'branch']);
        });
    }

    public function voidSale(Sale $sale, string $reason, int $userId, ?string $ipAddress = null): Sale
    {
        return DB::transaction(function () use ($sale, $reason, $userId, $ipAddress) {
            $lockedSale = Sale::with('items')->lockForUpdate()->findOrFail($sale->id);

            if ($lockedSale->status === 'voided') {
                throw ValidationException::withMessages([
                    'void_reason' => 'Transaksi ini sudah dibatalkan (VOID) sebelumnya.',
                ]);
            }

            foreach ($lockedSale->items as $item) {
                $batchId = $item->batch_id ?? $item->product_batch_id ?? null;

                if ($batchId) {
                    $batch = ProductBatch::lockForUpdate()->find($batchId);
                    if ($batch) {
                        $batch->quantity_remaining = (int) $batch->quantity_remaining + (int) $item->quantity;
                        if ($batch->status === 'depleted' && $batch->quantity_remaining > 0) {
                            $batch->status = 'active';
                        }
                        $batch->save();
                    }
                }

                $balanceAfter = (int) ProductBatch::where('branch_id', $lockedSale->branch_id)
                    ->where('product_id', $item->product_id)
                    ->sum('quantity_remaining');

                StockMovement::create([
                    'branch_id' => $lockedSale->branch_id,
                    'product_id' => $item->product_id,
                    'batch_id' => $batchId,
                    'created_by' => $userId,
                    'movement_type' => 'IN',
                    'reference_type' => 'sale_voids',
                    'reference_id' => $lockedSale->id,
                    'quantity' => $item->quantity,
                    'balance_after' => $balanceAfter,
                    'description' => "Void Penjualan #{$lockedSale->receipt_number} - Stok dikembalikan",
                ]);
            }

            $updateData = ['status' => 'voided'];
            if (Schema::hasColumn('sales', 'void_reason')) {
                $updateData['void_reason'] = $reason;
            }
            if (Schema::hasColumn('sales', 'voided_by')) {
                $updateData['voided_by'] = $userId;
            }
            if (Schema::hasColumn('sales', 'voided_at')) {
                $updateData['voided_at'] = now();
            }

            $lockedSale->update($updateData);

            ActivityLog::create([
                'branch_id' => $lockedSale->branch_id,
                'user_id' => $userId,
                'action' => 'VOID_SALE',
                'module' => 'sales',
                'description' => "Membatalkan (VOID) transaksi {$lockedSale->receipt_number}. Alasan: {$reason}",
                'ip_address' => $ipAddress,
            ]);

            return $lockedSale->fresh(['items.product', 'items.batch', 'branch']);
        });
    }

    public function getIncentiveMetrics(int $branchId): array
    {
        $dateCol = $this->getSaleDateColumn();

        $targetAmount = (float) (BranchSetting::where('branch_id', $branchId)
            ->where('setting_key', 'monthly_sales_target')
            ->value('setting_value') ?? 50000000);

        $incentiveRatePct = (float) (BranchSetting::where('branch_id', $branchId)
            ->where('setting_key', 'incentive_rate_pct')
            ->value('setting_value') ?? 1.5);

        $monthSales = Sale::where('branch_id', $branchId)
            ->where('status', 'completed')
            ->whereMonth($dateCol, now()->month)
            ->whereYear($dateCol, now()->year)
            ->get();

        $totalRevenue = (float) $monthSales->sum('total_amount');
        $transactionCount = $monthSales->count();
        $progressPct = $targetAmount > 0 ? min(100, round(($totalRevenue / $targetAmount) * 100, 1)) : 0;
        $isTargetReached = $totalRevenue >= $targetAmount;
        $bonusPool = $isTargetReached ? round($totalRevenue * ($incentiveRatePct / 100), 2) : 0;

        $userCol = Schema::hasColumn('sales', 'cashier_id')
            ? 'cashier_id'
            : (Schema::hasColumn('sales', 'user_id') ? 'user_id' : 'created_by');

        $staffBreakdown = $monthSales->groupBy($userCol)->map(function ($rows, $uid) use ($totalRevenue, $bonusPool) {
            $user = User::find($uid);
            $staffSales = (float) $rows->sum('total_amount');
            $shareRatio = $totalRevenue > 0 ? ($staffSales / $totalRevenue) : 0;

            return [
                'user_name' => $user->name ?? 'Staf Apotek #' . $uid,
                'role_name' => $user->role ?? 'Apoteker / Kasir',
                'transactions' => $rows->count(),
                'total_sales' => $staffSales,
                'contribution_pct' => round($shareRatio * 100, 1),
                'estimated_bonus' => round($bonusPool * $shareRatio, 0),
            ];
        })->sortByDesc('total_sales')->values();

        return [
            'target_amount' => $targetAmount,
            'incentive_rate_pct' => $incentiveRatePct,
            'total_revenue' => $totalRevenue,
            'transaction_count' => $transactionCount,
            'progress_pct' => $progressPct,
            'remaining_to_target' => max(0, $targetAmount - $totalRevenue),
            'is_target_reached' => $isTargetReached,
            'bonus_pool' => $bonusPool,
            'staff_breakdown' => $staffBreakdown,
        ];
    }

    private function generateInvoiceNumber(int $branchId): string
    {
        $datePart = now()->format('Ymd');
        $randomPart = strtoupper(Str::random(4));

        return "INV-B{$branchId}-{$datePart}-{$randomPart}";
    }
}
