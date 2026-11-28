@extends('layouts.app')

@section('title', 'Stok Batch FEFO & Pergerakan')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Inventori Batch (FEFO) & Mutasi Stok</h4>
        <p class="text-muted small mb-0">Pelacakan stok berdasarkan nomor batch, tanggal kedaluwarsa, dan kartu stok real-time.</p>
    </div>
    <button type="button" class="btn btn-ps-primary btn-sm" data-bs-toggle="modal" data-bs-target="#adjustmentModal">
        <i class="bi bi-plus-slash-minus me-1"></i> Input Batch / Penyesuaian Stok
    </button>
</div>

<!-- Alert Produk di Bawah Minimum Stock -->
@if(\App\Services\FeatureService::enabled('low_stock_alert') && $lowStockItems->count() > 0)
<div class="ps-card p-3 mb-4" style="border-left: 4px solid #ea580c !important;">
    <div class="d-flex align-items-center gap-2 mb-2">
        <i class="bi bi-exclamation-triangle-fill text-warning fs-5"></i>
        <span class="fw-bold small">Peringatan Stok Minimum ({{ $lowStockItems->count() }} Produk)</span>
    </div>
    <div class="d-flex flex-wrap gap-2">
        @foreach($lowStockItems as $low)
        <span class="badge rounded-pill ps-badge-warning px-3 py-2">
            {{ $low->product_name }}: <strong>{{ $low->current_stock }}</strong> / min {{ $low->minimum_stock }} {{ $low->unit }}
        </span>
        @endforeach
    </div>
</div>
@endif

<!-- Tabel Batch Aktif (Urut FEFO) -->
<div class="ps-card p-4 mb-4">
    <h6 class="fw-bold mb-3">Daftar Stok Per Batch (Urutan FEFO — Kedaluwarsa Terdekat)</h6>
    <div class="table-responsive">
        <table class="table ps-table mb-0">
            <thead>
                <tr>
                    <th>No. Batch</th>
                    <th>Produk</th>
                    <th>Tanggal Kedaluwarsa</th>
                    <th>Harga Beli</th>
                    <th>Stok Awal</th>
                    <th>Sisa Stok</th>
                    <th>Status Batch</th>
                </tr>
            </thead>
            <tbody>
                @forelse($batches as $b)
                @php
                $daysLeft = now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($b->expiry_date), false);
                @endphp
                <tr>
                    <td class="fw-semibold text-muted">#{{ $b->batch_number }}</td>
                    <td class="fw-bold">{{ $b->product_name }}</td>
                    <td>{{ \Carbon\Carbon::parse($b->expiry_date)->format('d M Y') }}</td>
                    <td>Rp {{ number_format($b->purchase_price, 0, ',', '.') }}</td>
                    <td class="text-muted">{{ $b->quantity_received }} {{ $b->unit }}</td>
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

<!-- Kartu Stok / Riwayat Mutasi -->
<div class="ps-card p-4">
    <h6 class="fw-bold mb-3">Riwayat Pergerakan Stok (Stock Ledger)</h6>
    <div class="table-responsive">
        <table class="table ps-table mb-0">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Produk & Batch</th>
                    <th>Jenis Mutasi</th>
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
                        <small class="text-muted">Batch #{{ $mv->batch_number }}</small>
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

<!-- Modal Input Batch / Stock Adjustment -->
<div class="modal fade" id="adjustmentModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('inventory.adjustment') }}" method="POST" class="modal-content border-0 rounded-4">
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

                <!-- Field Khusus Batch Baru -->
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

                <!-- Field Khusus Batch Eksisting -->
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
                <button type="submit" class="btn btn-ps-primary btn-sm">Simpan Mutasi</button>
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

        if (typeSelect) {
            typeSelect.addEventListener('change', function() {
                if (this.value === 'new_batch') {
                    newBatchFields.classList.remove('d-none');
                    existingBatchField.classList.add('d-none');
                } else {
                    newBatchFields.classList.add('d-none');
                    existingBatchField.classList.remove('d-none');
                }
            });
        }
    });
</script>
@endpush