@extends('layouts.app')

@section('title', 'Manajemen Kedaluwarsa (Expiry Date)')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Manajemen Kedaluwarsa (Expiry Date Monitoring)</h4>
        <p class="text-muted small mb-0">
            Pemantauan masa simpan obat per batch (Kritis: &le; {{ $criticalDays }} hari, Waspada: &le; {{ $warningDays }} hari).
        </p>
    </div>
    <a href="{{ route('inventory.index') }}" class="btn btn-ps-pill btn-sm">
        <i class="bi bi-layers me-1"></i> Lihat Kartu Stok FEFO
    </a>
</div>

<!-- KPI Cards Status Kedaluwarsa -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="ps-card p-3" style="border-left: 4px solid #dc2626 !important;">
            <div class="text-muted small mb-1">Sudah Kedaluwarsa (Expired)</div>
            <div class="fs-4 fw-bold text-danger">{{ $expiredCount }} <span class="fs-6 fw-normal text-muted">Batch</span></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="ps-card p-3" style="border-left: 4px solid #ea580c !important;">
            <div class="text-muted small mb-1">Kritis (&le; H-{{ $criticalDays }})</div>
            <div class="fs-4 fw-bold text-warning">{{ $criticalCount }} <span class="fs-6 fw-normal text-muted">Batch</span></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="ps-card p-3" style="border-left: 4px solid #eab308 !important;">
            <div class="text-muted small mb-1">Waspada (&le; H-{{ $warningDays }})</div>
            <div class="fs-4 fw-bold">{{ $warningCount }} <span class="fs-6 fw-normal text-muted">Batch</span></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="ps-card p-3">
            <div class="text-muted small mb-1">Potensi Kerugian (Expired + Kritis)</div>
            <div class="fs-5 fw-bold text-danger">Rp {{ number_format($atRiskValue, 0, ',', '.') }}</div>
        </div>
    </div>
</div>

<!-- Tab Filter Kategori Expiry -->
<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="{{ route('expiry.index', ['status' => 'all']) }}"
       class="btn btn-sm {{ $filterStatus === 'all' ? 'btn-ps-primary' : 'btn-ps-pill' }}">
        Semua Batch
    </a>
    <a href="{{ route('expiry.index', ['status' => 'expired']) }}"
       class="btn btn-sm {{ $filterStatus === 'expired' ? 'btn-danger' : 'btn-ps-pill' }}">
        Expired ({{ $expiredCount }})
    </a>
    <a href="{{ route('expiry.index', ['status' => 'critical']) }}"
       class="btn btn-sm {{ $filterStatus === 'critical' ? 'btn-warning' : 'btn-ps-pill' }}">
        Kritis &le; {{ $criticalDays }} Hari ({{ $criticalCount }})
    </a>
    <a href="{{ route('expiry.index', ['status' => 'warning']) }}"
       class="btn btn-sm {{ $filterStatus === 'warning' ? 'btn-ps-primary' : 'btn-ps-pill' }}">
        Waspada &le; {{ $warningDays }} Hari ({{ $warningCount }})
    </a>
    <a href="{{ route('expiry.index', ['status' => 'quarantined']) }}"
       class="btn btn-sm {{ $filterStatus === 'quarantined' ? 'btn-secondary' : 'btn-ps-pill' }}">
        Karantina
    </a>
    <a href="{{ route('expiry.index', ['status' => 'safe']) }}"
       class="btn btn-sm {{ $filterStatus === 'safe' ? 'btn-success' : 'btn-ps-pill' }}">
        Aman
    </a>
</div>

