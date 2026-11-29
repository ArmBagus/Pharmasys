@extends('layouts.app')

@section('title', 'OWD Quick Access')

@section('content')
<div>
    <!-- Header OWD -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge rounded-pill ps-badge-lime px-3 py-1">
                    <i class="bi bi-lightning-charge-fill text-warning me-1"></i> OWD MODE
                </span>
                <h4 class="fw-bold mb-0">One-Window Quick Access</h4>
            </div>
            <p class="text-muted small mb-0 mt-1">Cek harga obat, ketersediaan stok FEFO, dan simulasi total belanja dalam satu jendela.</p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('sales.index') }}" class="btn btn-ps-lime btn-sm px-3">
                <i class="bi bi-cart-check-fill me-1"></i> Kasir POS
            </a>
            <a href="{{ route('purchasing.index') }}" class="btn btn-ps-pill btn-sm px-3">
                <i class="bi bi-bag-plus me-1"></i> Pembelian
            </a>
            <a href="{{ route('dashboard') }}" class="btn btn-ps-pill btn-sm px-3">
                <i class="bi bi-grid-1x2 me-1"></i> Overview
            </a>
        </div>
    </div>

    <!-- Workspace 2 Kolom Clean -->
    <div class="row g-3 align-items-start">
        <!-- Kiri: Katalog Cek Harga & Stok -->
        <div class="col-12 col-xl-8">
            <div class="ps-card p-3 p-md-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div class="ps-search-box flex-grow-1" style="max-width: 340px;">
                        <i class="bi bi-search"></i>
                        <input type="text" id="owdInstantSearch" class="form-control form-control-sm" placeholder="Ketik nama obat / kode (Tekan F2)..." autofocus>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-ps-pill btn-sm owd-filter-btn active" data-filter="all">Semua ({{ $quickProducts->count() }})</button>
                        <button type="button" class="btn btn-ps-pill btn-sm owd-filter-btn" data-filter="core">Produk Inti</button>
                        <button type="button" class="btn btn-ps-pill btn-sm owd-filter-btn" data-filter="ready">Ready Stock</button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table ps-table align-middle mb-0" id="owdProductTable">
                        <thead>
                            <tr>
                                <th>Obat</th>
                                <th>Harga Jual</th>
                                <th>Stok Cabang</th>
                                <th>FEFO</th>
                                <th class="text-end">Simulasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($quickProducts as $item)
                            <tr data-core="{{ $item->is_core_product ? '1' : '0' }}" data-ready="{{ $item->total_stock > 0 ? '1' : '0' }}">
                                <td>
                                    <div class="fw-bold">
                                        {{ $item->product_name }}
                                        @if($item->is_core_product)
                                        <span class="badge rounded-pill ps-badge-info ms-1" style="font-size: 0.62rem;">CORE</span>
                                        @endif
                                    </div>
                                    <small class="text-muted">{{ $item->product_code }} · {{ $item->category_name ?? 'Umum' }}</small>
                                </td>
                                <td class="fw-bold text-primary">Rp {{ number_format($item->selling_price ?? 0, 0, ',', '.') }}</td>
                                <td>
                                    @if($item->total_stock <= 0)
                                        <span class="badge rounded-pill ps-badge-danger">0 {{ $item->unit }}</span>
                                        @elseif($item->total_stock <= $item->minimum_stock)
                                            <span class="badge rounded-pill ps-badge-warning">{{ number_format($item->total_stock) }} {{ $item->unit }}</span>
                                            @else
                                            <span class="badge rounded-pill ps-badge-success">{{ number_format($item->total_stock) }} {{ $item->unit }}</span>
                                            @endif
                                </td>
                                <td class="small text-muted">
                                    {{ $item->nearest_expiry ? \Carbon\Carbon::parse($item->nearest_expiry)->format('d M Y') : '-' }}
                                </td>
                                <td class="text-end">
                                    <button type="button"
                                        class="btn btn-sm btn-ps-pill py-1 px-2 btn-add-calc"
                                        data-id="{{ $item->id }}"
                                        data-name="{{ $item->product_name }}"
                                        data-price="{{ $item->selling_price ?? 0 }}">
                                        <i class="bi bi-plus"></i> Hitung
                                    </button>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Belum ada produk aktif di katalog.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Kanan: Simulasi Hitung Harga Cepat + Antrean Restock -->
        <div class="col-12 col-xl-4 d-flex flex-column gap-3">
            <div class="ps-card p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-calculator text-primary me-1"></i> Cek Estimasi Harga</h6>
                    <button type="button" id="clearCalcBtn" class="btn btn-link btn-sm text-muted p-0 text-decoration-none" style="font-size: 0.75rem;">Reset</button>
                </div>

                <div id="calcItemList" class="d-flex flex-column gap-2 mb-3 overflow-auto" style="max-height: 190px;">
                    <div class="text-center text-muted small py-3">
                        Klik <strong>+ Hitung</strong> pada obat untuk cek estimasi total.
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                    <span class="small text-muted">Estimasi Total</span>
                    <span class="fw-bold fs-5 text-primary" id="calcGrandTotal">Rp 0</span>
                </div>
            </div>

            <div class="ps-card p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-exclamation-circle text-warning me-1"></i> Perlu Restock</h6>
                    <span class="badge rounded-pill ps-badge-warning">{{ $restockAlerts->count() }}</span>
                </div>
                <div class="d-flex flex-column gap-2 overflow-auto" style="max-height: 200px;">
                    @forelse($restockAlerts->take(5) as $alert)
                    <div class="d-flex justify-content-between align-items-center py-1 border-bottom">
                        <div class="overflow-hidden pe-2">
                            <div class="fw-semibold small text-truncate">{{ $alert->product_name }}</div>
                            <small class="text-muted" style="font-size: 0.72rem;">Sisa {{ $alert->total_stock }} / Min {{ $alert->minimum_stock }}</small>
                        </div>
                        <a href="{{ route('purchasing.index') }}" class="btn btn-sm btn-ps-pill py-0 px-2" style="font-size: 0.72rem;">Order</a>
                    </div>
                    @empty
                    <div class="text-center text-muted small py-3">Semua stok di atas batas minimum.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('owdInstantSearch');
        const filterBtns = document.querySelectorAll('.owd-filter-btn');
        const rows = document.querySelectorAll('#owdProductTable tbody tr[data-core]');
        let currentFilter = 'all';

        document.addEventListener('keydown', function(e) {
            if (e.key === 'F2') {
                e.preventDefault();
                searchInput?.focus();
                searchInput?.select();
            }
        });

        function filterOwdTable() {
            const q = (searchInput?.value || '').toLowerCase();
            rows.forEach(row => {
                const matchText = row.textContent.toLowerCase().includes(q);
                let matchCat = true;
                if (currentFilter === 'core') matchCat = row.dataset.core === '1';
                if (currentFilter === 'ready') matchCat = row.dataset.ready === '1';
                row.style.display = (matchText && matchCat) ? '' : 'none';
            });
        }

        searchInput?.addEventListener('input', filterOwdTable);
        filterBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                filterBtns.forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                currentFilter = this.dataset.filter;
                filterOwdTable();
            });
        });

        const calcMap = new Map();
        const calcListEl = document.getElementById('calcItemList');
        const calcTotalEl = document.getElementById('calcGrandTotal');

        window.updateOwdQty = function(id, delta) {
            if (!calcMap.has(id)) return;
            const item = calcMap.get(id);
            item.qty += delta;
            if (item.qty <= 0) calcMap.delete(id);
            renderCalc();
        };

        function renderCalc() {
            if (calcMap.size === 0) {
                calcListEl.innerHTML = '<div class="text-center text-muted small py-3">Klik <strong>+ Hitung</strong> pada obat untuk cek estimasi total.</div>';
                calcTotalEl.textContent = 'Rp 0';
                return;
            }
            let html = '';
            let grandTotal = 0;
            calcMap.forEach((item, id) => {
                const sub = item.price * item.qty;
                grandTotal += sub;
                html += `
                    <div class="d-flex justify-content-between align-items-center small py-1 border-bottom">
                        <div class="text-truncate pe-2">
                            <div class="fw-medium text-truncate">${item.name}</div>
                            <div class="d-inline-flex align-items-center gap-1 mt-1">
                                <button type="button" onclick="updateOwdQty('${id}', -1)" class="btn btn-light border py-0 px-1 lh-1" style="font-size:0.7rem;">-</button>
                                <span class="px-1 fw-semibold">${item.qty}</span>
                                <button type="button" onclick="updateOwdQty('${id}', 1)" class="btn btn-light border py-0 px-1 lh-1" style="font-size:0.7rem;">+</button>
                            </div>
                        </div>
                        <span class="fw-bold flex-shrink-0">Rp ${sub.toLocaleString('id-ID')}</span>
                    </div>
                `;
            });
            calcListEl.innerHTML = html;
            calcTotalEl.textContent = 'Rp ' + grandTotal.toLocaleString('id-ID');
        }

        document.querySelectorAll('.btn-add-calc').forEach(btn => {
            btn.addEventListener('click', function() {
                const id = this.dataset.id;
                const name = this.dataset.name;
                const price = parseFloat(this.dataset.price) || 0;
                if (calcMap.has(id)) {
                    calcMap.get(id).qty += 1;
                } else {
                    calcMap.set(id, {
                        name,
                        price,
                        qty: 1
                    });
                }
                renderCalc();
            });
        });

        document.getElementById('clearCalcBtn')?.addEventListener('click', () => {
            calcMap.clear();
            renderCalc();
        });
    });
</script>
@endpush