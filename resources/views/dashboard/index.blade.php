@extends('layouts.app')

@section('title', 'Overview Dashboard')

@section('content')
<div>
    <!-- Header Bersih -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2">
                <h4 class="fw-bold mb-0">Halo, {{ explode(' ', auth()->user()->name ?? 'Apoteker')[0] }}!</h4>
                <span class="badge rounded-pill bg-white text-dark border px-3 py-1 fw-medium d-none d-sm-inline-flex align-items-center gap-2" style="font-size: 0.74rem;">
                    <span class="rounded-circle d-inline-block" style="width:7px;height:7px;background:#10b981;"></span>
                    <span id="liveDashboardClock">10:40:00</span> WIB
                </span>
            </div>
            <p class="text-muted small mb-0 mt-1">Ringkasan operasional stok, kepatuhan FEFO, dan mitra PBF cabang aktif.</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('owd.index') }}" class="btn btn-ps-pill btn-sm px-3">
                <i class="bi bi-lightning-charge-fill text-warning me-1"></i> OWD Mode
            </a>
            <a href="{{ route('products.index') }}" class="btn btn-ps-lime btn-sm px-3">
                <i class="bi bi-plus-lg me-1"></i> Produk Baru
            </a>
        </div>
    </div>

    <!-- Baris 1: 4 Kartu KPI Utama -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3 stat-trigger" data-quick-filter="all" style="cursor: pointer;" title="Tampilkan semua batch">
            <x-stat-card
                :featured="true"
                title="Total Produk Aktif"
                :value="number_format($stats['total_products'] ?? 0)"
                :subtitle="($stats['core_products'] ?? 0) . ' Produk Inti'"
                icon="bi-capsule"
                badgeText="Katalog" />
        </div>
        <div class="col-6 col-xl-3 stat-trigger" data-quick-filter="low" style="cursor: pointer;" title="Filter stok menipis">
            <x-stat-card
                title="Stok Menipis"
                :value="number_format($stats['low_stock_count'] ?? 0)"
                subtitle="Perlu restock PBF"
                icon="bi-exclamation-triangle"
                badgeClass="ps-badge-warning"
                badgeText="Low Stock" />
        </div>
        <div class="col-6 col-xl-3 stat-trigger" data-quick-filter="warning" style="cursor: pointer;" title="Filter batch H-90">
            <x-stat-card
                title="Mendekati Exp"
                :value="number_format($stats['near_expiry_count'] ?? 0)"
                subtitle="Rentang H-90 hari"
                icon="bi-calendar-x"
                badgeClass="ps-badge-danger"
                badgeText="FEFO Alert" />
        </div>
        <div class="col-6 col-xl-3" onclick="window.location='{{ route('suppliers.index') }}';" style="cursor: pointer;" title="Buka daftar supplier">
            <x-stat-card
                title="Supplier PBF"
                :value="number_format($stats['total_suppliers'] ?? 0)"
                subtitle="Mitra aktif terdaftar"
                icon="bi-truck"
                badgeClass="ps-badge-success"
                badgeText="Aktif" />
        </div>
    </div>

    <!-- Hitung Data Kesehatan Batch -->
    @php
    $safeCount = 0;
    $warnCount = 0;
    $expCount = 0;
    foreach ($criticalBatches ?? [] as $cb) {
    $d = now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($cb->expiry_date), false);
    if ($d < 0) $expCount++;
        elseif ($d <=90) $warnCount++;
        else $safeCount++;
        }
        $totalBatch=max($safeCount + $warnCount + $expCount, 1);
        $safePct=round(($safeCount / $totalBatch) * 100);
        $warnPct=round(($warnCount / $totalBatch) * 100);
        $hasAnyBatch=($safeCount + $warnCount + $expCount)> 0;
        $g1 = $hasAnyBatch ? $safePct : 100;
        $g2 = $hasAnyBatch ? ($safePct + $warnPct) : 100;
        $donutGradient = $hasAnyBatch
        ? "conic-gradient(#1f7a75 0% {$g1}%, #f59e0b {$g1}% {$g2}%, #e11d48 {$g2}% 100%)"
        : "conic-gradient(#d9f3ec 0% 100%)";
        @endphp

        <!-- Baris 2: Tabel FEFO & Distribusi Batch -->
        <div class="row g-3 align-items-start">
            <div class="col-12 col-xl-8">
                <div class="ps-card p-3 p-md-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-ps-pill btn-sm filter-status-btn active" data-filter="all">Semua</button>
                            <button type="button" class="btn btn-ps-pill btn-sm filter-status-btn" data-filter="warning">Mendekati Exp</button>
                            <button type="button" class="btn btn-ps-pill btn-sm filter-status-btn" data-filter="safe">Aman</button>
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <div class="ps-search-box" style="width: 215px;">
                                <i class="bi bi-search"></i>
                                <input type="text" id="quickBatchSearch" class="form-control form-control-sm" placeholder="Cari obat / batch...">
                            </div>
                            <a href="{{ route('purchasing.index') }}" class="btn btn-ps-primary btn-sm px-3">
                                <i class="bi bi-plus-lg"></i> Restock
                            </a>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table ps-table align-middle mb-0" id="dashboardBatchTable">
                            <thead>
                                <tr>
                                    <th>Batch</th>
                                    <th>Nama Produk</th>
                                    <th>Sisa Stok</th>
                                    <th>Kedaluwarsa</th>
                                    <th>Status</th>
                                    <th class="text-end">Detail</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($criticalBatches ?? [] as $batch)
                                @php
                                $daysLeft = now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($batch->expiry_date), false);
                                $isNearExp = $daysLeft <= 90;
                                    $statusLabel=$daysLeft < 0 ? 'Expired' : ($isNearExp ? "H-{$daysLeft} Hari" : 'Aman' );
                                    @endphp
                                    <tr data-status="{{ $isNearExp ? 'warning' : 'safe' }}" data-low="{{ $batch->quantity_remaining <= 10 ? '1' : '0' }}">
                                    <td class="text-muted small fw-semibold">#{{ $batch->batch_number }}</td>
                                    <td class="fw-bold">{{ $batch->product_name }}</td>
                                    <td>{{ number_format($batch->quantity_remaining) }} <span class="text-muted small">unit</span></td>
                                    <td class="small">{{ \Carbon\Carbon::parse($batch->expiry_date)->format('d M Y') }}</td>
                                    <td>
                                        @if($daysLeft < 0)
                                            <span class="badge rounded-pill ps-badge-danger px-2 py-1">Expired</span>
                                            @elseif($isNearExp)
                                            <span class="badge rounded-pill ps-badge-warning px-2 py-1">H-{{ $daysLeft }}</span>
                                            @else
                                            <span class="badge rounded-pill ps-badge-success px-2 py-1">Aman</span>
                                            @endif
                                    </td>
                                    <td class="text-end">
                                        <button type="button"
                                            class="btn btn-sm btn-light rounded-circle btn-batch-preview"
                                            title="Pratinjau Batch"
                                            data-batch="{{ $batch->batch_number }}"
                                            data-product="{{ $batch->product_name }}"
                                            data-stock="{{ number_format($batch->quantity_remaining) }} unit"
                                            data-expiry="{{ \Carbon\Carbon::parse($batch->expiry_date)->format('d M Y') }}"
                                            data-status="{{ $statusLabel }}">
                                            <i class="bi bi-arrow-up-right"></i>
                                        </button>
                                    </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">Belum ada data batch stok pada cabang ini.</td>
                                    </tr>
                                    @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-12 col-xl-4">
                <div class="ps-card p-3 p-md-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold mb-0">Kesehatan Batch FEFO</h6>
                        <span class="badge rounded-pill ps-badge-success" style="font-size: 0.7rem;">{{ $hasAnyBatch ? $safePct . '% Aman' : 'Siap' }}</span>
                    </div>

                    <div class="d-flex align-items-center justify-content-around my-3">
                        <div class="position-relative rounded-circle d-flex align-items-center justify-content-center shadow-sm"
                            style="width: 132px; height: 132px; background: {{ $donutGradient }};">
                            <div class="rounded-circle bg-white d-flex flex-column align-items-center justify-content-center"
                                style="width: 92px; height: 92px;">
                                <span class="fw-bold fs-4 lh-1 text-dark">{{ $safeCount + $warnCount + $expCount }}</span>
                                <small class="text-muted" style="font-size: 0.7rem;">Batch</small>
                            </div>
                        </div>

                        <div class="d-flex flex-column gap-2 small">
                            <div class="stat-trigger d-flex align-items-center gap-2 py-1 px-2 rounded-3" data-quick-filter="safe" style="cursor: pointer;">
                                <span class="rounded-circle d-inline-block" style="width: 9px; height: 9px; background: #1f7a75;"></span>
                                <span>Aman: <strong>{{ $safeCount }}</strong></span>
                            </div>
                            <div class="stat-trigger d-flex align-items-center gap-2 py-1 px-2 rounded-3" data-quick-filter="warning" style="cursor: pointer;">
                                <span class="rounded-circle d-inline-block" style="width: 9px; height: 9px; background: #f59e0b;"></span>
                                <span>H-90: <strong>{{ $warnCount }}</strong></span>
                            </div>
                            <div class="d-flex align-items-center gap-2 py-1 px-2">
                                <span class="rounded-circle d-inline-block" style="width: 9px; height: 9px; background: #e11d48;"></span>
                                <span>Expired: <strong>{{ $expCount }}</strong></span>
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 border-top d-flex justify-content-between align-items-center small">
                        <span class="text-muted">Aturan Pengeluaran</span>
                        <a href="{{ route('expiry.index') }}" class="fw-semibold text-decoration-none">FEFO Aktif &rarr;</a>
                    </div>
                </div>
            </div>
        </div>
</div>

<!-- Modal Quick Preview Batch -->
<div class="modal fade" id="batchPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 rounded-4 shadow-lg">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold">Detail Batch</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body small">
                <div class="p-3 rounded-3 mb-3" style="background: var(--ps-primary-soft);">
                    <div class="text-muted" style="font-size: 0.7rem;">Nomor Batch</div>
                    <div class="fw-bold fs-6 text-dark" id="pvBatchNumber">-</div>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted">Produk</span>
                    <span class="fw-semibold text-end" id="pvProductName">-</span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted">Sisa Stok</span>
                    <span class="fw-bold" id="pvStock">-</span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted">Kedaluwarsa</span>
                    <span class="fw-semibold" id="pvExpiry">-</span>
                </div>
                <div class="d-flex justify-content-between py-1">
                    <span class="text-muted">Status</span>
                    <span class="fw-bold" id="pvStatus">-</span>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <a href="{{ route('inventory.index') }}" class="btn btn-ps-primary btn-sm w-100">Kelola di Stok & Batch</a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const clockEl = document.getElementById('liveDashboardClock');

        function updateClock() {
            if (!clockEl) return;
            const now = new Date();
            clockEl.textContent = [now.getHours(), now.getMinutes(), now.getSeconds()]
                .map(n => String(n).padStart(2, '0')).join(':');
        }
        updateClock();
        setInterval(updateClock, 1000);

        const searchInput = document.getElementById('quickBatchSearch');
        const filterBtns = document.querySelectorAll('.filter-status-btn');
        const rows = document.querySelectorAll('#dashboardBatchTable tbody tr[data-status]');
        let currentFilter = 'all';

        function setFilter(filter) {
            currentFilter = filter;
            filterBtns.forEach(b => b.classList.toggle('active', b.dataset.filter === filter));
            const keyword = (searchInput?.value || '').toLowerCase();
            rows.forEach(row => {
                const textMatch = row.textContent.toLowerCase().includes(keyword);
                let statusMatch = true;
                if (filter === 'low') statusMatch = row.dataset.low === '1';
                else if (filter !== 'all') statusMatch = row.dataset.status === filter;
                row.style.display = (textMatch && statusMatch) ? '' : 'none';
            });
        }

        searchInput?.addEventListener('input', () => setFilter(currentFilter));
        filterBtns.forEach(btn => btn.addEventListener('click', () => setFilter(btn.dataset.filter)));
        document.querySelectorAll('.stat-trigger').forEach(el => {
            el.addEventListener('click', () => setFilter(el.dataset.quickFilter));
        });

        // Pindahkan modal ke body agar selalu di atas backdrop & bisa diklik
        const previewModalEl = document.getElementById('batchPreviewModal');
        if (previewModalEl) {
            document.body.appendChild(previewModalEl);
            const previewModal = bootstrap.Modal.getOrCreateInstance(previewModalEl);

            document.querySelectorAll('.btn-batch-preview').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    document.getElementById('pvBatchNumber').textContent = '#' + this.dataset.batch;
                    document.getElementById('pvProductName').textContent = this.dataset.product;
                    document.getElementById('pvStock').textContent = this.dataset.stock;
                    document.getElementById('pvExpiry').textContent = this.dataset.expiry;
                    document.getElementById('pvStatus').textContent = this.dataset.status;
                    previewModal.show();
                });
            });
        }
    });
</script>
@endpush