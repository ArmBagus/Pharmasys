<?php

namespace App\Http\Controllers\Report;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        protected ReportService $reportService
    ) {}

    protected function resolveActiveBranch(Request $request): Branch
    {
        if ($request->filled('branch_id')) {
            session(['active_branch_id' => (int) $request->branch_id]);
        }

        $branchId = session('active_branch_id') ?? Auth::user()?->branch_id;

        return Branch::with('company')->find($branchId)
            ?? Branch::with('company')->where('is_active', true)->firstOrFail();
    }

    public function index(Request $request): View
    {
        $activeBranch = $this->resolveActiveBranch($request);
        $branches = Branch::with('company')->where('is_active', true)->get();

        $startDate = $request->input('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', now()->toDateString());

        if ($startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        $report = $this->reportService->getReportData(
            $activeBranch->id,
            (int) $activeBranch->company_id,
            $startDate,
            $endDate
        );

        return view('reports.index', compact(
            'activeBranch',
            'branches',
            'startDate',
            'endDate',
            'report'
        ));
    }

    public function export(Request $request): StreamedResponse
    {
        $activeBranch = $this->resolveActiveBranch($request);
        $type = $request->input('type', 'sales');
        $startDate = $request->input('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', now()->toDateString());

        $report = $this->reportService->getReportData(
            $activeBranch->id,
            (int) $activeBranch->company_id,
            $startDate,
            $endDate
        );

        $filename = "PharmaSys_Laporan_{$type}_{$activeBranch->branch_code}_{$startDate}_sd_{$endDate}.csv";

        return response()->streamDownload(function () use ($type, $report, $activeBranch) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            if ($type === 'purchasing') {
                fputcsv($handle, ['No. PO', 'No. Faktur PBF', 'Supplier', 'Tanggal Faktur', 'Jatuh Tempo', 'Total Tagihan (Rp)'], ';');
                $suppliersMap = $report['suppliers_map'];
                foreach ($report['purchase_orders'] as $po) {
                    $supplier = $suppliersMap->get($po->supplier_id);
                    fputcsv($handle, [
                        $po->po_number,
                        $po->invoice_number ?: '-',
                        $supplier->supplier_name ?? $supplier->name ?? '-',
                        Carbon::parse($po->po_date ?? $po->created_at)->format('Y-m-d'),
                        $po->due_date ? Carbon::parse($po->due_date)->format('Y-m-d') : '-',
                        (float) $po->total_amount,
                    ], ';');
                }
            } elseif ($type === 'inventory') {
                fputcsv($handle, ['Kode Produk', 'Nama Obat', 'No. Batch', 'Expired Date', 'Sisa Stok', 'Harga Beli Satuan (Rp)', 'Nilai Aset (Rp)'], ';');
                $batches = ProductBatch::where('branch_id', $activeBranch->id)
                    ->where('quantity_remaining', '>', 0)
                    ->orderBy('expiry_date', 'asc')
                    ->get();

                $productsMap = Product::whereIn('id', $batches->pluck('product_id')->filter()->unique())
                    ->get()
                    ->keyBy('id');

                foreach ($batches as $b) {
                    $prod = $productsMap->get($b->product_id);
                    fputcsv($handle, [
                        $prod->product_code ?? '-',
                        $prod->product_name ?? '-',
                        $b->batch_number,
                        Carbon::parse($b->expiry_date)->format('Y-m-d'),
                        (int) $b->quantity_remaining,
                        (float) $b->purchase_price,
                        (int) $b->quantity_remaining * (float) $b->purchase_price,
                    ], ';');
                }
            } else {
                fputcsv($handle, ['No. Struk', 'Tanggal Transaksi', 'Pelanggan', 'Metode Pembayaran', 'Subtotal (Rp)', 'Diskon (Rp)', 'Total Bayar (Rp)'], ';');
                foreach ($report['completed_sales'] as $sale) {
                    fputcsv($handle, [
                        $sale->receipt_number,
                        $sale->sale_date->format('Y-m-d H:i'),
                        $sale->customer_name ?? 'Pelanggan Umum',
                        strtoupper($sale->payment_method),
                        (float) $sale->subtotal,
                        (float) $sale->discount_amount,
                        (float) $sale->total_amount,
                    ], ';');
                }
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}