@extends('layouts.app')

@section('title', 'Stok Batch FEFO & Pergerakan')

@section('content')
<div>
    <!-- Header Halaman -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
            <h4 class="fw-bold mb-1">Inventori Batch (FEFO) & Mutasi Stok</h4>
            <p class="text-muted small mb-0">Pelacakan stok berdasarkan nomor batch, kedaluwarsa, dan kartu stok real-time.</p>
        </div>
        <button type="button" class="btn btn-ps-primary btn-sm px-3" data-bs-toggle="modal" data-bs-target="#adjustmentModal">
            <i class="bi bi-plus-slash-minus me-1"></i> Input Batch / Opname
        </button>
    </div>

    <!-- Alert Validasi Form -->
    @if ($errors->any())
    <div class="alert alert-danger rounded-4 border-0 small mb-3">
        <strong>Gagal menyimpan mutasi stok:</strong>
        <ul class="mb-0 mt-1">
            @foreach ($errors->all() as $err)
            <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- Strip Ringkas Stok Minimum (Bisa Di-expand agar Tidak Menuh-menuhin Layar) -->
    @if(\App\Services\FeatureService::enabled('low_stock_alert') && $lowStockItems->count() > 0)
    <div class="ps-card px-3 py-2 mb-3" style="border-left: 4px solid #f59e0b !important;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2 small">
                <i class="bi bi-exclamation-triangle-fill text-warning"></i>
                <span class="fw-semibold">{{ $lowStockItems->count() }} Produk di bawah batas stok minimum</span>
            </div>
            <button class="btn btn-link btn-sm text-decoration-none p-0 fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#lowStockCollapse" style="font-size: 0.78rem;">
                Lihat Daftar <i class="bi bi-chevron-down ms-1"></i>
            </button>
        </div>
        <div class="collapse mt-2 pt-2 border-top" id="lowStockCollapse">
            <div class="d-flex flex-wrap gap-2">
                @foreach($lowStockItems as $low)
                <span class="badge rounded-pill ps-badge-warning px-3 py-1">
                    {{ $low->product_name }}: <strong>{{ $low->current_stock }}</strong> / min {{ $low->minimum_stock }} {{ $low->unit }}
                </span>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    <!-- Panel Utama Proporsional (Mengikuti Tinggi Konten) -->
    <div class="ps-card p-3 p-md-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3 pb-3 border-bottom">
            <ul class="nav nav-pills gap-2" id="inventoryTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="btn btn-ps-pill btn-sm active px-3" id="batches-tab" data-bs-toggle="pill" data-bs-target="#batches-pane" type="button" role="tab">
                        <i class="bi bi-layers-fill me-1"></i> Stok Per Batch ({{ $batches->count() }})
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="btn btn-ps-pill btn-sm px-3" id="movements-tab" data-bs-toggle="pill" data-bs-target="#movements-pane" type="button" role="tab">
                        <i class="bi bi-clock-history me-1"></i> Riwayat Mutasi ({{ $movements->count() }})
                    </button>
                </li>
            </ul>

            <!-- Pencarian & Filter Cepat -->
            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="ps-search-box" style="width: 220px;">
                    <i class="bi bi-search"></i>
                    <input type="text" id="inventoryQuickSearch" class="form-control form-control-sm" placeholder="Cari obat / no. batch...">
                </div>
                <div class="btn-group btn-group-sm" id="batchStatusFilters">
                    <button type="button" class="btn btn-ps-pill btn-sm active inv-filter-btn" data-filter="all">Semua</button>
                    <button type="button" class="btn btn-ps-pill btn-sm inv-filter-btn" data-filter="warning">Kritis / H-90</button>
                    <button type="button" class="btn btn-ps-pill btn-sm inv-filter-btn" data-filter="safe">Aman</button>
                </div>
            </div>
        </div>

        <div class="tab-content" id="inventoryTabContent">
            <!-- Tab 1: Daftar Batch Aktif (Urut FEFO) -->
            <div class="tab-pane fade show active" id="batches-pane" role="tabpanel">
                <div class="table-responsive">
                    <table class="table ps-table align-middle mb-0" id="inventoryBatchTable">
                        <thead>
                            <tr>
                                <th>No. Batch</th>
                                <th>Produk</th>
                                <th>Kedaluwarsa</th>
                                <th>Harga Beli</th>
                                <th>Stok Awal</th>
                                <th>Sisa Stok</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($batches as $b)
                            @php
                            $daysLeft = now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($b->expiry_date), false);
                            $rowStatus = ($b->quantity_remaining == 0 || $daysLeft <= 90) ? 'warning' : 'safe' ;
                                @endphp
                                <tr data-status="{{ $rowStatus }}">
                                <td class="fw-semibold text-muted small">#{{ $b->batch_number }}</td>
                                <td class="fw-bold">{{ $b->product_name }}</td>
                                <td class="small">{{ \Carbon\Carbon::parse($b->expiry_date)->format('d M Y') }}</td>
                                <td class="small">Rp {{ number_format($b->purchase_price, 0, ',', '.') }}</td>
                                <td class="text-muted small">{{ $b->quantity_received }} {{ $b->unit }}</td>
                                <td class="fw-bold">{{ $b->quantity_remaining }} {{ $b->unit }}</td>
                                <td>
                                    @if($b->quantity_remaining == 0)
                                    <span class="badge rounded-pill bg-secondary">Habis</span>
                                    @elseif($daysLeft < 0)
                                        <span class="badge rounded-pill ps-badge-danger">Expired</span>
                                        @elseif($daysLeft <= 30)
                                            <span class="badge rounded-pill ps-badge-danger">Kritis (H-{{ $daysLeft }})</span>
                                            @elseif($daysLeft <= 90)
                                                <span class="badge rounded-pill ps-badge-warning">H-{{ $daysLeft }} Hari</span>
                                                @else
                                                <span class="badge rounded-pill ps-badge-success">Aman</span>
                                                @endif
                                </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">Belum ada batch stok tercatat.</td>
                                </tr>
                                @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab 2: Kartu Stok / Riwayat Mutasi -->
            <div class="tab-pane fade" id="movements-pane" role="tabpanel">
                <div class="table-responsive">
                    <table class="table ps-table align-middle mb-0" id="inventoryMovementTable">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Produk & Batch</th>
                                <th>Jenis</th>
                                <th>Jumlah</th>
                                <th>Saldo Akhir</th>
                                <th>Keterangan</th>
                                <th>Oleh</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($movements as $mv)
                            <tr>
                                <td class="small text-muted">{{ \Carbon\Carbon::parse($mv->created_at)->format('d/m/Y H:i') }}</td>
                                <td>
                                    <div class="fw-bold small">{{ $mv->product_name }}</div>
                                    <small class="text-muted">#{{ $mv->batch_number }}</small>
                                </td>
                                <td>
                                    @if(in_array($mv->movement_type, ['in', 'adjustment_in', 'return_in']))
                                    <span class="badge rounded-pill ps-badge-success">{{ strtoupper($mv->movement_type) }}</span>
                                    @else
                                    <span class="badge rounded-pill ps-badge-danger">{{ strtoupper($mv->movement_type) }}</span>
                                    @endif
                                </td>
                                <td class="fw-bold">{{ $mv->quantity }} {{ $mv->unit }}</td>
                                <td class="fw-semibold">{{ $mv->balance_after }} {{ $mv->unit }}</td>
                                <td class="small text-muted">{{ $mv->description }}</td>
                                <td class="small">{{ $mv->user_name }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">Belum ada riwayat mutasi stok.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Input Batch / Stock Adjustment -->
<div class="modal fade" id="adjustmentModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('inventory.adjustment') }}" method="POST" class="modal-content border-0 rounded-4 shadow">
            @csrf
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold">Input Batch Baru / Penyesuaian Stok</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Jenis Tindakan *</label>
                    <select name="adjustment_type" id="adjustmentType" class="form-select" required>
                        <option value="new_batch">Tambah Batch Stok Awal Baru</option>
                        <option value="adjustment_in">Penambahan Stok Batch Eksisting (Opname +)</option>
                        <option value="adjustment_out">Pengurangan Stok Batch Eksisting (Opname -)</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Pilih Produk *</label>
                    <select name="product_id" class="form-select" required>
                        @foreach($products as $p)
                        <option value="{{ $p->id }}">{{ $p->product_code }} — {{ $p->product_name }} ({{ $p->unit }})</option>
                        @endforeach
                    </select>
                </div>

                <div id="newBatchFields">
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Nomor Batch *</label>
                            <input type="text" name="batch_number" class="form-control" placeholder="BCH-2026-01">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Tanggal Kedaluwarsa *</label>
                            <input type="date" name="expiry_date" class="form-control">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Harga Beli Per Unit (Rp)</label>
                        <input type="number" name="purchase_price" class="form-control" value="0" min="0">
                    </div>
                </div>

                <div id="existingBatchField" class="mb-3 d-none">
                    <label class="form-label small fw-semibold">Pilih Batch Eksisting *</label>
                    <select name="batch_id" class="form-select">
                        @foreach($batches as $b)
                        <option value="{{ $b->id }}">#{{ $b->batch_number }} — {{ $b->product_name }} (Sisa: {{ $b->quantity_remaining }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Jumlah (Qty) *</label>
                    <input type="number" name="quantity" class="form-control" min="1" required>
                </div>

                <div>
                    <label class="form-label small fw-semibold">Catatan / Keterangan</label>
                    <input type="text" name="description" class="form-control" placeholder="Stok awal opname / koreksi fisik">
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-ps-pill btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-ps-primary btn-sm px-3">Simpan Mutasi</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const typeSelect = document.getElementById('adjustmentType');
        const newBatchFields = document.getElementById('newBatchFields');
        const existingBatchField = document.getElementById('existingBatchField');

        function toggleBatchFields() {
            const isNew = typeSelect.value === 'new_batch';
            newBatchFields.classList.toggle('d-none', !isNew);
            existingBatchField.classList.toggle('d-none', isNew);

            newBatchFields.querySelectorAll('input').forEach(el => el.disabled = !isNew);
            existingBatchField.querySelectorAll('select').forEach(el => el.disabled = isNew);
        }

        if (typeSelect) {
            toggleBatchFields();
            typeSelect.addEventListener('change', toggleBatchFields);
        }

        // Filter & Pencarian Instan pada Tabel Batch & Mutasi
        const searchInput = document.getElementById('inventoryQuickSearch');
        const filterBtns = document.querySelectorAll('.inv-filter-btn');
        const batchRows = document.querySelectorAll('#inventoryBatchTable tbody tr[data-status]');
        const movementRows = document.querySelectorAll('#inventoryMovementTable tbody tr');
        let activeFilter = 'all';

        function applyInventoryFilter() {
            const q = (searchInput?.value || '').toLowerCase();
            batchRows.forEach(row => {
                const matchText = row.textContent.toLowerCase().includes(q);
                const matchStatus = activeFilter === 'all' || row.dataset.status === activeFilter;
                row.style.display = (matchText && matchStatus) ? '' : 'none';
            });
            movementRows.forEach(row => {
                if (!row.querySelector('td[colspan]')) {
                    row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
                }
            });
        }

        searchInput?.addEventListener('input', applyInventoryFilter);
        filterBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                filterBtns.forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                activeFilter = this.dataset.filter;
                applyInventoryFilter();
            });
        });

        // Sembunyikan filter status batch saat pindah ke tab Riwayat Mutasi
        document.getElementById('movements-tab')?.addEventListener('shown.bs.tab', () => {
            document.getElementById('batchStatusFilters')?.classList.add('d-none');
        });
        document.getElementById('batches-tab')?.addEventListener('shown.bs.tab', () => {
            document.getElementById('batchStatusFilters')?.classList.remove('d-none');
        });
    });
</script>
@endpush