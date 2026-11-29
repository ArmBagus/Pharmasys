<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SupplierController extends Controller
{
    /**
     * Menampilkan daftar supplier, produk supplier,
     * dan riwayat harga.
     */
    public function index(Request $request)
    {
        $companyId = session('active_company_id', 1);

        $suppliers = DB::table('suppliers')
            ->where('company_id', $companyId)
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = '%' . $request->q . '%';

                $query->where(function ($sub) use ($q) {
                    $sub->where('supplier_name', 'like', $q)
                        ->orWhere('supplier_code', 'like', $q)
                        ->orWhere('contact_person', 'like', $q)
                        ->orWhere('phone', 'like', $q);
                });
            })
            ->orderBy('supplier_name')
            ->get();

        $products = DB::table('products')
            ->where('company_id', $companyId)
            ->where('is_active', 1)
            ->orderBy('product_name')
            ->get();

        $supplierProducts = DB::table('supplier_products')
            ->join('suppliers', 'supplier_products.supplier_id', '=', 'suppliers.id')
            ->join('products', 'supplier_products.product_id', '=', 'products.id')
            ->where('suppliers.company_id', $companyId)
            ->select(
                'supplier_products.*',
                'suppliers.supplier_name',
                'products.product_name',
                'products.product_code'
            )
            ->orderBy('suppliers.supplier_name')
            ->orderBy('products.product_name')
            ->get();

        $priceHistories = DB::table('supplier_price_histories')
            ->join(
                'supplier_products',
                'supplier_price_histories.supplier_product_id',
                '=',
                'supplier_products.id'
            )
            ->join('suppliers', 'supplier_products.supplier_id', '=', 'suppliers.id')
            ->join('products', 'supplier_products.product_id', '=', 'products.id')
            ->where('suppliers.company_id', $companyId)
            ->select(
                'supplier_price_histories.*',
                'suppliers.supplier_name',
                'products.product_name',
                'products.product_code'
            )
            ->orderByDesc('supplier_price_histories.created_at')
            ->limit(100)
            ->get();

        return view('suppliers.index', compact(
            'suppliers',
            'products',
            'supplierProducts',
            'priceHistories'
        ));
    }

    /**
     * Menambahkan supplier baru.
     */
    public function store(Request $request)
    {
        $companyId = session('active_company_id', 1);

        $validated = $request->validate([
            'supplier_code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('suppliers', 'supplier_code')
                    ->where('company_id', $companyId),
            ],
            'supplier_name' => ['required', 'string', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'payment_term_days' => ['required', 'integer', 'min:0'],
        ]);

        DB::table('suppliers')->insert([
            'company_id' => $companyId,
            'supplier_code' => $validated['supplier_code'],
            'supplier_name' => $validated['supplier_name'],
            'contact_person' => $validated['contact_person'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'payment_term_days' => $validated['payment_term_days'],
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Supplier berhasil ditambahkan.');
    }

    /**
     * Memperbarui data supplier.
     */
    public function update(Request $request, int $id)
    {
        $companyId = session('active_company_id', 1);

        $supplier = DB::table('suppliers')
            ->where('id', $id)
            ->where('company_id', $companyId)
            ->first();

        if (!$supplier) {
            return back()->with('error', 'Supplier tidak ditemukan.');
        }

        $validated = $request->validate([
            'supplier_code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('suppliers', 'supplier_code')
                    ->where('company_id', $companyId)
                    ->ignore($id),
            ],
            'supplier_name' => ['required', 'string', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'payment_term_days' => ['required', 'integer', 'min:0'],
        ]);

        DB::table('suppliers')
            ->where('id', $id)
            ->where('company_id', $companyId)
            ->update([
                'supplier_code' => $validated['supplier_code'],
                'supplier_name' => $validated['supplier_name'],
                'contact_person' => $validated['contact_person'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'address' => $validated['address'] ?? null,
                'payment_term_days' => $validated['payment_term_days'],
                'updated_at' => now(),
            ]);

        return back()->with('success', 'Data supplier berhasil diperbarui.');
    }

    /**
     * Menonaktifkan supplier.
     */
    public function destroy(int $id)
    {
        $companyId = session('active_company_id', 1);

        $updated = DB::table('suppliers')
            ->where('id', $id)
            ->where('company_id', $companyId)
            ->update([
                'is_active' => 0,
                'updated_at' => now(),
            ]);

        if (!$updated) {
            return back()->with('error', 'Supplier tidak ditemukan.');
        }

        return back()->with('success', 'Supplier berhasil dinonaktifkan.');
    }

    /**
     * Menghubungkan produk dengan supplier.
     */
    public function storeProduct(Request $request)
    {
        $companyId = session('active_company_id', 1);

        $validated = $request->validate([
            'supplier_id' => ['required', 'integer'],
            'product_id' => ['required', 'integer'],
            'supplier_unit' => ['required', 'string', 'max:50'],
            'unit_multiplier' => ['required', 'integer', 'min:1'],
            'latest_price' => ['required', 'numeric', 'min:0'],
            'is_preferred' => ['nullable', 'boolean'],
        ]);

        $supplier = DB::table('suppliers')
            ->where('id', $validated['supplier_id'])
            ->where('company_id', $companyId)
            ->where('is_active', 1)
            ->first();

        $product = DB::table('products')
            ->where('id', $validated['product_id'])
            ->where('company_id', $companyId)
            ->where('is_active', 1)
            ->first();

        if (!$supplier || !$product) {
            return back()->with(
                'error',
                'Supplier atau produk tidak ditemukan.'
            );
        }

        $exists = DB::table('supplier_products')
            ->where('supplier_id', $validated['supplier_id'])
            ->where('product_id', $validated['product_id'])
            ->exists();

        if ($exists) {
            return back()->with(
                'error',
                'Produk tersebut sudah terhubung dengan supplier ini.'
            );
        }

        $multiplier = $validated['unit_multiplier'];
        $price = $validated['latest_price'];

        DB::table('supplier_products')->insert([
            'supplier_id' => $validated['supplier_id'],
            'product_id' => $validated['product_id'],
            'supplier_unit' => $validated['supplier_unit'],
            'unit_multiplier' => $multiplier,
            'latest_price' => $price,
            'normalized_unit_price' => $price / $multiplier,
            'is_preferred' => $request->boolean('is_preferred') ? 1 : 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with(
            'success',
            'Produk berhasil dihubungkan dengan supplier.'
        );
    }

    /**
     * Memperbarui satuan dan harga produk dari supplier.
     * Perubahan harga otomatis dicatat ke riwayat harga.
     */
    public function updateProduct(Request $request, int $id)
    {
        $companyId = session('active_company_id', 1);

        $validated = $request->validate([
            'supplier_unit' => ['required', 'string', 'max:50'],
            'unit_multiplier' => ['required', 'integer', 'min:1'],
            'latest_price' => ['required', 'numeric', 'min:0'],
            'is_preferred' => ['nullable', 'boolean'],
        ]);

        $supplierProduct = DB::table('supplier_products')
            ->join('suppliers', 'supplier_products.supplier_id', '=', 'suppliers.id')
            ->where('supplier_products.id', $id)
            ->where('suppliers.company_id', $companyId)
            ->select('supplier_products.*')
            ->first();

        if (!$supplierProduct) {
            return back()->with('error', 'Data produk supplier tidak ditemukan.');
        }

        $oldPrice = (float) $supplierProduct->latest_price;
        $newPrice = (float) $validated['latest_price'];
        $multiplier = (int) $validated['unit_multiplier'];

        DB::transaction(function () use (
            $id,
            $supplierProduct,
            $validated,
            $oldPrice,
            $newPrice,
            $multiplier,
            $request
        ) {
            if ($oldPrice != $newPrice) {
                $diffPct = $oldPrice > 0
                    ? (($newPrice - $oldPrice) / $oldPrice) * 100
                    : 0;

                DB::table('supplier_price_histories')->insert([
                    'supplier_product_id' => $id,
                    'old_price' => $oldPrice,
                    'new_price' => $newPrice,
                    'diff_pct' => $diffPct,
                    'is_flagged' => abs($diffPct) >= 10 ? 1 : 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('supplier_products')
                ->where('id', $id)
                ->update([
                    'supplier_unit' => $validated['supplier_unit'],
                    'unit_multiplier' => $multiplier,
                    'latest_price' => $newPrice,
                    'normalized_unit_price' => $newPrice / $multiplier,
                    'is_preferred' => $request->boolean('is_preferred') ? 1 : 0,
                    'updated_at' => now(),
                ]);
        });

        return back()->with(
            'success',
            'Data produk supplier berhasil diperbarui.'
        );
    }

    /**
     * Menghapus hubungan produk dengan supplier.
     */
    public function destroyProduct(int $id)
    {
        $companyId = session('active_company_id', 1);

        $supplierProduct = DB::table('supplier_products')
            ->join('suppliers', 'supplier_products.supplier_id', '=', 'suppliers.id')
            ->where('supplier_products.id', $id)
            ->where('suppliers.company_id', $companyId)
            ->select('supplier_products.id')
            ->first();

        if (!$supplierProduct) {
            return back()->with('error', 'Data produk supplier tidak ditemukan.');
        }

        DB::table('supplier_products')
            ->where('id', $id)
            ->delete();

        return back()->with(
            'success',
            'Produk berhasil dilepas dari supplier.'
        );
    }
}
