<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Services\FeatureService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $companyId = session('active_company_id', 1);
        $branchId  = session('active_branch_id', 1);

        $products = DB::table('products')
            ->where('company_id', $companyId)
            ->where('is_active', 1)
            ->orderBy('product_name')
            ->get();

        // Daftar Batch Aktif (Diurutkan FEFO: Expiry Date terdekat paling atas)
        $batches = DB::table('product_batches')
            ->join('products', 'product_batches.product_id', '=', 'products.id')
            ->where('product_batches.branch_id', $branchId)
            ->select(
                'product_batches.*',
                'products.product_name',
                'products.product_code',
                'products.unit',
                'products.minimum_stock',
                'products.is_core_product'
            )
            ->orderBy('product_batches.expiry_date', 'asc')
            ->get();

        // Riwayat Mutasi / Pergerakan Stok (Stock Ledger)
        $movements = DB::table('stock_movements')
            ->join('products', 'stock_movements.product_id', '=', 'products.id')
            ->join('product_batches', 'stock_movements.batch_id', '=', 'product_batches.id')
            ->join('users', 'stock_movements.created_by', '=', 'users.id')
            ->where('stock_movements.branch_id', $branchId)
            ->select(
                'stock_movements.*',
                'products.product_name',
                'products.unit',
                'product_batches.batch_number',
                'users.name as user_name'
            )
            ->orderBy('stock_movements.created_at', 'desc')
            ->limit(25)
            ->get();

        // Daftar Produk di Bawah Minimum Stock (Low Stock Alert)
        $lowStockItems = DB::table('products')
            ->leftJoin('product_batches', function ($join) use ($branchId) {
                $join->on('products.id', '=', 'product_batches.product_id')
                    ->where('product_batches.branch_id', '=', $branchId)
                    ->where('product_batches.expiry_date', '>', now()->toDateString());
            })
            ->where('products.company_id', $companyId)
            ->where('products.is_active', 1)
            ->select(
                'products.id',
                'products.product_code',
                'products.product_name',
                'products.unit',
                'products.minimum_stock',
                'products.is_core_product',
                DB::raw('COALESCE(SUM(product_batches.quantity_remaining), 0) as current_stock')
            )
            ->groupBy(
                'products.id',
                'products.product_code',
                'products.product_name',
                'products.unit',
                'products.minimum_stock',
                'products.is_core_product'
            )
            ->havingRaw('COALESCE(SUM(product_batches.quantity_remaining), 0) <= products.minimum_stock')
            ->get();

        return view('inventory.index', compact('products', 'batches', 'movements', 'lowStockItems'));
    }

    /**
     * Input Batch Awal / Penyesuaian Stok Masuk & Keluar (Stock Adjustment)
     */
    public function storeAdjustment(Request $request)
    {
        $branchId = session('active_branch_id', 1);

        $validated = $request->validate([
            'product_id'      => ['required', 'exists:products,id'],
            'adjustment_type' => ['required', 'in:new_batch,adjustment_in,adjustment_out'],
            'batch_number'    => ['required_if:adjustment_type,new_batch', 'nullable', 'string', 'max:60'],
            'expiry_date'     => ['required_if:adjustment_type,new_batch', 'nullable', 'date'],
            'batch_id'        => ['required_unless:adjustment_type,new_batch', 'nullable', 'exists:product_batches,id'],
            'purchase_price'  => ['nullable', 'numeric', 'min:0'],
            'quantity'        => ['required', 'integer', 'min:1'],
            'description'     => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($validated, $branchId) {
            if ($validated['adjustment_type'] === 'new_batch') {
                $batchId = DB::table('product_batches')->insertGetId([
                    'product_id'         => $validated['product_id'],
                    'branch_id'          => $branchId,
                    'batch_number'       => $validated['batch_number'],
                    'expiry_date'        => $validated['expiry_date'],
                    'purchase_price'     => $validated['purchase_price'] ?? 0,
                    'quantity_received'  => $validated['quantity'],
                    'quantity_remaining' => $validated['quantity'],
                    'created_at'         => now(),
                    'updated_at'         => now(),
                ]);

                DB::table('stock_movements')->insert([
                    'product_id'     => $validated['product_id'],
                    'batch_id'       => $batchId,
                    'branch_id'      => $branchId,
                    'movement_type'  => 'in',
                    'quantity'       => $validated['quantity'],
                    'balance_after'  => $validated['quantity'],
                    'reference_type' => 'initial_stock',
                    'description'    => $validated['description'] ?? 'Input stok batch baru',
                    'created_by'     => Auth::id(),
                    'created_at'     => now(),
                ]);
            } else {
                $batch = DB::table('product_batches')->where('id', $validated['batch_id'])->lockForUpdate()->first();

                if ($validated['adjustment_type'] === 'adjustment_out' && $batch->quantity_remaining < $validated['quantity']) {
                    throw new \RuntimeException('Stok pada batch ' . $batch->batch_number . ' tidak mencukupi untuk pengurangan.');
                }

                $newBalance = $validated['adjustment_type'] === 'adjustment_in'
                    ? $batch->quantity_remaining + $validated['quantity']
                    : $batch->quantity_remaining - $validated['quantity'];

                DB::table('product_batches')->where('id', $batch->id)->update([
                    'quantity_remaining' => $newBalance,
                    'updated_at'         => now(),
                ]);

                DB::table('stock_movements')->insert([
                    'product_id'     => $batch->product_id,
                    'batch_id'       => $batch->id,
                    'branch_id'      => $branchId,
                    'movement_type'  => $validated['adjustment_type'],
                    'quantity'       => $validated['quantity'],
                    'balance_after'  => $newBalance,
                    'reference_type' => 'stock_opname',
                    'description'    => $validated['description'] ?? 'Penyesuaian stok manual',
                    'created_by'     => Auth::id(),
                    'created_at'     => now(),
                ]);

                // Trigger Idempotent Low Stock Notification jika fitur aktif & stok <= minimum_stock
                $this->checkAndNotifyLowStock($batch->product_id, $branchId);
            }
        });

        return back()->with('success', 'Pergerakan stok batch berhasil dicatat!');
    }

    private function checkAndNotifyLowStock(int $productId, int $branchId): void
    {
        if (!FeatureService::enabled('low_stock_alert')) {
            return;
        }

        $product = DB::table('products')->where('id', $productId)->first();
        $totalRemaining = DB::table('product_batches')
            ->where('product_id', $productId)
            ->where('branch_id', $branchId)
            ->where('expiry_date', '>', now()->toDateString())
            ->sum('quantity_remaining');

        if ($totalRemaining <= $product->minimum_stock) {
            $eventKey = 'low_stock_' . $branchId . '_' . $productId . '_' . now()->format('Ymd');

            $exists = DB::table('notification_events')->where('event_key', $eventKey)->exists();
            if (!$exists) {
                $eventId = DB::table('notification_events')->insertGetId([
                    'event_key'      => $eventKey,
                    'event_type'     => 'low_stock',
                    'reference_type' => 'products',
                    'reference_id'   => $productId,
                    'branch_id'      => $branchId,
                    'created_at'     => now(),
                    'updated_at'     => now(),
                ]);

                DB::table('notifications')->insert([
                    'notification_event_id' => $eventId,
                    'user_id'               => Auth::id(),
                    'branch_id'             => $branchId,
                    'title'                 => 'Stok Menipis: ' . $product->product_name,
                    'message'               => "Sisa stok {$product->product_name} saat ini {$totalRemaining} {$product->unit} (batas minimum: {$product->minimum_stock} {$product->unit}).",
                    'notification_type'     => 'low_stock',
                    'reference_type'        => 'products',
                    'reference_id'          => $productId,
                    'is_read'               => 0,
                    'created_at'            => now(),
                ]);
            }
        }
    }
}
