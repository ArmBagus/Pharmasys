<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $companyId = session('active_company_id', 1);
        $branchId  = session('active_branch_id', 1);

        // Hitung total produk & produk inti sesuai perusahaan aktif
        $totalProducts  = DB::table('products')->where('company_id', $companyId)->where('is_active', 1)->count();
        $coreProducts   = DB::table('products')->where('company_id', $companyId)->where('is_active', 1)->where('is_core_product', 1)->count();
        $totalSuppliers = DB::table('suppliers')->where('company_id', $companyId)->where('is_active', 1)->count();

        // Hitung produk stok menipis berdasarkan akumulasi batch aktif di cabang
        $lowStockCount = DB::table('products')
            ->leftJoin('product_batches', function ($join) use ($branchId) {
                $join->on('products.id', '=', 'product_batches.product_id')
                    ->where('product_batches.branch_id', '=', $branchId)
                    ->where('product_batches.expiry_date', '>', now()->toDateString());
            })
            ->where('products.company_id', $companyId)
            ->where('products.is_active', 1)
            ->select('products.id', 'products.minimum_stock')
            ->groupBy('products.id', 'products.minimum_stock')
            ->havingRaw('COALESCE(SUM(product_batches.quantity_remaining), 0) <= products.minimum_stock')
            ->get()
            ->count();

        // Hitung batch mendekati kedaluwarsa (<= 90 hari)
        $nearExpiryCount = DB::table('product_batches')
            ->where('branch_id', $branchId)
            ->where('quantity_remaining', '>', 0)
            ->whereBetween('expiry_date', [now()->toDateString(), now()->addDays(90)->toDateString()])
            ->count();

        // Daftar batch kritis untuk kartu peringatan di dashboard
        $criticalBatches = DB::table('product_batches')
            ->join('products', 'product_batches.product_id', '=', 'products.id')
            ->where('product_batches.branch_id', $branchId)
            ->where('product_batches.quantity_remaining', '>', 0)
            ->orderBy('product_batches.expiry_date', 'asc')
            ->select('products.product_name', 'product_batches.batch_number', 'product_batches.expiry_date', 'product_batches.quantity_remaining')
            ->limit(4)
            ->get();

        $stats = [
            'total_products'    => $totalProducts,
            'core_products'     => $coreProducts,
            'low_stock_count'   => $lowStockCount,
            'near_expiry_count' => $nearExpiryCount,
            'total_suppliers'   => $totalSuppliers,
        ];

        return view('dashboard.index', compact('stats', 'criticalBatches'));
    }

    public function owd()
    {
        $companyId = session('active_company_id', 1);
        $branchId  = session('active_branch_id', 1);

        // Katalog produk cepat beserta total stok aktif cabang & batch FEFO terdekat
        $quickProducts = DB::table('products')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->leftJoin('product_batches', function ($join) use ($branchId) {
                $join->on('products.id', '=', 'product_batches.product_id')
                    ->where('product_batches.branch_id', '=', $branchId)
                    ->where('product_batches.quantity_remaining', '>', 0);
            })
            ->where('products.company_id', $companyId)
            ->where('products.is_active', 1)
            ->select(
                'products.id',
                'products.product_code',
                'products.product_name',
                'products.unit',
                'products.selling_price',
                'products.minimum_stock',
                'products.is_core_product',
                'categories.category_name',
                DB::raw('COALESCE(SUM(product_batches.quantity_remaining), 0) as total_stock'),
                DB::raw('MIN(product_batches.expiry_date) as nearest_expiry')
            )
            ->groupBy(
                'products.id',
                'products.product_code',
                'products.product_name',
                'products.unit',
                'products.selling_price',
                'products.minimum_stock',
                'products.is_core_product',
                'categories.category_name'
            )
            ->orderByDesc('products.is_core_product')
            ->orderBy('products.product_name', 'asc')
            ->get();

        // Daftar item yang perlu segera di-restock
        $restockAlerts = $quickProducts->filter(fn($item) => $item->total_stock <= $item->minimum_stock)->values();

        // Transaksi penjualan terbaru hari ini
        $recentSales = DB::table('sales')
            ->where('branch_id', $branchId)
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return view('owd.index', compact('quickProducts', 'restockAlerts', 'recentSales'));
    }
}
