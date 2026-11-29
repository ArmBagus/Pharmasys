@extends('layouts.app')

@section('title', 'Input Faktur Pembelian - PharmaSys')

@section('content')
<style>
    :root {
        --ps-primary: #186A60;
        --ps-primary-hover: #12524A;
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
    }
    .ps-btn-primary:hover {
        background-color: var(--ps-primary-hover);
        color: #fff;
    }
</style>

<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-0">Input Faktur Pembelian (PBF)</h4>
            <p class="text-muted small mb-0">
                Cabang: <strong>{{ $activeBranch->branch_name }}</strong> |
                Toleransi Deteksi Selisih Harga: <strong>{{ $tolerancePct }}%</strong>
            </p>
        </div>
        <a href="{{ route('purchasing.index') }}" class="btn btn-outline-secondary btn-sm rounded-3">
            &larr; Kembali ke Daftar Pembelian
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger rounded-4">
            <ul class="mb-0 small">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('purchasing.store') }}" id="purchaseForm"
          data-products="{{ json_encode($products) }}"
          data-tolerance="{{ $tolerancePct }}">
        @csrf

        <div class="ps-card p-4 mb-4">
            <h6 class="fw-bold mb-3">Informasi Faktur & Supplier</h6>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Supplier / PBF <span class="text-danger">*</span></label>
                    <select name="supplier_id" class="form-select" required>
                        <option value="">-- Pilih Supplier --</option>
                        @foreach($suppliers as $sup)
                            <option value="{{ $sup->id }}" {{ old('supplier_id') == $sup->id ? 'selected' : '' }}>
                                {{ $sup->supplier_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">No. Faktur Supplier</label>
                    <input type="text" name="invoice_number" value="{{ old('invoice_number') }}"
                           class="form-control" placeholder="Contoh: INV-PBF-2026001">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Tanggal Faktur <span class="text-danger">*</span></label>
                    <input type="date" name="po_date" value="{{ old('po_date', now()->toDateString()) }}"
                           class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Jatuh Tempo</label>
                    <input type="date" name="due_date" value="{{ old('due_date', now()->addDays(30)->toDateString()) }}"
                           class="form-control">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Catatan Penerimaan</label>
                    <input type="text" name="notes" value="{{ old('notes') }}"
                           class="form-control" placeholder="Catatan tambahan atau konfirmasi selisih harga supplier...">
                </div>
            </div>
        </div>

        <div class="ps-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h6 class="fw-bold mb-0">Daftar Item Obat & Nomor Batch</h6>
                    <small class="text-muted">Produk bertanda ★ adalah Produk Inti (Prioritas Komparasi Harga)</small>
                </div>
                <button type="button" class="btn btn-sm ps-btn-primary px-3" id="addRowBtn">
                    + Tambah Baris Obat
                </button>
            </div>

            <div class="table-responsive">
                <table class="table align-middle" id="itemsTable">
                    <thead class="table-light small">
                        <tr>
                            <th style="width: 26%;">Produk Obat</th>
                            <th style="width: 13%;">No. Batch</th>
                            <th style="width: 13%;">Expired Date</th>
                            <th style="width: 9%;">Qty</th>
                            <th style="width: 15%;">Harga Beli (Rp)</th>
                            <th style="width: 8%;">Disc %</th>
                            <th style="width: 12%;" class="text-end">Subtotal</th>
                            <th style="width: 4%;"></th>
                        </tr>
                    </thead>
                    <tbody id="itemsBody"></tbody>
                </table>
            </div>

            <div class="row justify-content-end mt-3">
                <div class="col-md-4">
                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-muted">Subtotal</span>
                        <strong id="displaySubtotal">Rp 0</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2 small">
                        <span class="text-muted">Diskon Faktur (Rp)</span>
                        <input type="number" name="discount_amount" id="headerDiscount" value="0" min="0"
                               class="form-control form-control-sm text-end" style="width: 140px;">
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2 small">
                        <span class="text-muted">PPN / Pajak (Rp)</span>
                        <input type="number" name="tax_amount" id="headerTax" value="0" min="0"
                               class="form-control form-control-sm text-end" style="width: 140px;">
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between fs-5 fw-bold" style="color: var(--ps-primary);">
                        <span>Total Akhir</span>
                        <span id="displayGrandTotal">Rp 0</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('purchasing.index') }}" class="btn btn-light border px-4 rounded-3">Batal</a>
            <button type="submit" class="btn ps-btn-primary px-4 py-2 fw-semibold">
                Simpan Faktur & Masukkan Stok Batch
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const formEl = document.getElementById('purchaseForm');
    const products = JSON.parse(formEl.dataset.products || '[]');
    const tolerancePct = parseFloat(formEl.dataset.tolerance || '40');
    const itemsBody = document.getElementById('itemsBody');
    const addRowBtn = document.getElementById('addRowBtn');
    const headerDiscount = document.getElementById('headerDiscount');
    const headerTax = document.getElementById('headerTax');
    let rowIndex = 0;

    function formatRupiah(num) {
        return 'Rp ' + Math.round(num).toLocaleString('id-ID');
    }

    function buildProductOptions() {
        let html = '<option value="">-- Pilih Obat --</option>';
        products.forEach(p => {
            const coreMark = p.is_core_product ? '★ ' : '';
            html += `<option value="${p.id}" data-baseline="${p.baseline_price}" data-unit="${p.unit}">
                ${coreMark}${p.product_name} (${p.unit})
            </option>`;
        });
        return html;
    }

    function addItemRow() {
        const idx = rowIndex++;
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>
                <select name="items[${idx}][product_id]" class="form-select form-select-sm product-select" required>
                    ${buildProductOptions()}
                </select>
                <div class="price-alert-box mt-1 small"></div>
            </td>
            <td>
                <input type="text" name="items[${idx}][batch_number]" class="form-control form-control-sm" placeholder="BTH-001" required>
            </td>
            <td>
                <input type="date" name="items[${idx}][expiry_date]" class="form-control form-control-sm" required>
            </td>
            <td>
                <input type="number" name="items[${idx}][quantity]" class="form-control form-control-sm qty-input" value="1" min="1" required>
            </td>
            <td>
                <input type="number" name="items[${idx}][unit_price]" class="form-control form-control-sm price-input" value="0" min="0" step="0.01" required>
            </td>
            <td>
                <input type="number" name="items[${idx}][discount_pct]" class="form-control form-control-sm disc-input" value="0" min="0" max="100" step="0.01">
            </td>
            <td class="text-end fw-semibold row-subtotal">Rp 0</td>
            <td class="text-end">
                <button type="button" class="btn btn-sm btn-outline-danger remove-row-btn">&times;</button>
            </td>
        `;
        itemsBody.appendChild(tr);
        bindRowEvents(tr);
        recalculateAll();
    }

    function bindRowEvents(tr) {
        const productSelect = tr.querySelector('.product-select');
        const qtyInput = tr.querySelector('.qty-input');
        const priceInput = tr.querySelector('.price-input');
        const discInput = tr.querySelector('.disc-input');
        const removeBtn = tr.querySelector('.remove-row-btn');

        productSelect.addEventListener('change', function () {
            const selected = this.options[this.selectedIndex];
            const baseline = parseFloat(selected.dataset.baseline || 0);
            if (baseline > 0 && parseFloat(priceInput.value) === 0) {
                priceInput.value = baseline;
            }
            recalculateAll();
        });

        [qtyInput, priceInput, discInput].forEach(el => {
            el.addEventListener('input', recalculateAll);
        });

        removeBtn.addEventListener('click', function () {
            if (itemsBody.querySelectorAll('tr').length > 1) {
                tr.remove();
                recalculateAll();
            }
        });
    }

    function recalculateAll() {
        let subtotal = 0;

        itemsBody.querySelectorAll('tr').forEach(tr => {
            const productSelect = tr.querySelector('.product-select');
            const selectedOpt = productSelect.options[productSelect.selectedIndex];
            const baseline = parseFloat(selectedOpt?.dataset?.baseline || 0);

            const qty = parseFloat(tr.querySelector('.qty-input').value || 0);
            const price = parseFloat(tr.querySelector('.price-input').value || 0);
            const disc = parseFloat(tr.querySelector('.disc-input').value || 0);
            const alertBox = tr.querySelector('.price-alert-box');

            const netUnit = price * (1 - (disc / 100));
            const lineTotal = qty * netUnit;
            subtotal += lineTotal;

            tr.querySelector('.row-subtotal').textContent = formatRupiah(lineTotal);

            if (baseline > 0 && netUnit > 0) {
                const variance = ((netUnit - baseline) / baseline) * 100;
                if (Math.abs(variance) >= tolerancePct) {
                    const sign = variance > 0 ? '+' : '';
                    alertBox.innerHTML = `<span class="badge bg-danger-subtle text-danger">
                        ⚠️ Selisih ${sign}${variance.toFixed(1)}% (Acuan: ${formatRupiah(baseline)})
                    </span>`;
                } else {
                    alertBox.innerHTML = `<span class="text-muted">Acuan: ${formatRupiah(baseline)}</span>`;
                }
            } else {
                alertBox.innerHTML = '';
            }
        });

        const discHeader = parseFloat(headerDiscount.value || 0);
        const taxHeader = parseFloat(headerTax.value || 0);
        const grandTotal = Math.max(0, (subtotal - discHeader) + taxHeader);

        document.getElementById('displaySubtotal').textContent = formatRupiah(subtotal);
        document.getElementById('displayGrandTotal').textContent = formatRupiah(grandTotal);
    }

    addRowBtn.addEventListener('click', addItemRow);
    headerDiscount.addEventListener('input', recalculateAll);
    headerTax.addEventListener('input', recalculateAll);

    addItemRow();
});
</script>
@endsection