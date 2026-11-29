@extends('layouts.app')

@section('title', 'Penjualan (POS) - PharmaSys')

@section('content')
<style>
    :root {
        --ps-primary: #186A60;
        --ps-primary-hover: #12524A;
        --ps-primary-soft: #E6F2F0;
        --ps-border: #E2E8F0;
    }

    .ps-card {
        background: #fff;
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
        color: #64748B;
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
            <h4 class="fw-bold mb-1">Penjualan & Point of Sale (POS)</h4>
            <p class="text-muted small mb-0">
                Cabang Aktif: <strong class="text-dark">{{ $activeBranch->branch_name }}</strong> &bull;
                Metode Pengeluaran Stok: <span class="badge bg-success-subtle text-success">FEFO Otomatis</span>
            </p>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <form method="GET" action="{{ route('sales.index') }}">
                <select name="branch_id" onchange="this.form.submit()" class="form-select form-select-sm rounded-3">
                    @foreach($branches as $b)
                    <option value="{{ $b->id }}" {{ $b->id === $activeBranch->id ? 'selected' : '' }}>
                        {{ $b->branch_name }}
                    </option>
                    @endforeach
                </select>
            </form>

            <a href="{{ route('sales.create') }}" class="btn ps-btn-primary btn-sm px-3 py-2">
                + Buka Kasir POS
            </a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="ps-card p-3 h-100">
                <div class="text-muted small mb-1">Omzet Penjualan Hari Ini</div>
                <div class="fs-4 fw-bold">Rp {{ number_format($summary['today_revenue'], 0, ',', '.') }}</div>
                <span class="badge rounded-pill" style="background: var(--ps-primary-soft); color: var(--ps-primary);">
                    {{ $summary['today_count'] }} Struk Selesai
                </span>
            </div>
        </div>
        <div class="col-md-3">
            <div class="ps-card p-3 h-100">
                <div class="text-muted small mb-1">Akumulasi Omzet Bulan Ini</div>
                <div class="fs-4 fw-bold">Rp {{ number_format($incentive['total_revenue'], 0, ',', '.') }}</div>
                <span class="text-muted small">Dari {{ $incentive['transaction_count'] }} transaksi valid</span>
            </div>
        </div>
        <div class="col-md-3">
            <div class="ps-card p-3 h-100">
                <div class="text-muted small mb-1">Transaksi Dibatalkan (Void)</div>
                <div class="fs-3 fw-bold text-danger">{{ $summary['voided_count'] }}</div>
                <span class="text-muted small">Stok batch otomatis dikembalikan</span>
            </div>
        </div>
        <div class="col-md-3">
            @php $progressPct = min(100, max(0, (float) ($incentive['progress_pct'] ?? 0))); @endphp
            <div class="ps-card p-3 h-100" style="background: var(--ps-primary); color: #fff;">
                <div class="small opacity-75 mb-1">Capaian Target Insentif</div>
                <div class="fs-3 fw-bold">{{ $progressPct }}%</div>
                <div class="progress bg-white bg-opacity-25 mt-1" style="height: 6px;">
                    <div class="progress-bar bg-white" @style(['width: ' . $progressPct . ' %'])></div>
                </div>
            </div>
        </div>
    </div>

    <div class="ps-card p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <form method="GET" action="{{ route('sales.index') }}" class="d-flex gap-2" style="min-width: 280px;">
                <input type="text" name="search" value="{{ request('search') }}"
                    class="form-control form-control-sm rounded-pill px-3"
                    placeholder="Cari No. Struk atau Nama Pelanggan...">
                <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Cari</button>
            </form>

            <div class="d-flex gap-2">
                <a href="{{ route('sales.index') }}" class="ps-pill {{ !request('status') ? 'active' : '' }}">Semua</a>
                <a href="{{ route('sales.index', ['status' => 'completed']) }}" class="ps-pill {{ request('status') === 'completed' ? 'active' : '' }}">Selesai</a>
                <a href="{{ route('sales.index', ['status' => 'voided']) }}" class="ps-pill {{ request('status') === 'voided' ? 'active' : '' }}">Void</a>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table align-middle table-hover mb-0">
                <thead class="table-light small text-uppercase text-muted">
                    <tr>
                        <th>No. Struk</th>
                        <th>Waktu Transaksi</th>
                        <th>Pelanggan</th>
                        <th>Metode Bayar</th>
                        <th class="text-end">Total Bayar</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sales as $sale)
                    <tr>
                        <td class="fw-semibold">{{ $sale->receipt_number }}</td>
                        <td class="small">{{ $sale->sale_date->format('d M Y, H:i') }}</td>
                        <td>{{ $sale->customer_name ?? 'Pelanggan Umum' }}</td>
                        <td><span class="badge bg-light text-dark border text-uppercase">{{ $sale->payment_method }}</span></td>
                        <td class="text-end fw-semibold">Rp {{ number_format($sale->total_amount, 0, ',', '.') }}</td>
                        <td>
                            @if($sale->status === 'voided')
                            <span class="badge rounded-pill bg-danger-subtle text-danger">VOID</span>
                            @else
                            <span class="badge rounded-pill bg-success-subtle text-success">Selesai</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <a href="{{ route('sales.show', $sale->id) }}" class="btn btn-sm btn-outline-secondary rounded-3">
                                Struk / Detail
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            Belum ada transaksi penjualan pada cabang <strong>{{ $activeBranch->branch_name }}</strong>.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $sales->links() }}
        </div>
    </div>
</div>
@endsection