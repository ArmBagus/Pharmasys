@extends('layouts.app')

@section('title', 'Struk Transaksi ' . $sale->receipt_number . ' - PharmaSys')

@section('content')
<style>
    @media print {

        .no-print,
        nav,
        aside,
        .sidebar {
            display: none !important;
        }

        .receipt-box {
            box-shadow: none !important;
            border: 1px solid #ccc !important;
        }
    }
</style>

<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <div>
            <h4 class="fw-bold mb-1">Detail & Struk Penjualan {{ $sale->receipt_number }}</h4>
            <p class="text-muted small mb-0">{{ $sale->branch->branch_name }}</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary btn-sm rounded-3">
                &larr; Kembali
            </a>
            <button type="button" onclick="window.print()" class="btn btn-outline-dark btn-sm rounded-3">
                Cetak Struk
            </button>
            @if($sale->status !== 'voided')
            <button type="button" class="btn btn-danger btn-sm rounded-3" data-bs-toggle="modal" data-bs-target="#voidModal">
                Batalkan Transaksi (Void)
            </button>
            @endif
        </div>
    </div>

    @if(session('success'))
    <div class="alert alert-success border-0 rounded-4 shadow-sm mb-4 no-print">
        {{ session('success') }}
    </div>
    @endif

    @if($sale->status === 'voided')
    <div class="alert alert-danger border-0 rounded-4 mb-4">
        <strong>TRANSAKSI DIBATALKAN (VOID)</strong><br>
        <span class="small">
            Alasan: {{ $sale->void_reason ?? '-' }}
            @if($sale->voided_at) &bull; Waktu Void: {{ $sale->voided_at->format('d M Y H:i') }} @endif
        </span>
    </div>
    @endif

    <div class="card border-0 rounded-4 shadow-sm p-4 receipt-box mx-auto" style="max-width: 780px;">
        <div class="text-center border-bottom pb-3 mb-3">
            <h5 class="fw-bold mb-1">{{ $sale->branch->branch_name }}</h5>
            <div class="text-muted small">{{ $sale->branch->company->company_name ?? 'PharmaSys Apotek' }}</div>
            <div class="small mt-2">
                No. Struk: <strong>{{ $sale->receipt_number }}</strong> &bull;
                {{ $sale->sale_date->format('d M Y, H:i') }}
            </div>
        </div>

        <div class="row small mb-3">
            <div class="col-6">
                <span class="text-muted">Pelanggan:</span> <strong>{{ $sale->customer_name ?? 'Pelanggan Umum' }}</strong>
            </div>
            <div class="col-6 text-end">
                <span class="text-muted">Kasir:</span> <strong>{{ $sale->cashier->name ?? 'Admin' }}</strong> &bull;
                <span class="text-uppercase badge bg-light text-dark border">{{ $sale->payment_method }}</span>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead class="table-light small">
                    <tr>
                        <th>Produk Obat</th>
                        <th>Batch (FEFO)</th>
                        <th class="text-center">Qty</th>
                        <th class="text-end">Harga</th>
                        <th class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($sale->items as $item)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $item->product->product_name }}</div>
                            <div class="small text-muted">SKU: {{ $item->product->product_code }}</div>
                        </td>
                        <td>
                            @if($item->batch)
                            <span class="badge bg-light text-dark border">{{ $item->batch->batch_number }}</span>
                            <div class="small text-muted">Exp: {{ \Illuminate\Support\Carbon::parse($item->batch->expiry_date)->format('d M Y') }}</div>
                            @else
                            -
                            @endif
                        </td>
                        <td class="text-center">{{ $item->quantity }}</td>
                        <td class="text-end">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                        <td class="text-end fw-semibold">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot class="table-light">
                    <tr>
                        <td colspan="4" class="text-end small">Subtotal</td>
                        <td class="text-end">Rp {{ number_format($sale->subtotal, 0, ',', '.') }}</td>
                    </tr>
                    @if($sale->discount_amount > 0)
                    <tr>
                        <td colspan="4" class="text-end small">Diskon</td>
                        <td class="text-end text-danger">- Rp {{ number_format($sale->discount_amount, 0, ',', '.') }}</td>
                    </tr>
                    @endif
                    <tr>
                        <th colspan="4" class="text-end">Total Tagihan</th>
                        <th class="text-end fs-6">Rp {{ number_format($sale->total_amount, 0, ',', '.') }}</th>
                    </tr>
                    <tr>
                        <td colspan="4" class="text-end small">Dibayar ({{ strtoupper($sale->payment_method) }})</td>
                        <td class="text-end">Rp {{ number_format($sale->customer_paid, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td colspan="4" class="text-end small">Kembalian</td>
                        <td class="text-end fw-semibold">Rp {{ number_format($sale->change_amount, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

@if($sale->status !== 'voided')
<div class="modal fade no-print" id="voidModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('sales.void', $sale->id) }}" class="modal-content rounded-4">
            @csrf
            <div class="modal-header">
                <h6 class="modal-title fw-bold text-danger">Konfirmasi Pembatalan (Void) Transaksi</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">
                    Membatalkan transaksi <strong>{{ $sale->receipt_number }}</strong> akan mengembalikan seluruh stok obat ke masing-masing batch asal dan mencatat log audit.
                </p>
                <label class="form-label small fw-semibold">Alasan Pembatalan <span class="text-danger">*</span></label>
                <textarea name="void_reason" rows="3" class="form-control" required
                    placeholder="Contoh: Salah input jumlah obat / pasien membatalkan pembelian resep..."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger btn-sm">Ya, Void Transaksi</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection