<?php

namespace App\Http\Controllers\Product;

use App\Http\Controllers\Controller;
use App\Services\FeatureService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $companyId = session('active_company_id', 1);
        $branchId  = session('active_branch_id', 1);

        $categories = DB::table('categories')
            ->where('company_id', $companyId)
            ->where('is_active', 1)
            ->orderBy('category_name')
            ->get();

        $query = DB::table('products')
            ->join('categories', 'products.category_id', '=', 'categories.id')
            ->leftJoin('product_batches', function ($join) use ($branchId) {
                $join->on('products.id', '=', 'product_batches.product_id')
                    ->where('product_batches.branch_id', '=', $branchId)
                    ->where('product_batches.expiry_date', '>', now()->toDateString());
            })
            ->where('products.company_id', $companyId)
            ->where('products.is_active', 1)
            ->select(
                'products.id',
                'products.category_id',
                'products.product_code',
                'products.barcode',
                'products.product_name',
                'products.generic_name',
                'products.brand',
                'products.dosage_form',
                'products.strength',
                'products.unit',
                'products.selling_price',
                'products.minimum_stock',
                'products.is_core_product',
                'categories.category_name',
                DB::raw('COALESCE(SUM(product_batches.quantity_remaining), 0) as total_stock')
            )
            ->groupBy(
                'products.id',
                'products.category_id',
                'products.product_code',
                'products.barcode',
                'products.product_name',
                'products.generic_name',
                'products.brand',
                'products.dosage_form',
                'products.strength',
                'products.unit',
                'products.selling_price',
                'products.minimum_stock',
                'products.is_core_product',
                'categories.category_name'
            );

        if ($request->filled('q')) {
            $q = '%' . $request->q . '%';
            $query->where(function ($sub) use ($q) {
                $sub->where('products.product_name', 'like', $q)
                    ->orWhere('products.generic_name', 'like', $q)
                    ->orWhere('products.product_code', 'like', $q)
                    ->orWhere('products.barcode', 'like', $q);
            });
        }

        if ($request->filled('category_id')) {
            $query->where('products.category_id', $request->category_id);
        }

        if ($request->boolean('core_only') && FeatureService::enabled('core_product_classification')) {
            $query->where('products.is_core_product', 1);
        }

        if ($request->boolean('low_stock_only')) {
            $query->havingRaw('COALESCE(SUM(product_batches.quantity_remaining), 0) <= products.minimum_stock');
        }

        $products = $query->orderBy('products.product_name')->get();

        return view('products.index', compact('products', 'categories'));
    }

    public function store(Request $request)
    {
        $companyId = session('active_company_id', 1);

        $validated = $request->validate([
            'category_id'     => ['required', 'exists:categories,id'],
            'product_code'    => ['required', 'string', 'max:50'],
            'barcode'         => ['nullable', 'string', 'max:100'],
            'product_name'    => ['required', 'string', 'max:200'],
            'generic_name'    => ['nullable', 'string', 'max:200'],
            'brand'           => ['nullable', 'string', 'max:100'],
            'dosage_form'     => ['nullable', 'string', 'max:50'],
            'strength'        => ['nullable', 'string', 'max:50'],
            'unit'            => ['required', 'string', 'max:30'],
            'selling_price'   => ['required', 'numeric', 'min:0'],
            'minimum_stock'   => ['required', 'integer', 'min:0'],
            'is_core_product' => ['nullable'],
        ]);

        $exists = DB::table('products')
            ->where('company_id', $companyId)
            ->where('product_code', $validated['product_code'])
            ->exists();

        if ($exists) {
            return back()->with('error', 'Kode produk ' . $validated['product_code'] . ' sudah digunakan di perusahaan ini.');
        }

        $isCore = FeatureService::enabled('core_product_classification') && $request->has('is_core_product') ? 1 : 0;

        DB::table('products')->insert([
            'company_id'      => $companyId,
            'category_id'     => $validated['category_id'],
            'product_code'    => $validated['product_code'],
            'barcode'         => $validated['barcode'] ?? null,
            'product_name'    => $validated['product_name'],
            'generic_name'    => $validated['generic_name'] ?? null,
            'brand'           => $validated['brand'] ?? null,
            'dosage_form'     => $validated['dosage_form'] ?? null,
            'strength'        => $validated['strength'] ?? null,
            'unit'            => $validated['unit'],
            'selling_price'   => $validated['selling_price'],
            'minimum_stock'   => $validated['minimum_stock'],
            'is_core_product' => $isCore,
            'is_active'       => 1,
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);

        return back()->with('success', 'Produk ' . $validated['product_name'] . ' berhasil ditambahkan!');
    }

    public function update(Request $request, int $id)
    {
        $companyId = session('active_company_id', 1);

        $validated = $request->validate([
            'category_id'     => ['required', 'exists:categories,id'],
            'barcode'         => ['nullable', 'string', 'max:100'],
            'product_name'    => ['required', 'string', 'max:200'],
            'generic_name'    => ['nullable', 'string', 'max:200'],
            'brand'           => ['nullable', 'string', 'max:100'],
            'dosage_form'     => ['nullable', 'string', 'max:50'],
            'strength'        => ['nullable', 'string', 'max:50'],
            'unit'            => ['required', 'string', 'max:30'],
            'selling_price'   => ['required', 'numeric', 'min:0'],
            'minimum_stock'   => ['required', 'integer', 'min:0'],
            'is_core_product' => ['nullable'],
        ]);

        $isCore = FeatureService::enabled('core_product_classification') && $request->has('is_core_product') ? 1 : 0;

        DB::table('products')
            ->where('id', $id)
            ->where('company_id', $companyId)
            ->update([
                'category_id'     => $validated['category_id'],
                'barcode'         => $validated['barcode'] ?? null,
                'product_name'    => $validated['product_name'],
                'generic_name'    => $validated['generic_name'] ?? null,
                'brand'           => $validated['brand'] ?? null,
                'dosage_form'     => $validated['dosage_form'] ?? null,
                'strength'        => $validated['strength'] ?? null,
                'unit'            => $validated['unit'],
                'selling_price'   => $validated['selling_price'],
                'minimum_stock'   => $validated['minimum_stock'],
                'is_core_product' => $isCore,
                'updated_at'      => now(),
            ]);

        return back()->with('success', 'Data produk berhasil diperbarui!');
    }

    public function destroy(int $id)
    {
        $companyId = session('active_company_id', 1);

        DB::table('products')
            ->where('id', $id)
            ->where('company_id', $companyId)
            ->update(['is_active' => 0, 'updated_at' => now()]);

        return back()->with('success', 'Produk berhasil dinonaktifkan.');
    }

    public function storeCategory(Request $request)
    {
        $companyId = session('active_company_id', 1);

        $validated = $request->validate([
            'category_name' => ['required', 'string', 'max:100'],
            'description'   => $validated['description'] ?? null,
        ]);

        DB::table('categories')->insert([
            'company_id'    => $companyId,
            'category_name' => $validated['category_name'],
            'description'   => $validated['description'],
            'is_active'     => 1,
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);

        return back()->with('success', 'Kategori baru berhasil ditambahkan!');
    }
}
