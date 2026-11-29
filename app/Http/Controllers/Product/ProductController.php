<?php

namespace App\Http\Controllers\Product;

use App\Http\Controllers\Controller;
use App\Services\FeatureService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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

        $categories = DB::table('categories')
            ->where(function ($query) use ($companyId) {
                $query->where('company_id', $companyId)
                    ->orWhereNull('company_id');
            })
            ->orderBy('category_name')
            ->get();

        $priceCol = Schema::hasColumn('products', 'selling_price') ? 'selling_price' : 'sell_price';

        $productColumns = [
            'products.id',
            'products.company_id',
            'products.category_id',
            'products.product_code',
            'products.barcode',
            'products.product_name',
            'products.generic_name',
            'products.unit',
            'products.minimum_stock',
        ];

        $optionalColumns = ['brand', 'base_buy_price', 'is_owd', 'is_core_product', 'requires_prescription'];
        foreach ($optionalColumns as $col) {
            if (Schema::hasColumn('products', $col)) {
                $productColumns[] = 'products.' . $col;
            }
        }

        $selectFields = array_merge($productColumns, [
            "products.{$priceCol} as selling_price",
            'categories.category_name',
            DB::raw('COALESCE(SUM(product_batches.quantity_remaining), 0) as total_stock'),
        ]);

        $groupByFields = array_merge($productColumns, [
            "products.{$priceCol}",
            'categories.category_name',
        ]);

        $query = DB::table('products')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->leftJoin('product_batches', function ($join) use ($branchId) {
                $join->on('products.id', '=', 'product_batches.product_id')
                    ->where('product_batches.branch_id', '=', $branchId)
                    ->where('product_batches.expiry_date', '>', now()->toDateString());
            })
            ->where('products.company_id', $companyId)
            ->where('products.is_active', 1)
            ->select($selectFields)
            ->groupBy($groupByFields);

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

        if (
            $request->boolean('core_only') &&
            Schema::hasColumn('products', 'is_core_product') &&
            FeatureService::enabled('core_product_classification')
        ) {
            $query->where('products.is_core_product', 1);
        }

        if ($request->boolean('low_stock_only')) {
            $query->havingRaw('COALESCE(SUM(product_batches.quantity_remaining), 0) <= products.minimum_stock');
        }

        $products = $query->orderBy('products.product_name')->get();

        return view('products.index', compact('products', 'categories'));
    }

    /**
     * Menambahkan produk baru.
     */
    public function store(Request $request)
    {
        $companyId = session('active_company_id', 1);
        $priceCol = Schema::hasColumn('products', 'selling_price') ? 'selling_price' : 'sell_price';

        $validated = $request->validate([
            'category_id' => [
                'nullable',
                Rule::exists('categories', 'id')->where(function ($query) use ($companyId) {
                    $query->where('company_id', $companyId)
                        ->orWhereNull('company_id');
                }),
            ],
            'product_code'   => ['required', 'string', 'max:60'],
            'barcode'        => ['nullable', 'string', 'max:80'],
            'product_name'   => ['required', 'string', 'max:200'],
            'generic_name'   => ['nullable', 'string', 'max:200'],
            'brand'          => ['nullable', 'string', 'max:120'],
            'unit'           => ['required', 'string', 'max:50'],
            'base_buy_price' => ['nullable', 'numeric', 'min:0'],
            'selling_price'  => ['required', 'numeric', 'min:0'],
            'minimum_stock'  => ['required', 'integer', 'min:0'],
        ]);

        $exists = DB::table('products')
            ->where('company_id', $companyId)
            ->where('product_code', $validated['product_code'])
            ->exists();

        if ($exists) {
            return back()->withInput()->with('error', 'Kode produk tersebut sudah digunakan.');
        }

        $payload = [
            'company_id'    => $companyId,
            'category_id'   => $validated['category_id'] ?? null,
            'product_code'  => $validated['product_code'],
            'barcode'       => $validated['barcode'] ?? null,
            'product_name'  => $validated['product_name'],
            'generic_name'  => $validated['generic_name'] ?? null,
            'unit'          => $validated['unit'],
            $priceCol       => $validated['selling_price'],
            'minimum_stock' => $validated['minimum_stock'],
            'is_active'     => 1,
            'created_at'    => now(),
            'updated_at'    => now(),
        ];

        if (Schema::hasColumn('products', 'brand')) {
            $payload['brand'] = $validated['brand'] ?? null;
        }
        if (Schema::hasColumn('products', 'base_buy_price')) {
            $payload['base_buy_price'] = $validated['base_buy_price'] ?? 0;
        }
        if (Schema::hasColumn('products', 'is_core_product')) {
            $payload['is_core_product'] =
                FeatureService::enabled('core_product_classification')
                && $request->boolean('is_core_product') ? 1 : 0;
        }

        DB::table('products')->insert($payload);

        return back()->with('success', 'Produk ' . $validated['product_name'] . ' berhasil ditambahkan!');
    }

    /**
     * Memperbarui data produk.
     */
    public function update(Request $request, int $id)
    {
        $companyId = session('active_company_id', 1);
        $priceCol = Schema::hasColumn('products', 'selling_price') ? 'selling_price' : 'sell_price';

        $validated = $request->validate([
            'category_id' => [
                'nullable',
                Rule::exists('categories', 'id')->where(function ($query) use ($companyId) {
                    $query->where('company_id', $companyId)
                        ->orWhereNull('company_id');
                }),
            ],
            'product_code'   => ['nullable', 'string', 'max:60'],
            'barcode'        => ['nullable', 'string', 'max:80'],
            'product_name'   => ['required', 'string', 'max:200'],
            'generic_name'   => ['nullable', 'string', 'max:200'],
            'brand'          => ['nullable', 'string', 'max:120'],
            'unit'           => ['required', 'string', 'max:50'],
            'base_buy_price' => ['nullable', 'numeric', 'min:0'],
            'selling_price'  => ['required', 'numeric', 'min:0'],
            'minimum_stock'  => ['required', 'integer', 'min:0'],
        ]);

        if (!empty($validated['product_code'])) {
            $exists = DB::table('products')
                ->where('company_id', $companyId)
                ->where('product_code', $validated['product_code'])
                ->where('id', '!=', $id)
                ->exists();

            if ($exists) {
                return back()->withInput()->with('error', 'Kode produk tersebut sudah digunakan produk lain.');
            }
        }

        $payload = [
            'category_id'   => $validated['category_id'] ?? null,
            'barcode'       => $validated['barcode'] ?? null,
            'product_name'  => $validated['product_name'],
            'generic_name'  => $validated['generic_name'] ?? null,
            'unit'          => $validated['unit'],
            $priceCol       => $validated['selling_price'],
            'minimum_stock' => $validated['minimum_stock'],
            'updated_at'    => now(),
        ];

        if (!empty($validated['product_code'])) {
            $payload['product_code'] = $validated['product_code'];
        }
        if (Schema::hasColumn('products', 'brand')) {
            $payload['brand'] = $validated['brand'] ?? null;
        }
        if (Schema::hasColumn('products', 'base_buy_price') && isset($validated['base_buy_price'])) {
            $payload['base_buy_price'] = $validated['base_buy_price'];
        }
        if (Schema::hasColumn('products', 'is_core_product')) {
            $payload['is_core_product'] =
                FeatureService::enabled('core_product_classification')
                && $request->boolean('is_core_product') ? 1 : 0;
        }

        DB::table('products')
            ->where('id', $id)
            ->where('company_id', $companyId)
            ->update($payload);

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
                'is_active'  => 0,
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
            'description'   => ['nullable', 'string', 'max:255'],
        ]);

        DB::table('categories')->insert([
            'company_id'    => $companyId,
            'category_name' => $validated['category_name'],
            'description'   => $validated['description'] ?? null,
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);

        return back()->with('success', 'Kategori baru berhasil ditambahkan!');
    }
}