<!-- Tabel Monitoring Batch -->
<div class="ps-card p-4">
    <div class="table-responsive">
        <table class="table ps-table mb-0 align-middle">
            <thead>
                <tr>
                    <th>No. Batch</th>
                    <th>Produk & Kategori</th>
                    <th>Tgl Kedaluwarsa</th>
                    <th>Sisa Waktu</th>
                    <th>Sisa Stok</th>
                    <th>Nilai Aset</th>
                    <th>Status</th>
                    <th class="text-end">Tindakan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($batches as $b)
                <tr>
                    <td class="fw-semibold text-muted">#{{ $b->batch_number }}</td>
                    <td>
                        <div class="fw-bold">{{ $b->product_name }}</div>
                        <small class="text-muted">{{ $b->product_code }} • {{ $b->category_name ?? 'Umum' }}</small>
                    </td>
                    <td class="fw-semibold">{{ \Carbon\Carbon::parse($b->expiry_date)->format('d M Y') }}</td>
                    <td>
                        @if($b->days_left < 0)
                            <span class="text-danger fw-bold">Lewat {{ abs($b->days_left) }} hari</span>
                        @elseif($b->days_left == 0)
                            <span class="text-danger fw-bold">Hari ini!</span>
                        @else
                            <span class="fw-semibold">H-{{ $b->days_left }} hari</span>
                        @endif
                    </td>
                    <td class="fw-bold">{{ $b->quantity_remaining }} {{ $b->unit }}</td>
                    <td class="text-muted small">Rp {{ number_format($b->potential_loss, 0, ',', '.') }}</td>
                    <td>
                        @if($b->expiry_category === 'quarantined')
                            <span class="badge rounded-pill bg-secondary">Dikarantina</span>
                        @elseif($b->expiry_category === 'expired')
                            <span class="badge rounded-pill ps-badge-danger">Expired</span>
                        @elseif($b->expiry_category === 'critical')
                            <span class="badge rounded-pill ps-badge-danger">Kritis</span>
                        @elseif($b->expiry_category === 'warning')
                            <span class="badge rounded-pill ps-badge-warning">Waspada</span>
                        @else
                            <span class="badge rounded-pill ps-badge-success">Aman</span>
                        @endif
                    </td>
                    <td class="text-end">
                        @if($b->quantity_remaining > 0)
                        <button type="button"
                                class="btn btn-outline-danger btn-sm"
                                data-bs-toggle="modal"
                                data-bs-target="#disposeModal"
                                data-batch-id="{{ $b->id }}"
                                data-batch-number="{{ $b->batch_number }}"
                                data-product-name="{{ $b->product_name }}"
                                data-qty="{{ $b->quantity_remaining }} {{ $b->unit }}">
                            <i class="bi bi-shield-exclamation me-1"></i> Tindak Lanjuti
                        </button>
                        @else
                        <span class="text-muted small">Selesai</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center text-muted py-4">Tidak ada batch pada kategori filter ini.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Karantina / Pemusnahan (Write-Off) -->
<div class="modal fade" id="disposeModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="disposeForm" method="POST" class="modal-content border-0 rounded-4">
            @csrf
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold">Tindak Lanjut Batch Kedaluwarsa / Kritis</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="p-3 rounded-3 bg-light mb-3 small">
                    <div>Produk: <strong id="modalProductName">-</strong></div>
                    <div>Nomor Batch: <strong id="modalBatchNumber">-</strong></div>
                    <div>Sisa Stok: <strong id="modalBatchQty">-</strong></div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Pilih Tindakan *</label>
                    <select name="action_type" class="form-select" required>
                        <option value="quarantine">Karantina Batch (Pisahkan dari rak jual, stok tetap tercatat)</option>
                        <option value="write_off">Pemusnahan / Write-Off (Nol-kan stok & catat ke Kartu Stok)</option>
                    </select>
                </div>

                <div>
                    <label class="form-label small fw-semibold">Berita Acara / Keterangan</label>
                    <input type="text" name="notes" class="form-control" placeholder="Contoh: Retur ke PBF / Pemusnahan obat expired">
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-ps-pill btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger btn-sm">Proses Tindakan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const disposeModal = document.getElementById('disposeModal');
        if (disposeModal) {
            disposeModal.addEventListener('show.bs.modal', function(event) {
                const btn = event.relatedTarget;
                const batchId = btn.getAttribute('data-batch-id');
                document.getElementById('modalProductName').textContent = btn.getAttribute('data-product-name');
                document.getElementById('modalBatchNumber').textContent = '#' + btn.getAttribute('data-batch-number');
                document.getElementById('modalBatchQty').textContent = btn.getAttribute('data-qty');
                document.getElementById('disposeForm').action = `/expiry/${batchId}/dispose`;
            });
        }
    });
</script>
@endpush