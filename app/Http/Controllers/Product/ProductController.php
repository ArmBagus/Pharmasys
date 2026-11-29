<?php

namespace App\Http\Controllers\Product;

use App\Http\Controllers\Controller;
use App\Services\FeatureService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    /**
     * Menampilkan daftar produk dan kategori.
     */
    public function index(Request $request)
    {
        $companyId = session('active_company_id', 1);
        $branchId = session('active_branch_id', 1);

        // Tabel categories tidak memiliki kolom is_active.
        $categories = DB::table('categories')
            ->where(function ($query) use ($companyId) {
                $query->where('company_id', $companyId)
                    ->orWhereNull('company_id');
            })
            ->orderBy('category_name')
            ->get();

        $query = DB::table('products')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->leftJoin('product_batches', function ($join) use ($branchId) {
                $join->on('products.id', '=', 'product_batches.product_id')
                    ->where('product_batches.branch_id', '=', $branchId)
                    ->where('product_batches.expiry_date', '>', now()->toDateString());
            })
            ->where('products.company_id', $companyId)
            ->where('products.is_active', 1)
            ->select(
                'products.id',
                'products.company_id',
                'products.category_id',
                'products.sku',
                'products.barcode',
                'products.product_name',
                'products.generic_name',
                'products.unit',
                'products.conversion_qty',
                'products.base_buy_price',
                'products.sell_price',
                'products.minimum_stock',
                'products.is_owd',
                'products.is_core_product',
                'products.requires_prescription',
                'categories.category_name',
                DB::raw('COALESCE(SUM(product_batches.quantity_remaining), 0) as total_stock')
            )
            ->groupBy(
                'products.id',
                'products.company_id',
                'products.category_id',
                'products.sku',
                'products.barcode',
                'products.product_name',
                'products.generic_name',
                'products.unit',
                'products.conversion_qty',
                'products.base_buy_price',
                'products.sell_price',
                'products.minimum_stock',
                'products.is_owd',
                'products.is_core_product',
                'products.requires_prescription',
                'categories.category_name'
            );

        // Pencarian produk.
        if ($request->filled('q')) {
            $q = '%' . $request->q . '%';

            $query->where(function ($sub) use ($q) {
                $sub->where('products.product_name', 'like', $q)
                    ->orWhere('products.generic_name', 'like', $q)
                    ->orWhere('products.sku', 'like', $q)
                    ->orWhere('products.barcode', 'like', $q);
            });
        }

        // Filter kategori.
        if ($request->filled('category_id')) {
            $query->where('products.category_id', $request->category_id);
        }

        // Filter produk inti.
        if (
            $request->boolean('core_only') &&
            FeatureService::enabled('core_product_classification')
        ) {
            $query->where('products.is_core_product', 1);
        }

        // Filter stok minimum.
        if ($request->boolean('low_stock_only')) {
            $query->havingRaw(
                'COALESCE(SUM(product_batches.quantity_remaining), 0) <= products.minimum_stock'
            );
        }

        $products = $query
            ->orderBy('products.product_name')
            ->get();

        return view('products.index', compact('products', 'categories'));
    }

    /**
     * Menambahkan produk baru.
     */
    public function store(Request $request)
    {
        $companyId = session('active_company_id', 1);

        $validated = $request->validate([
            'category_id' => [
                'nullable',
                Rule::exists('categories', 'id')->where(function ($query) use ($companyId) {
                    $query->where('company_id', $companyId)
                        ->orWhereNull('company_id');
                }),
            ],
            'sku'            => ['required', 'string', 'max:60'],
            'barcode'        => ['nullable', 'string', 'max:80'],
            'product_name'   => ['required', 'string', 'max:200'],
            'generic_name'   => ['nullable', 'string', 'max:200'],
            'unit'           => ['required', 'string', 'max:50'],
            'conversion_qty' => ['required', 'integer', 'min:1'],
            'base_buy_price' => ['required', 'numeric', 'min:0'],
            'sell_price'     => ['required', 'numeric', 'min:0'],
            'minimum_stock'  => ['required', 'integer', 'min:0'],
        ]);

        $exists = DB::table('products')
            ->where('company_id', $companyId)
            ->where('sku', $validated['sku'])
            ->exists();

        if ($exists) {
            return back()
                ->withInput()
                ->with('error', 'SKU produk tersebut sudah digunakan.');
        }

        DB::table('products')->insert([
            'company_id'        => $companyId,
            'category_id'       => $validated['category_id'],
            'sku'               => $validated['sku'],
            'barcode'           => $validated['barcode'],
            'product_name'      => $validated['product_name'],
            'generic_name'      => $validated['generic_name'],
            'unit'              => $validated['unit'],
            'conversion_qty'    => $validated['conversion_qty'],
            'base_buy_price'    => $validated['base_buy_price'],
            'sell_price'        => $validated['sell_price'],
            'minimum_stock'     => $validated['minimum_stock'],
            'is_owd'            => $request->boolean('is_owd') ? 1 : 0,
            'is_core_product'   =>
                FeatureService::enabled('core_product_classification')
                && $request->boolean('is_core_product') ? 1 : 0,
            'requires_prescription' => $request->boolean('requires_prescription') ? 1 : 0,
            'is_active'         => 1,
            'created_at'        => now(),
            'updated_at'        => now(),
        ]);

        return back()->with(
            'success',
            'Produk ' . $validated['product_name'] . ' berhasil ditambahkan!'
        );
    }

    /**
     * Memperbarui data produk.
     */
    public function update(Request $request, int $id)
    {
        $companyId = session('active_company_id', 1);

        $validated = $request->validate([
            'category_id' => [
                'nullable',
                Rule::exists('categories', 'id')->where(function ($query) use ($companyId) {
                    $query->where('company_id', $companyId)
                        ->orWhereNull('company_id');
                }),
            ],
            'sku'               => ['required', 'string', 'max:60'],
            'barcode'           => ['nullable', 'string', 'max:80'],
            'product_name'      => ['required', 'string', 'max:200'],
            'generic_name'      => ['nullable', 'string', 'max:200'],
            'unit'              => ['required', 'string', 'max:50'],
            'conversion_qty'    => ['required', 'integer', 'min:1'],
            'base_buy_price'    => ['required', 'numeric', 'min:0'],
            'sell_price'        => ['required', 'numeric', 'min:0'],
            'minimum_stock'     => ['required', 'integer', 'min:0'],
        ]);

        $exists = DB::table('products')
            ->where('company_id', $companyId)
            ->where('sku', $validated['sku'])
            ->where('id', '!=', $id)
            ->exists();

        if ($exists) {
            return back()
                ->withInput()
                ->with('error', 'SKU tersebut sudah digunakan produk lain.');
        }

        DB::table('products')
            ->where('id', $id)
            ->where('company_id', $companyId)
            ->update([
                'category_id'       => $validated['category_id'],
                'sku'               => $validated['sku'],
                'barcode'           => $validated['barcode'],
                'product_name'      => $validated['product_name'],
                'generic_name'      => $validated['generic_name'],
                'unit'              => $validated['unit'],
                'conversion_qty'    => $validated['conversion_qty'],
                'base_buy_price'    => $validated['base_buy_price'],
                'sell_price'        => $validated['sell_price'],
                'minimum_stock'     => $validated['minimum_stock'],
                'is_owd'            => $request->boolean('is_owd') ? 1 : 0,
                'is_core_product'   =>
                    FeatureService::enabled('core_product_classification')
                    && $request->boolean('is_core_product') ? 1 : 0,
                'requires_prescription' => $request->boolean('requires_prescription') ? 1 : 0,
                'updated_at' => now(),
            ]);

        return back()->with('success', 'Data produk berhasil diperbarui!');
    }

    /**
     * Menonaktifkan produk.
     */
    public function destroy(int $id)
    {
        $companyId = session('active_company_id', 1);

        DB::table('products')
            ->where('id', $id)
            ->where('company_id', $companyId)
            ->update([
                'is_active' => 0,
                'updated_at' => now(),
            ]);

        return back()->with('success', 'Produk berhasil dinonaktifkan.');
    }

    /**
     * Menambahkan kategori baru.
     */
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
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);

        return back()->with('success', 'Kategori baru berhasil ditambahkan!');
    }
}
