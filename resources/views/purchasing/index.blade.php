@extends('layouts.app')

@section('title', 'Purchasing & Penerimaan Barang - PharmaSys')

@section('content')
<style>
    :root {
        --ps-primary: #186A60;
        --ps-primary-hover: #12524A;
        --ps-primary-soft: #E6F2F0;
        --ps-surface: #FFFFFF;
        --ps-text-main: #1E293B;
        --ps-text-muted: #64748B;
        --ps-border: #E2E8F0;
    }
    .ps-card {
        background: var(--ps-surface);
        border: 1px solid var(--ps-border);
        border-radius: 16px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
    }
    .ps-btn-primary {
        background-color: var(--ps-primary);
        border-color: var(--ps-primary);
        color: #fff;
        border-radius: 10px;
        font-weight: 500;
    }
    .ps-btn-primary:hover {
        background-color: var(--ps-primary-hover);
        color: #fff;
    }
    .ps-pill {
        border-radius: 999px;
        padding: 6px 14px;
        font-size: 0.85rem;
        border: 1px solid var(--ps-border);
        color: var(--ps-text-muted);
        background: #fff;
        text-decoration: none;
    }
    .ps-pill.active {
        background: var(--ps-primary);
        border-color: var(--ps-primary);
        color: #fff;
    }
</style>

<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1" style="color: var(--ps-text-main);">Purchasing & Faktur Pembelian</h4>
            <p class="text-muted mb-0 small">
                Cabang Aktif: <strong class="text-dark">{{ $activeBranch->branch_name }}</strong>
                ({{ $activeBranch->company->company_name ?? '-' }})
            </p>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <form method="GET" action="{{ route('purchasing.index') }}" class="d-flex align-items-center">
                <select name="branch_id" onchange="this.form.submit()" class="form-select form-select-sm rounded-3">
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ $b->id === $activeBranch->id ? 'selected' : '' }}>
                            {{ $b->branch_name }}
                        </option>
                    @endforeach
                </select>
            </form>

            <a href="{{ route('purchasing.create') }}" class="btn ps-btn-primary btn-sm px-3 py-2">
                + Input Pembelian
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 rounded-4 shadow-sm mb-4">
            {{ session('success') }}
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="ps-card p-3 h-100">
                <div class="text-muted small mb-1">Total Faktur Pembelian</div>
                <div class="fs-3 fw-bold">{{ number_format($summary['total_invoices']) }}</div>
                <span class="badge rounded-pill" style="background: var(--ps-primary-soft); color: var(--ps-primary);">
                    Tercatat & Masuk Batch
                </span>
            </div>
        </div>
        <div class="col-md-3">
            <div class="ps-card p-3 h-100">
                <div class="text-muted small mb-1">Faktur Bulan Ini</div>
                <div class="fs-3 fw-bold">{{ number_format($summary['invoices_this_month']) }}</div>
                <span class="text-muted small">Periode {{ now()->translatedFormat('F Y') }}</span>
            </div>
        </div>
        <div class="col-md-3">
            <div class="ps-card p-3 h-100">
                <div class="text-muted small mb-1">Belanja PBF Bulan Ini</div>
                <div class="fs-4 fw-bold">Rp {{ number_format($summary['total_spend_month'], 0, ',', '.') }}</div>
                <span class="text-muted small">Akumulasi Pembelian</span>
            </div>
        </div>
        <div class="col-md-3">
            <div class="ps-card p-3 h-100" style="background: var(--ps-primary); color: #fff;">
                <div class="small opacity-75 mb-1">Faktur Anomali Harga (&ge;40%)</div>
                <div class="fs-3 fw-bold">{{ number_format($summary['anomaly_count']) }}</div>
                <span class="badge rounded-pill bg-white text-dark">
                    Prioritas Audit Harga
                </span>
            </div>
        </div>
    </div>

    <div class="ps-card p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <form method="GET" action="{{ route('purchasing.index') }}" class="d-flex gap-2" style="min-width: 280px;">
                <input type="text" name="search" value="{{ request('search') }}"
                       class="form-control form-control-sm rounded-pill px-3"
                       placeholder="Cari No. PO, Faktur PBF, atau Supplier...">
                <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Cari</button>
            </form>

            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('purchasing.index') }}"
                   class="ps-pill {{ !request('anomaly_only') ? 'active' : '' }}">Semua Faktur</a>
                <a href="{{ route('purchasing.index', ['anomaly_only' => 1]) }}"
                   class="ps-pill {{ request('anomaly_only') ? 'active' : '' }}">Selisih Harga &ge;40%</a>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table align-middle table-hover mb-0">
                <thead class="table-light small text-uppercase text-muted">
                    <tr>
                        <th>No. Dokumen / Faktur</th>
                        <th>Supplier (PBF)</th>
                        <th>Tanggal</th>
                        <th class="text-end">Total Tagihan</th>
                        <th>Validasi Harga</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($purchaseOrders as $po)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $po->po_number }}</div>
                                <div class="small text-muted">Faktur PBF: {{ $po->invoice_number ?: '-' }}</div>
                            </td>
                            <td>{{ $po->supplier->supplier_name ?? '-' }}</td>
                            <td>{{ $po->po_date->format('d M Y') }}</td>
                            <td class="text-end fw-semibold">Rp {{ number_format($po->total_amount, 0, ',', '.') }}</td>
                            <td>
                                @if($po->anomaly_items_count > 0)
                                    <span class="badge rounded-pill bg-danger-subtle text-danger">
                                        ⚠️ {{ $po->anomaly_items_count }} Item Selisih &ge;40%
                                    </span>
                                @else
                                    <span class="badge rounded-pill bg-success-subtle text-success">
                                        ✓ Harga Normal
                                    </span>
                                @endif
                            </td>
                            <td class="text-end">
                                <a href="{{ route('purchasing.show', $po->id) }}" class="btn btn-sm btn-outline-secondary rounded-3">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                Belum ada transaksi pembelian pada cabang <strong>{{ $activeBranch->branch_name }}</strong>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $purchaseOrders->links() }}
        </div>
    </div>
</div>
@endsection