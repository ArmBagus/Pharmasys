@extends('layouts.app')

@section('title', 'Overview Dashboard')

@section('content')
<!-- Header Sapaan Ramah -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Halo, {{ explode(' ', auth()->user()->name ?? 'Apoteker')[0] }}! 👋</h4>
        <p class="text-muted small mb-0">
            Yuk cek kondisi stok obat, batch kedaluwarsa, dan performa apotek hari ini.
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('owd.index') }}" class="btn btn-ps-pill btn-sm d-flex align-items-center gap-2">
            <i class="bi bi-lightning-charge-fill text-warning"></i> OWD Quick Access
        </a>
        <a href="{{ route('products.index') }}" class="btn btn-ps-lime btn-sm d-flex align-items-center gap-2">
            <i class="bi bi-plus-circle-fill"></i> Tambah Produk Baru
        </a>
    </div>
</div>

<!-- Baris 1: 3 Kartu Statistik Utama (Seperti Total Products, Low Stock, Near Expiry di acuan) -->
<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <x-stat-card
            title="Total Produk Aktif"
            :value="number_format($stats['total_products'] ?? 0)"
            :subtitle="($stats['core_products'] ?? 0) . ' Produk Inti Prioritas'"
            icon="bi-capsule"
            badgeClass="ps-badge-success"
            badgeText="Katalog Aktif" />
    </div>
    <div class="col-12 col-md-4">
        <x-stat-card
            title="Stok Menipis (Low Stock)"
            :value="number_format($stats['low_stock_count'] ?? 0)"
            subtitle="Perlu segera dipesan ke PBF"
            icon="bi-exclamation-triangle-fill"
            badgeClass="ps-badge-warning"
            badgeText="Perlu Restock" />
    </div>
    <div class="col-12 col-md-4">
        <x-stat-card
            title="Mendekati Kedaluwarsa"
            :value="number_format($stats['near_expiry_count'] ?? 0)"
            subtitle="Batch dalam rentang H-90"
            icon="bi-calendar-x-fill"
            badgeClass="ps-badge-danger"
            badgeText="Pantau FEFO" />
    </div>
</div>

<!-- Baris 2: Kartu Highlight Kategori & Performa (Dengan 1 Kartu Hijau Gelap Unggulan) -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <x-stat-card
            :featured="true"
            title="Produk Inti (Core)"
            :value="number_format($stats['core_products'] ?? 0)"
            subtitle="Prioritas komparasi harga"
            icon="bi-stars"
            badgeText="★ Prioritas" />
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <x-stat-card
            title="Supplier PBF Aktif"
            :value="number_format($stats['total_suppliers'] ?? 0)"
            subtitle="Toleransi selisih 40%"
            icon="bi-truck"
            badgeClass="ps-badge-success"
            badgeText="Terverifikasi" />
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <x-stat-card
            title="Pengingat Kedaluwarsa"
            value="90 Hari"
            subtitle="Pengecekan batch otomatis"
            icon="bi-clock-history"
            badgeClass="ps-badge-info"
            badgeText="Scheduler Aktif" />
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <x-stat-card
            title="Status Target & Insentif"
            value="Aktif"
            subtitle="Monitoring pencapaian tim"
            icon="bi-trophy-fill"
            badgeClass="ps-badge-success"
            badgeText="On Track" />
    </div>
</div>

<!-- Baris 3: Tabel Interaktif Monitoring Batch & Stok (Seperti Tabel Produk di acuan) -->
<div class="ps-card p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div class="ps-search-box" style="width: 280px;">
            <i class="bi bi-search"></i>
            <input type="text" id="quickBatchSearch" class="form-control" placeholder="Filter cepat nama obat / batch...">
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <button type="button" class="btn btn-ps-pill btn-sm filter-status-btn active" data-filter="all">Semua</button>
            <button type="button" class="btn btn-ps-pill btn-sm filter-status-btn" data-filter="warning">Mendekati Exp</button>
            <button type="button" class="btn btn-ps-pill btn-sm filter-status-btn" data-filter="safe">Aman</button>
            <a href="{{ route('purchasing.index') }}" class="btn btn-ps-lime btn-sm ms-1">
                <i class="bi bi-plus-lg me-1"></i> Input Pembelian
            </a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table ps-table mb-0" id="dashboardBatchTable">
            <thead>
                <tr>
                    <th>No. Batch</th>
                    <th>Nama Produk</th>
                    <th>Sisa Stok</th>
                    <th>Tanggal Kedaluwarsa</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($criticalBatches ?? [] as $batch)
                @php
                $daysLeft = now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($batch->expiry_date), false);
                $isNearExp = $daysLeft <= 90;
                    @endphp
                    <tr data-status="{{ $isNearExp ? 'warning' : 'safe' }}">
                    <td class="fw-semibold text-muted">#{{ $batch->batch_number }}</td>
                    <td class="fw-bold">{{ $batch->product_name }}</td>
                    <td><span class="fw-semibold">{{ number_format($batch->quantity_remaining) }}</span> unit</td>
                    <td>{{ \Carbon\Carbon::parse($batch->expiry_date)->format('d-m-Y') }}</td>
                    <td>
                        @if($daysLeft < 0)
                            <span class="badge rounded-pill ps-badge-danger px-3 py-1">Expired</span>
                            @elseif($isNearExp)
                            <span class="badge rounded-pill ps-badge-warning px-3 py-1">H-{{ $daysLeft }} Hari</span>
                            @else
                            <span class="badge rounded-pill ps-badge-success px-3 py-1">In Stock (Aman)</span>
                            @endif
                    </td>
                    <td class="text-end">
                        <a href="{{ route('inventory.index') }}" class="btn btn-sm btn-light rounded-circle" title="Lihat Detail">
                            <i class="bi bi-eye"></i>
                        </a>
                    </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            Belum ada data batch stok pada cabang ini.
                        </td>
                    </tr>
                    @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Live Search & Filter Interaktif pada Tabel Dashboard
        const searchInput = document.getElementById('quickBatchSearch');
        const filterBtns = document.querySelectorAll('.filter-status-btn');
        const rows = document.querySelectorAll('#dashboardBatchTable tbody tr[data-status]');
        let currentFilter = 'all';

        function applyTableFilter() {
            const keyword = (searchInput?.value || '').toLowerCase();
            rows.forEach(row => {
                const textMatch = row.textContent.toLowerCase().includes(keyword);
                const statusMatch = currentFilter === 'all' || row.dataset.status === currentFilter;
                row.style.display = (textMatch && statusMatch) ? '' : 'none';
            });
        }

        if (searchInput) {
            searchInput.addEventListener('input', applyTableFilter);
        }

        filterBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                filterBtns.forEach(b => b.classList.remove('btn-ps-primary', 'text-white'));
                this.classList.add('btn-ps-primary', 'text-white');
                currentFilter = this.dataset.filter;
                applyTableFilter();
            });
        });
    });
</script>
@endpush