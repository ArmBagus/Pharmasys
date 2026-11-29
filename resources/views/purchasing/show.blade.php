@extends('layouts.app')

@section('title', 'Detail Faktur ' . $purchaseOrder->po_number . ' - PharmaSys')

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Detail Faktur {{ $purchaseOrder->po_number }}</h4>
            <p class="text-muted small mb-0">
                {{ $purchaseOrder->branch->branch_name }} &bull; Supplier: <strong>{{ $purchaseOrder->supplier->supplier_name }}</strong>
            </p>
        </div>
        <a href="{{ route('purchasing.index') }}" class="btn btn-outline-secondary btn-sm rounded-3">
            &larr; Kembali
        </a>
    </div>

    @if(session('success'))
    <div class="alert alert-success border-0 rounded-4 shadow-sm mb-4">
        {{ session('success') }}
    </div>
    @endif

    <div class="card border-0 rounded-4 shadow-sm p-4">
        <div class="row mb-4 small">
            <div class="col-md-3">
                <div class="text-muted">No. Faktur PBF</div>
                <div class="fw-semibold">{{ $purchaseOrder->invoice_number ?: '-' }}</div>
            </div>
            <div class="col-md-3">
                <div class="text-muted">Tanggal Faktur</div>
                <div class="fw-semibold">{{ $purchaseOrder->po_date->format('d M Y') }}</div>
            </div>
            <div class="col-md-3">
                <div class="text-muted">Jatuh Tempo</div>
                <div class="fw-semibold">{{ $purchaseOrder->due_date ? $purchaseOrder->due_date->format('d M Y') : '-' }}</div>
            </div>
            <div class="col-md-3">
                <div class="text-muted">Diinput Oleh</div>
                <div class="fw-semibold">{{ $purchaseOrder->creator->name ?? 'Super Admin' }}</div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead class="table-light small">
                    <tr>
                        <th>Produk</th>
                        <th>No. Batch</th>
                        <th>Expired Date</th>
                        <th class="text-center">Qty</th>
                        <th class="text-end">Harga Satuan</th>
                        <th>Status Selisih Harga (&ge;{{ $tolerancePct }}%)</th>
                        <th class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($purchaseOrder->items as $item)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $item->product->product_name }}</div>
                            <div class="small text-muted">SKU: {{ $item->product->product_code }}</div>
                        </td>
                        <td><span class="badge bg-light text-dark border">{{ $item->batch_number }}</span></td>
                        <td>{{ $item->expiry_date->format('d M Y') }}</td>
                        <td class="text-center">{{ $item->quantity }}</td>
                        <td class="text-end">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                        <td>
                            @if($item->has_price_alert)
                            <span class="badge rounded-pill bg-danger-subtle text-danger">
                                ⚠️ Anomali ({{ $item->price_variance_pct > 0 ? '+' : '' }}{{ $item->price_variance_pct }}%)
                            </span>
                            @else
                            <span class="badge rounded-pill bg-success-subtle text-success">
                                Normal ({{ $item->price_variance_pct }}%)
                            </span>
                            @endif
                        </td>
                        <td class="text-end fw-semibold">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot class="table-light">
                    <tr>
                        <th colspan="6" class="text-end">Total Tagihan Faktur</th>
                        <th class="text-end fs-6">Rp {{ number_format($purchaseOrder->total_amount, 0, ',', '.') }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection