<?php

namespace App\Http\Controllers\Supplier;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PriceComparisonController extends Controller
{
    public function index(Request $request)
    {
        $companyId = session('active_company_id', 1);
        $selectedProductId = $request->query('product_id');

        // Daftar produk aktif untuk dropdown filter & modal tambah harga
        $products = DB::table('products')
            ->where('company_id', $companyId)
            ->where('is_active', 1)
            ->orderBy('product_name')
            ->get();

        // Daftar supplier aktif perusahaan
        $suppliers = DB::table('suppliers')
            ->where('company_id', $companyId)
            ->where('is_active', 1)
            ->orderBy('supplier_name')
            ->get();

        // Query perbandingan harga supplier
        $query = DB::table('supplier_products')
            ->join('suppliers', 'supplier_products.supplier_id', '=', 'suppliers.id')
            ->join('products', 'supplier_products.product_id', '=', 'products.id')
            ->where('suppliers.company_id', $companyId)
            ->where('suppliers.is_active', 1)
            ->select(
                'supplier_products.*',
                'suppliers.supplier_code',
                'suppliers.supplier_name',
                'suppliers.lead_time_days',
                'suppliers.payment_term_days',
                'products.product_code',
                'products.product_name',
                'products.unit',
                'products.purchase_price as standard_price'
            );

        if ($selectedProductId) {
            $query->where('supplier_products.product_id', $selectedProductId);
        }

        // Urutkan berdasarkan produk, lalu harga netto termurah
        $comparisons = $query
            ->orderBy('products.product_name', 'asc')
            ->orderBy('supplier_products.net_price', 'asc')
            ->get();

        // Kelompokkan per produk untuk memudahkan tampilan matriks perbandingan
        $groupedByProduct = $comparisons->groupBy('product_id');

        // Hitung ringkasan efisiensi (potensi penghematan jika memilih harga termurah vs termahal)
        $totalComparedProducts = $groupedByProduct->count();
        $totalOffers = $comparisons->count();
        $potentialSavings = 0;

        foreach ($groupedByProduct as $items) {
            if ($items->count() > 1) {
                $minPrice = $items->min('net_price');
                $maxPrice = $items->max('net_price');
                $potentialSavings += ($maxPrice - $minPrice);
            }
        }

        return view('suppliers.price-comparison', compact(
            'products',
            'suppliers',
            'comparisons',
            'groupedByProduct',
            'selectedProductId',
            'totalComparedProducts',
            'totalOffers',
            'potentialSavings'
        ));
    }

    /**
     * Simpan atau Perbarui Penawaran Harga dari Supplier untuk Produk Tertentu
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'supplier_id'   => ['required', 'exists:suppliers,id'],
            'product_id'    => ['required', 'exists:products,id'],
            'offered_price' => ['required', 'numeric', 'min:0'],
            'discount_pct'  => ['nullable', 'numeric', 'min:0', 'max:100'],
            'valid_until'   => ['nullable', 'date'],
            'is_preferred'  => ['nullable', 'boolean'],
        ]);

        $discountPct = $validated['discount_pct'] ?? 0;
        $netPrice = $validated['offered_price'] * (1 - ($discountPct / 100));
        $isPreferred = $request->boolean('is_preferred');

        DB::transaction(function () use ($validated, $discountPct, $netPrice, $isPreferred) {
            // Jika ditandai sebagai preferred, reset preferred supplier lain untuk produk ini
            if ($isPreferred) {
                DB::table('supplier_products')
                    ->where('product_id', $validated['product_id'])
                    ->update(['is_preferred' => 0]);
            }

            // Upsert berdasarkan unique(['supplier_id', 'product_id'])
            DB::table('supplier_products')->updateOrInsert(
                [
                    'supplier_id' => $validated['supplier_id'],
                    'product_id'  => $validated['product_id'],
                ],
                [
                    'offered_price' => $validated['offered_price'],
                    'discount_pct'  => $discountPct,
                    'net_price'     => $netPrice,
                    'valid_until'   => $validated['valid_until'] ?? null,
                    'is_preferred'  => $isPreferred ? 1 : 0,
                    'updated_at'    => now(),
                    'created_at'    => now(),
                ]
            );
        });

        return back()->with('success', 'Data penawaran harga supplier berhasil disimpan!');
    }

    /**
     * Jadikan Supplier Tertentu sebagai Pilihan Utama (Preferred) untuk Produk Tersebut
     */
    public function setPreferred(int $id)
    {
        $offer = DB::table('supplier_products')->where('id', $id)->first();

        if (!$offer) {
            return back()->with('error', 'Data penawaran tidak ditemukan.');
        }

        DB::transaction(function () use ($offer) {
            DB::table('supplier_products')
                ->where('product_id', $offer->product_id)
                ->update(['is_preferred' => 0, 'updated_at' => now()]);

            DB::table('supplier_products')
                ->where('id', $offer->id)
                ->update(['is_preferred' => 1, 'updated_at' => now()]);
        });

        return back()->with('success', 'Supplier utama (Preferred) berhasil diperbarui!');
    }

    /**
     * Hapus Penawaran Harga Supplier
     */
    public function destroy(int $id)
    {
        DB::table('supplier_products')->where('id', $id)->delete();
        return back()->with('success', 'Data penawaran harga berhasil dihapus.');
    }
}