@extends('layouts.app')

@section('title', 'Laporan & Analitik Apotek - PharmaSys')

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
    .trend-bar-wrap {
        height: 150px;
        display: flex;
        align-items: flex-end;
        gap: 4px;
        justify-content: center;
    }
    .trend-bar-sales {
        width: 12px;
        background: var(--ps-primary);
        border-radius: 4px 4px 0 0;
        min-height: 3px;
        transition: height 0.25s ease;
    }
    .trend-bar-po {
        width: 12px;
        background: #F59E0B;
        border-radius: 4px 4px 0 0;
        min-height: 3px;
        transition: height 0.25s ease;
    }
    @media print {
        .no-print, nav, aside, .sidebar { display: none !important; }
        .ps-card { box-shadow: none !important; border: 1px solid #cbd5e1 !important; break-inside: avoid; }
    }
</style>

<div class="container-fluid py-3">
    <!-- Header & Filter Periode -->
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Laporan & Analitik Operasional</h4>
            <p class="text-muted small mb-0">
                Cabang: <strong class="text-dark">{{ $activeBranch->branch_name }}</strong> &bull;
                Periode: <strong>{{ \Illuminate\Support\Carbon::parse($startDate)->format('d M Y') }}</strong> s/d
                <strong>{{ \Illuminate\Support\Carbon::parse($endDate)->format('d M Y') }}</strong>
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2 no-print">
            <div class="dropdown">
                <button class="btn btn-outline-success btn-sm rounded-3 dropdown-toggle px-3 py-2" type="button" data-bs-toggle="dropdown">
                    Export Excel (CSV)
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 small">
                    <li>
                        <a class="dropdown-item" href="{{ route('reports.export', ['type' => 'sales', 'branch_id' => $activeBranch->id, 'start_date' => $startDate, 'end_date' => $endDate]) }}">
                            Laporan Penjualan (POS)
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="{{ route('reports.export', ['type' => 'purchasing', 'branch_id' => $activeBranch->id, 'start_date' => $startDate, 'end_date' => $endDate]) }}">
                            Laporan Pembelian (PBF)
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="{{ route('reports.export', ['type' => 'inventory', 'branch_id' => $activeBranch->id, 'start_date' => $startDate, 'end_date' => $endDate]) }}">
                            Laporan Valuasi & Batch Stok FEFO
                        </a>
                    </li>
                </ul>
            </div>

            <button type="button" onclick="window.print()" class="btn btn-outline-dark btn-sm rounded-3 px-3 py-2">
                Cetak / Simpan PDF
            </button>
        </div>
    </div>

    <!-- Bar Filter -->
    <form method="GET" action="{{ route('reports.index') }}" class="ps-card p-3 mb-4 no-print">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small text-muted mb-1">Cabang Apotek</label>
                <select name="branch_id" class="form-select form-select-sm rounded-3">
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ $b->id === $activeBranch->id ? 'selected' : '' }}>
                            {{ $b->branch_name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ $startDate }}" class="form-control form-control-sm rounded-3">
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ $endDate }}" class="form-control form-control-sm rounded-3">
            </div>
            <div class="col-md-5 d-flex flex-wrap gap-2">
                <button type="submit" class="btn ps-btn-primary btn-sm px-3">Terapkan Filter</button>
                <a href="{{ route('reports.index', ['branch_id' => $activeBranch->id, 'start_date' => now()->toDateString(), 'end_date' => now()->toDateString()]) }}"
                   class="btn btn-light border btn-sm">Hari Ini</a>
                <a href="{{ route('reports.index', ['branch_id' => $activeBranch->id, 'start_date' => now()->subDays(6)->toDateString(), 'end_date' => now()->toDateString()]) }}"
                   class="btn btn-light border btn-sm">7 Hari</a>
                <a href="{{ route('reports.index', ['branch_id' => $activeBranch->id, 'start_date' => now()->startOfMonth()->toDateString(), 'end_date' => now()->toDateString()]) }}"
                   class="btn btn-light border btn-sm">Bulan Ini</a>
            </div>
        </div>
    </form>

    <!-- 4 KPI Utama -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="ps-card p-3 h-100">
                <div class="text-muted small mb-1">Total Pendapatan (Omzet)</div>
                <div class="fs-4 fw-bold">Rp {{ number_format($report['kpi']['total_revenue'], 0, ',', '.') }}</div>
                <div class="small mt-1">
                    <span class="badge rounded-pill" style="background: var(--ps-primary-soft); color: var(--ps-primary);">
                        {{ $report['kpi']['total_transactions'] }} Struk Valid
                    </span>
                    @if($report['kpi']['voided_count'] > 0)
                        <span class="badge rounded-pill bg-danger-subtle text-danger">{{ $report['kpi']['voided_count'] }} Void</span>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="ps-card p-3 h-100">
                <div class="text-muted small mb-1">Estimasi Laba Kotor</div>
                <div class="fs-4 fw-bold text-success">Rp {{ number_format($report['kpi']['gross_profit'], 0, ',', '.') }}</div>
                <span class="text-muted small">
                    Margin: <strong>{{ $report['kpi']['gross_margin_pct'] }}%</strong> (HPP Rp {{ number_format($report['kpi']['total_cogs'], 0, ',', '.') }})
                </span>
            </div>
        </div>

        <div class="col-md-3">
            <div class="ps-card p-3 h-100">
                <div class="text-muted small mb-1">Total Belanja Pembelian (PBF)</div>
                <div class="fs-4 fw-bold">Rp {{ number_format($report['kpi']['total_purchasing'], 0, ',', '.') }}</div>
                <span class="text-muted small">
                    Dari <strong>{{ $report['kpi']['total_po_count'] }}</strong> faktur PBF diterima
                </span>
            </div>
        </div>

        <div class="col-md-3">
            <div class="ps-card p-3 h-100" style="background: var(--ps-primary); color: #fff;">
                <div class="small opacity-75 mb-1">Valuasi Aset Stok Aktif</div>
                <div class="fs-4 fw-bold">Rp {{ number_format($report['kpi']['stock_valuation'], 0, ',', '.') }}</div>
                <span class="badge rounded-pill bg-white text-dark mt-1">
                    {{ $report['kpi']['near_expiry_count'] }} Batch &le; 90 Hari Exp
                </span>
            </div>
        </div>
    </div>

    <!-- Grafik Tren Harian & Metode Pembayaran -->
    <div class="row g-3 mb-4">
        <div class="col-lg-8">
            <div class="ps-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h6 class="fw-bold mb-0">Tren Harian Penjualan vs Pembelian</h6>
                        <small class="text-muted">Perbandingan arus kas masuk (POS) dan belanja PBF harian</small>
                    </div>
                    <div class="d-flex gap-3 small">
                        <span><span class="d-inline-block rounded-1 me-1" style="width:10px;height:10px;background:#186A60;"></span>Penjualan</span>
                        <span><span class="d-inline-block rounded-1 me-1" style="width:10px;height:10px;background:#F59E0B;"></span>Pembelian</span>
                    </div>
                </div>

                @php
                    $maxDailyVal = 1;
                    foreach ($report['daily_trend'] as $d) {
                        $maxDailyVal = max($maxDailyVal, $d['sales'], $d['purchasing']);
                    }
                @endphp

                <div class="table-responsive">
                    <div class="d-flex align-items-end gap-2 pt-2" style="min-width: 520px;">
                        @foreach($report['daily_trend'] as $day)
                            @php
                                $salesH = $day['sales'] > 0 ? max(6, round(($day['sales'] / $maxDailyVal) * 140)) : 2;
                                $poH = $day['purchasing'] > 0 ? max(6, round(($day['purchasing'] / $maxDailyVal) * 140)) : 2;
                            @endphp
                            <div class="flex-fill text-center" title="{{ $day['full_date'] }} | Penjualan: Rp {{ number_format($day['sales'], 0, ',', '.') }} | Pembelian: Rp {{ number_format($day['purchasing'], 0, ',', '.') }}">
                                <div class="trend-bar-wrap border-bottom pb-1">
                                    <div class="trend-bar-sales" @style(['height: ' . $salesH . 'px'])></div>
                                    <div class="trend-bar-po" @style(['height: ' . $poH . 'px'])></div>
                                </div>
                                <div class="text-muted mt-1" style="font-size: 0.68rem;">{{ $day['date_label'] }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="ps-card p-4 h-100">
                <h6 class="fw-bold mb-1">Komposisi Metode Pembayaran</h6>
                <p class="text-muted small mb-3">Rata-rata belanja: <strong>Rp {{ number_format($report['kpi']['avg_basket_size'], 0, ',', '.') }}</strong>/struk</p>

                @forelse($report['payment_breakdown'] as $pay)
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="fw-semibold">{{ $pay['method'] }} ({{ $pay['count'] }}x)</span>
                            <span>Rp {{ number_format($pay['total'], 0, ',', '.') }} ({{ $pay['pct'] }}%)</span>
                        </div>
                        <div class="progress rounded-pill" style="height: 8px;">
                            <div class="progress-bar" style="background-color: var(--ps-primary);" @style(['width: ' . $pay['pct'] . '%'])></div>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-5 text-muted small">
                        Belum ada data pembayaran pada periode ini.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Tabel Analisis Produk Terlaris & Laba Kotor -->
    <div class="ps-card p-4 mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h6 class="fw-bold mb-0">Performa Produk Terlaris & Profitabilitas</h6>
                <small class="text-muted">Urutan obat berdasarkan omzet penjualan tertinggi pada periode terpilih</small>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table align-middle table-hover mb-0">
                <thead class="table-light small text-uppercase text-muted">
                    <tr>
                        <th>Produk Obat</th>
                        <th class="text-center">Terjual</th>
                        <th class="text-end">Total Omzet</th>
                        <th class="text-end">Total HPP</th>
                        <th class="text-end">Estimasi Laba Kotor</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($report['top_products'] as $prod)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $prod['product_name'] }}</div>
                                <div class="small text-muted">SKU: {{ $prod['product_code'] }}</div>
                            </td>
                            <td class="text-center fw-semibold">{{ number_format($prod['qty_sold']) }} {{ $prod['unit'] }}</td>
                            <td class="text-end">Rp {{ number_format($prod['revenue'], 0, ',', '.') }}</td>
                            <td class="text-end text-muted">Rp {{ number_format($prod['cogs'], 0, ',', '.') }}</td>
                            <td class="text-end fw-bold text-success">Rp {{ number_format($prod['gross_profit'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted small">
                                Belum ada item terjual pada rentang tanggal ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Audit Anomali Harga & Peringatan Batch FEFO -->
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="ps-card p-4 h-100">
                <h6 class="fw-bold mb-1">Audit Anomali Harga Supplier (&ge;40%)</h6>
                <p class="text-muted small mb-3">Item faktur pembelian dengan lonjakan/selisih harga ekstrem</p>

                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th>Produk & Supplier</th>
                                <th class="text-end">Harga Beli</th>
                                <th class="text-end">Selisih</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($report['price_anomalies'] as $anom)
                                <tr>
                                    <td>
                                        <div class="fw-semibold small">{{ $anom['product_name'] }}</div>
                                        <div class="text-muted" style="font-size: 0.72rem;">
                                            {{ $anom['supplier_name'] }} ({{ $anom['po_number'] }})
                                        </div>
                                    </td>
                                    <td class="text-end small">Rp {{ number_format($anom['unit_price'], 0, ',', '.') }}</td>
                                    <td class="text-end">
                                        <span class="badge bg-danger-subtle text-danger">
                                            {{ $anom['price_variance_pct'] > 0 ? '+' : '' }}{{ $anom['price_variance_pct'] }}%
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center py-4 text-muted small">
                                        Tidak ditemukan anomali harga supplier pada periode ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="ps-card p-4 h-100">
                <h6 class="fw-bold mb-1">Pemantauan Batch FEFO (&le; 90 Hari Kedaluwarsa)</h6>
                <p class="text-muted small mb-3">Prioritas pengeluaran stok agar tidak menjadi kerugian kedaluwarsa</p>

                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th>Obat & No. Batch</th>
                                <th class="text-center">Sisa Stok</th>
                                <th class="text-end">Status Exp</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($report['near_expiry_batches'] as $batch)
                                <tr>
                                    <td>
                                        <div class="fw-semibold small">{{ $batch['product_name'] }}</div>
                                        <div class="text-muted" style="font-size: 0.72rem;">Batch: {{ $batch['batch_number'] }} &bull; Exp: {{ $batch['expiry_date'] }}</div>
                                    </td>
                                    <td class="text-center small fw-semibold">{{ $batch['quantity_remaining'] }} {{ $batch['unit'] }}</td>
                                    <td class="text-end">
                                        @if($batch['days_left'] < 0)
                                            <span class="badge bg-danger">Kedaluwarsa</span>
                                        @else
                                            <span class="badge bg-warning-subtle text-dark">H-{{ $batch['days_left'] }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center py-4 text-muted small">
                                        Seluruh batch stok cabang berada dalam rentang kedaluwarsa aman (&gt; 90 hari).
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection