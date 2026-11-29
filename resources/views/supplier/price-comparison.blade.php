@extends('layouts.app')

@section('title', 'Perbandingan Harga Supplier')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Perbandingan Harga Supplier</h4>
        <p class="text-muted small mb-0">Bandingkan harga netto, diskon, lead time pengiriman, dan termin pembayaran antar-supplier.</p>
    </div>
    <button type="button" class="btn btn-ps-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addOfferModal">
        <i class="bi bi-plus-circle me-1"></i> Input / Update Harga Supplier
    </button>
</div>

<!-- Kartu Ringkasan -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="ps-card p-3">
            <div class="text-muted small mb-1">Produk Dibandingkan</div>
            <div class="fs-4 fw-bold">{{ $totalComparedProducts }} <span class="fs-6 fw-normal text-muted">Item</span></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="ps-card p-3">
            <div class="text-muted small mb-1">Total Penawaran Aktif</div>
            <div class="fs-4 fw-bold">{{ $totalOffers }} <span class="fs-6 fw-normal text-muted">Penawaran</span></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="ps-card p-3">
            <div class="text-muted small mb-1">Selisih Harga (Max vs Min)</div>
            <div class="fs-4 fw-bold text-success">Rp {{ number_format($potentialSavings, 0, ',', '.') }}</div>
        </div>
    </div>
</div>

<!-- Filter Produk -->
<div class="ps-card p-3 mb-4">
    <form method="GET" action="{{ route('supplier-comparison.index') }}" class="row g-2 align-items-end">
        <div class="col-md-8">
            <label class="form-label small fw-semibold mb-1">Filter Berdasarkan Produk</label>
            <select name="product_id" class="form-select form-select-sm">
                <option value="">-- Tampilkan Semua Produk --</option>
                @foreach($products as $p)
                <option value="{{ $p->id }}" {{ $selectedProductId == $p->id ? 'selected' : '' }}>
                    {{ $p->product_code }} — {{ $p->product_name }} ({{ $p->unit }})
                </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-ps-primary btn-sm w-100">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
            @if($selectedProductId)
            <a href="{{ route('supplier-comparison.index') }}" class="btn btn-ps-pill btn-sm">Reset</a>
            @endif
        </div>
    </form>
</div>

<!-- Matriks Perbandingan Per Produk -->
@forelse($groupedByProduct as $productId => $offers)
@php
    $first = $offers->first();
    $lowestNetPrice = $offers->min('net_price');
@endphp
<div class="ps-card p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom">
        <div>
            <span class="badge bg-light text-dark border me-1">{{ $first->product_code }}</span>
            <span class="fw-bold fs-6">{{ $first->product_name }}</span>
            <span class="text-muted small ms-1">({{ $first->unit }})</span>
        </div>
        <div class="small text-muted">
            Harga Beli Master: <strong>Rp {{ number_format($first->standard_price, 0, ',', '.') }}</strong>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table ps-table mb-0 align-middle">
            <thead>
                <tr>
                    <th>Supplier</th>
                    <th>Harga Penawaran</th>
                    <th>Diskon</th>
                    <th>Harga Netto</th>
                    <th>Lead Time & Termin</th>
                    <th>Berlaku s/d</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($offers as $offer)
                @php
                    $isCheapest = ($offer->net_price == $lowestNetPrice);
                    $isExpiredOffer = $offer->valid_until && \Carbon\Carbon::parse($offer->valid_until)->isPast();
                @endphp
                <tr class="{{ $isCheapest ? 'table-success bg-opacity-10' : '' }}">
                    <td>
                        <div class="fw-bold">{{ $offer->supplier_name }}</div>
                        <small class="text-muted">{{ $offer->supplier_code ?? '-' }}</small>
                    </td>
                    <td>Rp {{ number_format($offer->offered_price, 0, ',', '.') }}</td>
                    <td>
                        @if($offer->discount_pct > 0)
                            <span class="badge rounded-pill ps-badge-lime">{{ number_format($offer->discount_pct, 1) }}%</span>
                        @else
                            <span class="text-muted small">0%</span>
                        @endif
                    </td>
                    <td class="fw-bold {{ $isCheapest ? 'text-success' : '' }}">
                        Rp {{ number_format($offer->net_price, 0, ',', '.') }}
                        @if($isCheapest)
                            <span class="badge rounded-pill ps-badge-success ms-1" style="font-size: 0.68rem;">Termurah</span>
                        @endif
                    </td>
                    <td class="small">
                        <div><i class="bi bi-clock me-1 text-muted"></i>{{ $offer->lead_time_days }} hari kirim</div>
                        <div class="text-muted">TOP: {{ $offer->payment_term_days }} hari</div>
                    </td>
                    <td class="small">
                        @if($offer->valid_until)
                            <span class="{{ $isExpiredOffer ? 'text-danger fw-bold' : 'text-muted' }}">
                                {{ \Carbon\Carbon::parse($offer->valid_until)->format('d M Y') }}
                            </span>
                        @else
                            <span class="text-muted">Tidak dibatasi</span>
                        @endif
                    </td>
                    <td>
                        @if($offer->is_preferred)
                            <span class="badge rounded-pill ps-badge-success"><i class="bi bi-star-fill me-1"></i>Preferred</span>
                        @else
                            <span class="badge rounded-pill bg-light text-muted border">Alternatif</span>
                        @endif
                    </td>
                    <td class="text-end">
                        <div class="d-inline-flex gap-1">
                            @if(!$offer->is_preferred)
                            <form action="{{ route('supplier-comparison.preferred', $offer->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-outline-success btn-sm" title="Jadikan Supplier Utama">
                                    <i class="bi bi-star"></i>
                                </button>
                            </form>
                            @endif
                            <form action="{{ route('supplier-comparison.destroy', $offer->id) }}" method="POST" onsubmit="return confirm('Hapus penawaran harga ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@empty
<div class="ps-card p-5 text-center text-muted">
    <i class="bi bi-tags fs-1 d-block mb-2"></i>
    <p class="mb-0">Belum ada data penawaran harga supplier. Klik tombol <strong>Input / Update Harga Supplier</strong> untuk memulai perbandingan.</p>
</div>
@endforelse

<!-- Modal Input / Update Harga Supplier -->
<div class="modal fade" id="addOfferModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('supplier-comparison.store') }}" method="POST" class="modal-content border-0 rounded-4">
            @csrf
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold">Input / Perbarui Penawaran Harga Supplier</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Pilih Supplier *</label>
                    <select name="supplier_id" class="form-select" required>
                        <option value="">-- Pilih Supplier --</option>
                        @foreach($suppliers as $sup)
                        <option value="{{ $sup->id }}">{{ $sup->supplier_name }} (Lead time: {{ $sup->lead_time_days }} hari)</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Pilih Produk *</label>
                    <select name="product_id" class="form-select" required>
                        <option value="">-- Pilih Produk --</option>
                        @foreach($products as $p)
                        <option value="{{ $p->id }}">{{ $p->product_code }} — {{ $p->product_name }} ({{ $p->unit }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-7">
                        <label class="form-label small fw-semibold">Harga Penawaran (Rp) *</label>
                        <input type="number" name="offered_price" id="offeredPrice" class="form-control" min="0" step="100" required>
                    </div>
                    <div class="col-5">
                        <label class="form-label small fw-semibold">Diskon (%)</label>
                        <input type="number" name="discount_pct" id="discountPct" class="form-control" value="0" min="0" max="100" step="0.1">
                    </div>
                </div>

                <div class="mb-3 p-2 rounded-3 bg-light d-flex justify-content-between align-items-center">
                    <span class="small text-muted">Estimasi Harga Netto:</span>
                    <strong class="text-success" id="netPricePreview">Rp 0</strong>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Berlaku Sampai Tanggal (Opsional)</label>
                    <input type="date" name="valid_until" class="form-control">
                </div>

                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_preferred" value="1" id="isPreferredCheck">
                    <label class="form-check-label small fw-semibold" for="isPreferredCheck">
                        Jadikan Supplier Utama (Preferred) untuk produk ini
                    </label>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-ps-pill btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-ps-primary btn-sm">Simpan Penawaran</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const priceInput = document.getElementById('offeredPrice');
        const discInput = document.getElementById('discountPct');
        const preview = document.getElementById('netPricePreview');

        function updateNetPreview() {
            const price = parseFloat(priceInput.value) || 0;
            const disc = parseFloat(discInput.value) || 0;
            const net = price * (1 - (disc / 100));
            preview.textContent = 'Rp ' + Math.round(net).toLocaleString('id-ID');
        }

        if (priceInput && discInput) {
            priceInput.addEventListener('input', updateNetPreview);
            discInput.addEventListener('input', updateNetPreview);
        }
    });
</script>
@endpush