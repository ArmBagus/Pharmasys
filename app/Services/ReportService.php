<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Supplier;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class ReportService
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

    public function getPoDateColumn(): string
    {
        return Schema::hasColumn('purchase_orders', 'po_date') ? 'po_date' : 'created_at';
    }

    public function getReportData(int $branchId, int $companyId, string $startDate, string $endDate): array
    {
        $saleDateCol = $this->getSaleDateColumn();
        $poDateCol = $this->getPoDateColumn();

        // 1. Data Penjualan (Completed & Voided)
        $completedSales = Sale::with(['cashier'])
            ->where('branch_id', $branchId)
            ->where('status', 'completed')
            ->whereDate($saleDateCol, '>=', $startDate)
            ->whereDate($saleDateCol, '<=', $endDate)
            ->orderByDesc($saleDateCol)
            ->get();

        $voidedSalesCount = Sale::where('branch_id', $branchId)
            ->where('status', 'voided')
            ->whereDate($saleDateCol, '>=', $startDate)
            ->whereDate($saleDateCol, '<=', $endDate)
            ->count();

        $totalRevenue = (float) $completedSales->sum('total_amount');
        $totalTransactions = $completedSales->count();
        $avgBasketSize = $totalTransactions > 0 ? round($totalRevenue / $totalTransactions, 0) : 0;

        // 2. Kalkulasi HPP (COGS) & Produk Terlaris
        $saleIds = $completedSales->pluck('id');
        $totalCogs = 0.0;
        $topProducts = collect();

        if ($saleIds->isNotEmpty()) {
            $batchCol = Schema::hasColumn('sale_items', 'batch_id')
                ? 'batch_id'
                : (Schema::hasColumn('sale_items', 'product_batch_id') ? 'product_batch_id' : null);

            $hasCostCol = Schema::hasColumn('sale_items', 'cost_price');

            $saleItems = SaleItem::whereIn('sale_id', $saleIds)->get();
            $productsMap = Product::whereIn('id', $saleItems->pluck('product_id')->unique())->get()->keyBy('id');
            $batchesMap = $batchCol
                ? ProductBatch::whereIn('id', $saleItems->pluck($batchCol)->filter()->unique())->get()->keyBy('id')
                : collect();

            $productStats = [];

            foreach ($saleItems as $item) {
                $product = $productsMap->get($item->product_id);
                $batch = $batchCol ? $batchesMap->get($item->{$batchCol}) : null;

                $unitCost = $hasCostCol && $item->cost_price !== null
                    ? (float) $item->cost_price
                    : (float) ($batch->purchase_price ?? $product->purchase_price ?? 0);

                $lineQty = (int) $item->quantity;
                $lineRevenue = (float) $item->subtotal;
                $lineCost = round($unitCost * $lineQty, 2);
                $totalCogs += $lineCost;

                $pid = $item->product_id;
                if (!isset($productStats[$pid])) {
                    $productStats[$pid] = [
                        'product_code' => $product->product_code ?? '-',
                        'product_name' => $product->product_name ?? 'Produk #' . $pid,
                        'unit' => $product->unit ?? 'Unit',
                        'qty_sold' => 0,
                        'revenue' => 0.0,
                        'cogs' => 0.0,
                        'gross_profit' => 0.0,
                    ];
                }

                $productStats[$pid]['qty_sold'] += $lineQty;
                $productStats[$pid]['revenue'] += $lineRevenue;
                $productStats[$pid]['cogs'] += $lineCost;
                $productStats[$pid]['gross_profit'] += ($lineRevenue - $lineCost);
            }

            $topProducts = collect($productStats)
                ->sortByDesc('revenue')
                ->values();
        }

        $grossProfit = round($totalRevenue - $totalCogs, 2);
        $grossMarginPct = $totalRevenue > 0 ? round(($grossProfit / $totalRevenue) * 100, 1) : 0.0;

        // 3. Data Pembelian (Purchasing PBF) tanpa bergantung relasi model
        $purchaseOrders = PurchaseOrder::where('branch_id', $branchId)
            ->whereDate($poDateCol, '>=', $startDate)
            ->whereDate($poDateCol, '<=', $endDate)
            ->orderByDesc($poDateCol)
            ->get();

        $suppliersMap = Supplier::whereIn('id', $purchaseOrders->pluck('supplier_id')->filter()->unique())
            ->get()
            ->keyBy('id');

        $poMap = $purchaseOrders->keyBy('id');
        $totalPurchasing = (float) $purchaseOrders->sum('total_amount');
        $totalPoCount = $purchaseOrders->count();

        // 4. Audit Anomali Harga Pembelian (>= Toleransi)
        $priceAnomalies = collect();
        if ($purchaseOrders->isNotEmpty() && Schema::hasColumn('purchase_order_items', 'has_price_alert')) {
            $rawAnomalies = PurchaseOrderItem::whereIn('purchase_order_id', $purchaseOrders->pluck('id'))
                ->where('has_price_alert', true)
                ->latest('id')
                ->get();

            $anomProductsMap = Product::whereIn('id', $rawAnomalies->pluck('product_id')->filter()->unique())
                ->get()
                ->keyBy('id');

            $priceAnomalies = $rawAnomalies->map(function ($anom) use ($anomProductsMap, $poMap, $suppliersMap) {
                $prod = $anomProductsMap->get($anom->product_id);
                $po = $poMap->get($anom->purchase_order_id);
                $supplier = $po ? $suppliersMap->get($po->supplier_id) : null;

                return [
                    'product_name' => $prod->product_name ?? '-',
                    'supplier_name' => $supplier->supplier_name ?? $supplier->name ?? '-',
                    'po_number' => $po->po_number ?? '-',
                    'unit_price' => (float) $anom->unit_price,
                    'price_variance_pct' => (float) ($anom->price_variance_pct ?? 0),
                ];
            })->values();
        }

        // 5. Valuasi Stok Aktif & Batch Mendekati Kedaluwarsa (<= 90 Hari)
        $activeBatches = ProductBatch::where('branch_id', $branchId)
            ->where('quantity_remaining', '>', 0)
            ->orderBy('expiry_date', 'asc')
            ->get();

        $batchProductsMap = Product::whereIn('id', $activeBatches->pluck('product_id')->filter()->unique())
            ->get()
            ->keyBy('id');

        $stockValuation = (float) $activeBatches->sum(function ($b) {
            return (int) $b->quantity_remaining * (float) $b->purchase_price;
        });

        $today = now()->startOfDay();
        $nearExpiryBatches = $activeBatches->filter(function ($b) use ($today) {
            $exp = Carbon::parse($b->expiry_date)->startOfDay();
            return $today->diffInDays($exp, false) <= 90;
        })->map(function ($b) use ($today, $batchProductsMap) {
            $exp = Carbon::parse($b->expiry_date)->startOfDay();
            $daysLeft = (int) $today->diffInDays($exp, false);
            $prod = $batchProductsMap->get($b->product_id);

            return [
                'batch_number' => $b->batch_number,
                'product_name' => $prod->product_name ?? '-',
                'product_code' => $prod->product_code ?? '-',
                'unit' => $prod->unit ?? 'Unit',
                'quantity_remaining' => (int) $b->quantity_remaining,
                'expiry_date' => $exp->format('d M Y'),
                'days_left' => $daysLeft,
                'asset_value' => (int) $b->quantity_remaining * (float) $b->purchase_price,
            ];
        })->values();

        // 6. Tren Harian Penjualan vs Pembelian
        $dailyTrend = $this->buildDailyTrend($completedSales, $purchaseOrders, $startDate, $endDate, $saleDateCol, $poDateCol);

        // 7. Breakdown Metode Pembayaran
        $paymentBreakdown = $completedSales->groupBy('payment_method')->map(function ($rows, $method) use ($totalRevenue) {
            $sum = (float) $rows->sum('total_amount');
            return [
                'method' => strtoupper($method ?: 'CASH'),
                'count' => $rows->count(),
                'total' => $sum,
                'pct' => $totalRevenue > 0 ? round(($sum / $totalRevenue) * 100, 1) : 0,
            ];
        })->values();

        return [
            'kpi' => [
                'total_revenue' => $totalRevenue,
                'total_transactions' => $totalTransactions,
                'voided_count' => $voidedSalesCount,
                'avg_basket_size' => $avgBasketSize,
                'total_cogs' => $totalCogs,
                'gross_profit' => $grossProfit,
                'gross_margin_pct' => $grossMarginPct,
                'total_purchasing' => $totalPurchasing,
                'total_po_count' => $totalPoCount,
                'stock_valuation' => $stockValuation,
                'near_expiry_count' => $nearExpiryBatches->count(),
                'anomaly_count' => $priceAnomalies->count(),
            ],
            'daily_trend' => $dailyTrend,
            'payment_breakdown' => $paymentBreakdown,
            'top_products' => $topProducts,
            'completed_sales' => $completedSales,
            'purchase_orders' => $purchaseOrders,
            'suppliers_map' => $suppliersMap,
            'price_anomalies' => $priceAnomalies,
            'near_expiry_batches' => $nearExpiryBatches,
        ];
    }

    private function buildDailyTrend($sales, $purchases, string $startDate, string $endDate, string $saleDateCol, string $poDateCol): array
    {
        $salesByDay = $sales->groupBy(function ($s) use ($saleDateCol) {
            return Carbon::parse($s->{$saleDateCol} ?? $s->created_at)->toDateString();
        })->map(fn ($rows) => (float) $rows->sum('total_amount'));

        $poByDay = $purchases->groupBy(function ($p) use ($poDateCol) {
            return Carbon::parse($p->{$poDateCol} ?? $p->created_at)->toDateString();
        })->map(fn ($rows) => (float) $rows->sum('total_amount'));

        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->startOfDay();

        if ($start->diffInDays($end) > 31) {
            $start = $end->copy()->subDays(30);
        }

        $series = [];
        for ($cursor = $start->copy(); $cursor->lte($end); $cursor->addDay()) {
            $key = $cursor->toDateString();
            $series[] = [
                'date_label' => $cursor->format('d M'),
                'full_date' => $key,
                'sales' => $salesByDay->get($key, 0.0),
                'purchasing' => $poByDay->get($key, 0.0),
            ];
        }

        return $series;
    }
}