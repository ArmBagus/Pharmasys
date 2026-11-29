<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\BranchSetting;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ProductUnitConversion;
use App\Models\PurchaseOrder;
use App\Models\StockMovement;
use App\Models\SupplierPriceHistory;
use App\Models\SupplierProduct;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PurchasingService
{
    public function getTolerancePercentage(int $branchId): float
    {
        $setting = BranchSetting::where('branch_id', $branchId)
            ->where('setting_key', 'price_variance_tolerance')
            ->value('setting_value');

        return $setting !== null ? (float) $setting : 40.0;
    }

    public function getBaselineUnitPrice(int $productId, ?int $supplierId = null): float
    {
        if ($supplierId) {
            $supplierPrice = SupplierProduct::where('supplier_id', $supplierId)
                ->where('product_id', $productId)
                ->where('net_price', '>', 0)
                ->value('net_price');

            if ($supplierPrice) {
                return (float) $supplierPrice;
            }
        }

        $avgOtherSupplierPrice = SupplierProduct::where('product_id', $productId)
            ->where('net_price', '>', 0)
            ->avg('net_price');

        if ($avgOtherSupplierPrice) {
            return (float) $avgOtherSupplierPrice;
        }

        return (float) Product::where('id', $productId)->value('purchase_price');
    }

    public function createPurchaseOrder(array $data, int $branchId, int $userId, ?string $ipAddress = null): PurchaseOrder
    {
        return DB::transaction(function () use ($data, $branchId, $userId, $ipAddress) {
            $tolerancePct = $this->getTolerancePercentage($branchId);
            $poNumber = $this->generatePoNumber($branchId);
            $subtotal = 0;
            $preparedItems = [];

            foreach ($data['items'] as $row) {
                $product = Product::findOrFail($row['product_id']);
                $qty = (int) $row['quantity'];
                $unitPrice = (float) $row['unit_price'];
                $discountPct = (float) ($row['discount_pct'] ?? 0);

                $conversionFactor = 1;
                if (!empty($row['unit_conversion_id'])) {
                    $conversion = ProductUnitConversion::where('product_id', $product->id)
                        ->find($row['unit_conversion_id']);
                    if ($conversion && $conversion->conversion_factor > 0) {
                        $conversionFactor = (int) $conversion->conversion_factor;
                    }
                }

                $lineGross = $qty * $unitPrice;
                $lineDiscount = $lineGross * ($discountPct / 100);
                $lineSubtotal = round($lineGross - $lineDiscount, 2);
                $subtotal += $lineSubtotal;

                $netBuyUnitPrice = $unitPrice * (1 - ($discountPct / 100));
                $normalizedBaseUnitPrice = round($netBuyUnitPrice / $conversionFactor, 2);

                $baselinePrice = $this->getBaselineUnitPrice($product->id, (int) $data['supplier_id']);
                $variancePct = 0.0;
                $hasPriceAlert = false;

                if ($baselinePrice > 0) {
                    $variancePct = round((($normalizedBaseUnitPrice - $baselinePrice) / $baselinePrice) * 100, 2);
                    if (abs($variancePct) >= $tolerancePct) {
                        $hasPriceAlert = true;
                    }
                }

                $preparedItems[] = [
                    'product' => $product,
                    'batch_number' => trim($row['batch_number']),
                    'expiry_date' => $row['expiry_date'],
                    'quantity' => $qty,
                    'converted_qty' => $qty * $conversionFactor,
                    'unit_price' => $unitPrice,
                    'discount_pct' => $discountPct,
                    'subtotal' => $lineSubtotal,
                    'normalized_unit_price' => $normalizedBaseUnitPrice,
                    'baseline_price' => $baselinePrice,
                    'price_variance_pct' => $variancePct,
                    'has_price_alert' => $hasPriceAlert,
                ];
            }

            $headerDiscount = (float) ($data['discount_amount'] ?? 0);
            $taxAmount = (float) ($data['tax_amount'] ?? 0);
            $totalAmount = max(0, round(($subtotal - $headerDiscount) + $taxAmount, 2));

            $purchaseOrder = PurchaseOrder::create([
                'branch_id' => $branchId,
                'supplier_id' => $data['supplier_id'],
                'receipt_type' => 'regular',
                'created_by' => $userId,
                'po_number' => $poNumber,
                'invoice_number' => $data['invoice_number'] ?? null,
                'po_date' => $data['po_date'],
                'due_date' => $data['due_date'] ?? null,
                'subtotal' => $subtotal,
                'discount_amount' => $headerDiscount,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'status' => 'received',
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($preparedItems as $itemData) {
                $product = $itemData['product'];

                $poItem = $purchaseOrder->items()->create([
                    'product_id' => $product->id,
                    'batch_number' => $itemData['batch_number'],
                    'expiry_date' => $itemData['expiry_date'],
                    'quantity' => $itemData['quantity'],
                    'unit_price' => $itemData['unit_price'],
                    'discount_pct' => $itemData['discount_pct'],
                    'subtotal' => $itemData['subtotal'],
                    'price_variance_pct' => $itemData['price_variance_pct'],
                    'has_price_alert' => $itemData['has_price_alert'],
                ]);

                $batch = ProductBatch::create([
                    'branch_id' => $branchId,
                    'product_id' => $product->id,
                    'purchase_order_item_id' => $poItem->id,
                    'batch_number' => $itemData['batch_number'],
                    'expiry_date' => $itemData['expiry_date'],
                    'purchase_price' => $itemData['normalized_unit_price'],
                    'selling_price' => $product->selling_price,
                    'quantity_received' => $itemData['converted_qty'],
                    'quantity_remaining' => $itemData['converted_qty'],
                    'status' => 'active',
                ]);

                $balanceAfter = (int) ProductBatch::where('branch_id', $branchId)
                    ->where('product_id', $product->id)
                    ->sum('quantity_remaining');

                StockMovement::create([
                    'branch_id' => $branchId,
                    'product_id' => $product->id,
                    'batch_id' => $batch->id,
                    'created_by' => $userId,
                    'movement_type' => 'IN',
                    'reference_type' => 'purchase_orders',
                    'reference_id' => $purchaseOrder->id,
                    'quantity' => $itemData['converted_qty'],
                    'balance_after' => $balanceAfter,
                    'description' => "Pembelian #{$purchaseOrder->po_number} (Batch {$itemData['batch_number']})",
                ]);

                $supplierProduct = SupplierProduct::firstOrNew([
                    'supplier_id' => $data['supplier_id'],
                    'product_id' => $product->id,
                ]);

                $oldPrice = $supplierProduct->exists ? (float) $supplierProduct->net_price : $itemData['baseline_price'];
                $supplierProduct->offered_price = $itemData['unit_price'];
                $supplierProduct->discount_pct = $itemData['discount_pct'];
                $supplierProduct->net_price = $itemData['normalized_unit_price'];
                $supplierProduct->save();

                SupplierPriceHistory::create([
                    'supplier_product_id' => $supplierProduct->id,
                    'purchase_order_item_id' => $poItem->id,
                    'old_price' => $oldPrice,
                    'new_price' => $itemData['normalized_unit_price'],
                    'diff_pct' => $itemData['price_variance_pct'],
                    'is_flagged' => $itemData['has_price_alert'],
                ]);
            }

            ActivityLog::create([
                'branch_id' => $branchId,
                'user_id' => $userId,
                'action' => 'CREATE_PURCHASE',
                'module' => 'purchasing',
                'description' => "Input faktur pembelian {$purchaseOrder->po_number} senilai Rp " . number_format($totalAmount, 0, ',', '.'),
                'ip_address' => $ipAddress,
            ]);

            return $purchaseOrder->load(['supplier', 'items.product']);
        });
    }

    private function generatePoNumber(int $branchId): string
    {
        $datePart = now()->format('Ymd');
        $randomPart = strtoupper(Str::random(4));

        return "PO-B{$branchId}-{$datePart}-{$randomPart}";
    }
}
