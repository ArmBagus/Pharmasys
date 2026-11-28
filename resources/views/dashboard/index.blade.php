@extends('layouts.app')

@section('title', 'Overview Dashboard')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Overview Operasional Apotek</h4>
        <p class="text-muted small mb-0">
            Pantauan stok, kedaluwarsa, komparasi supplier, dan target penjualan secara real-time.
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('owd.index') }}" class="btn btn-outline-dark btn-sm d-flex align-items-center gap-1">
            <i class="bi bi-lightning-charge"></i> Input Cepat OWD
        </a>
        <a href="{{ route('sales.index') }}" class="btn btn-ps-primary btn-sm d-flex align-items-center gap-1">
            <i class="bi bi-plus-lg"></i> Transaksi Baru
        </a>
    </div>
</div>

<!-- Summary Cards Grid -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <x-stat-card
            title="Total Produk Aktif"
            :value="number_format($stats['total_products'] ?? 0)"
            :subtitle="($stats['core_products'] ?? 0) . ' Produk Inti'"
            icon="bi-box-seam"
            badgeClass="ps-badge-info"
            badgeText="Katalog" />
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <x-stat-card
            title="Stok Menipis (Alert)"
            :value="number_format($stats['low_stock_count'] ?? 0)"
            subtitle="Di bawah minimum stock"
            icon="bi-exclamation-triangle"
            badgeClass="ps-badge-warning"
            badgeText="Perlu Restock" />
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <x-stat-card
            title="Mendekati Kedaluwarsa"
            :value="number_format($stats['near_expiry_count'] ?? 0)"
            subtitle="Batch dalam 90 hari ke depan"
            icon="bi-calendar-x"
            badgeClass="ps-badge-danger"
            badgeText="H-90 Alert" />
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <x-stat-card
            title="Total Supplier Aktif"
            :value="number_format($stats['total_suppliers'] ?? 0)"
            subtitle="Toleransi selisih harga 40%"
            icon="bi-truck"
            badgeClass="ps-badge-success"
            badgeText="PBF Terdaftar" />
    </div>
</div>

<!-- Chart & Recent Alerts -->
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-8">
        <div class="ps-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Tren Penjualan & Pembelian (7 Hari Terakhir)</h6>
                <span class="badge bg-light text-dark border">IDR</span>
            </div>
            <canvas id="salesOverviewChart" height="110"></canvas>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="ps-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Peringatan Stok & Kedaluwarsa</h6>
                <a href="{{ route('expiry.index') }}" class="small text-decoration-none">Detail</a>
            </div>
            <div class="d-flex flex-column gap-3">
                @forelse($criticalBatches ?? [] as $batch)
                <div class="p-3 rounded-3 border bg-light">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="fw-semibold small">{{ $batch->product_name }}</div>
                        <span class="badge ps-badge-warning">Sisa: {{ $batch->quantity_remaining }}</span>
                    </div>
                    <div class="text-muted mt-1" style="font-size: 0.78rem;">
                        Batch: <strong>{{ $batch->batch_number }}</strong> • Exp: {{ \Carbon\Carbon::parse($batch->expiry_date)->format('d M Y') }}
                    </div>
                </div>
                @empty
                <div class="text-center text-muted small py-4">
                    Tidak ada peringatan kritis saat ini.
                </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('salesOverviewChart');
        if (ctx) {
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'],
                    datasets: [{
                        label: 'Penjualan (Rp)',
                        data: [1250000, 1890000, 1540000, 2100000, 2450000, 2900000, 1950000],
                        borderColor: getComputedStyle(document.documentElement).getPropertyValue('--ps-primary').trim() || '#1e293b',
                        tension: 0.35,
                        fill: false
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            });
        }
    });
</script>
@endpush