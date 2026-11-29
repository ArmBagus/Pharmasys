@extends('layouts.app')

@section('title', 'Kasir POS FEFO - PharmaSys')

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
    }
    .ps-btn-primary:hover {
        background-color: var(--ps-primary-hover);
        color: #fff;
    }
    .product-tile {
        border: 1px solid var(--ps-border);
        border-radius: 12px;
        padding: 12px;
        cursor: pointer;
        transition: all 0.15s ease;
        background: #fff;
    }
    .product-tile:hover:not(.out-of-stock) {
        border-color: var(--ps-primary);
        background: var(--ps-primary-soft);
    }
    .product-tile.out-of-stock {
        opacity: 0.55;
        cursor: not-allowed;
        background: #F8FAFC;
    }
</style>

<div class="container-fluid py-3" id="posApp" data-products="{{ json_encode($products) }}">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-0">Kasir Point of Sale (POS)</h4>
            <p class="text-muted small mb-0">
                Cabang: <strong>{{ $activeBranch->branch_name }}</strong> &bull;
                Sistem otomatis memotong batch dengan <strong>Expired Date terdekat (FEFO)</strong>
            </p>
        </div>
        <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary btn-sm rounded-3">
            &larr; Riwayat Penjualan
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger rounded-4 small">
            <ul class="mb-0">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-3">
        <!-- Kiri: Katalog Produk & Stok FEFO -->
        <div class="col-lg-7">
            <div class="ps-card p-3 h-100">
                <div class="mb-3">
                    <input type="text" id="productSearchInput" class="form-control rounded-pill px-3"
                           placeholder="Ketik nama obat, nama generik, atau kode SKU untuk menambah ke keranjang...">
                </div>

                <div class="row g-2" id="productGrid" style="max-height: 68vh; overflow-y: auto;"></div>
            </div>
        </div>

        <!-- Kanan: Keranjang & Pembayaran -->
        <div class="col-lg-5">
            <form method="POST" action="{{ route('sales.store') }}" id="posForm" class="ps-card p-3">
                @csrf
                <h6 class="fw-bold mb-3">Keranjang Belanja</h6>

                <div class="row g-2 mb-3">
                    <div class="col-7">
                        <label class="form-label small text-muted mb-1">Nama Pelanggan / Pasien</label>
                        <input type="text" name="customer_name" class="form-control form-control-sm"
                               placeholder="Pelanggan Umum">
                    </div>
                    <div class="col-5">
                        <label class="form-label small text-muted mb-1">Metode Pembayaran</label>
                        <select name="payment_method" id="paymentMethod" class="form-select form-select-sm">
                            <option value="cash">Tunai (Cash)</option>
                            <option value="qris">QRIS</option>
                            <option value="debit">Kartu Debit</option>
                            <option value="transfer">Transfer Bank</option>
                        </select>
                    </div>
                </div>

                <div class="table-responsive border rounded-3 mb-3" style="max-height: 280px; overflow-y: auto;">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th>Obat & Batch FEFO</th>
                                <th style="width: 75px;">Qty</th>
                                <th class="text-end">Subtotal</th>
                                <th style="width: 30px;"></th>
                            </tr>
                        </thead>
                        <tbody id="cartBody">
                            <tr id="emptyCartRow">
                                <td colspan="4" class="text-center py-4 text-muted small">
                                    Klik produk di panel kiri untuk mulai transaksi.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="bg-light rounded-3 p-3 mb-3 small">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal</span>
                        <strong id="posSubtotal">Rp 0</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted">Diskon Transaksi (Rp)</span>
                        <input type="number" name="discount_amount" id="posDiscount" value="0" min="0"
                               class="form-control form-control-sm text-end" style="width: 130px;">
                    </div>
                    <hr class="my-2">
                    <div class="d-flex justify-content-between fs-5 fw-bold" style="color: var(--ps-primary);">
                        <span>Total Bayar</span>
                        <span id="posGrandTotal">Rp 0</span>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label small fw-semibold mb-0">Uang Diterima (Rp)</label>
                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" id="exactCashBtn">
                            Uang Pas
                        </button>
                    </div>
                    <input type="number" name="amount_paid" id="amountPaidInput" value="0" min="0" required
                           class="form-control form-control-lg fw-bold text-end">
                    <div class="d-flex justify-content-between mt-2 small">
                        <span class="text-muted">Kembalian</span>
                        <strong class="fs-6 text-success" id="posChange">Rp 0</strong>
                    </div>
                </div>

                <button type="submit" id="checkoutBtn" class="btn ps-btn-primary w-100 py-2 fw-semibold" disabled>
                    Proses Pembayaran & Cetak Struk
                </button>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const appEl = document.getElementById('posApp');
    const products = JSON.parse(appEl.dataset.products || '[]');
    const productGrid = document.getElementById('productGrid');
    const searchInput = document.getElementById('productSearchInput');
    const cartBody = document.getElementById('cartBody');
    const discountInput = document.getElementById('posDiscount');
    const paidInput = document.getElementById('amountPaidInput');
    const paymentMethod = document.getElementById('paymentMethod');
    const checkoutBtn = document.getElementById('checkoutBtn');

    let cart = [];
    let currentGrandTotal = 0;

    function formatRp(val) {
        return 'Rp ' + Math.round(val).toLocaleString('id-ID');
    }

    function renderProducts(filter = '') {
        const keyword = filter.toLowerCase().trim();
        const filtered = products.filter(p =>
            p.product_name.toLowerCase().includes(keyword) ||
            (p.generic_name && p.generic_name.toLowerCase().includes(keyword)) ||
            p.product_code.toLowerCase().includes(keyword)
        );

        productGrid.innerHTML = filtered.map(p => {
            const outOfStock = p.available_stock <= 0;
            const batchInfo = p.nearest_batch
                ? `FEFO: <strong>${p.nearest_batch.batch_number}</strong> (Exp: ${p.nearest_batch.expiry_date})`
                : '<span class="text-danger">Stok Batch Kosong</span>';

            return `
                <div class="col-md-6">
                    <div class="product-tile ${outOfStock ? 'out-of-stock' : ''}" data-id="${p.id}">
                        <div class="d-flex justify-content-between align-items-start mb-1">
                            <span class="fw-semibold small">${p.product_name}</span>
                            <span class="badge ${outOfStock ? 'bg-secondary' : 'bg-success-subtle text-success'}">
                                Stok: ${p.available_stock} ${p.unit}
                            </span>
                        </div>
                        <div class="fw-bold mb-1" style="color: var(--ps-primary);">${formatRp(p.selling_price)}</div>
                        <div class="text-muted" style="font-size: 0.75rem;">${batchInfo}</div>
                    </div>
                </div>
            `;
        }).join('');

        productGrid.querySelectorAll('.product-tile:not(.out-of-stock)').forEach(tile => {
            tile.addEventListener('click', () => addToCart(parseInt(tile.dataset.id, 10)));
        });
    }

    function addToCart(productId) {
        const product = products.find(p => p.id === productId);
        if (!product || product.available_stock <= 0) return;

        const existing = cart.find(item => item.product_id === productId);
        if (existing) {
            if (existing.quantity < product.available_stock) {
                existing.quantity += 1;
            }
        } else {
            cart.push({
                product_id: product.id,
                product_name: product.product_name,
                unit: product.unit,
                selling_price: product.selling_price,
                available_stock: product.available_stock,
                nearest_batch: product.nearest_batch,
                quantity: 1
            });
        }
        renderCart();
    }

    function renderCart() {
        if (cart.length === 0) {
            cartBody.innerHTML = `
                <tr>
                    <td colspan="4" class="text-center py-4 text-muted small">
                        Klik produk di panel kiri untuk mulai transaksi.
                    </td>
                </tr>`;
            checkoutBtn.disabled = true;
            recalculateTotals();
            return;
        }

        cartBody.innerHTML = cart.map((item, idx) => {
            const lineTotal = item.quantity * item.selling_price;
            const batchLabel = item.nearest_batch
                ? `Prioritas Batch: ${item.nearest_batch.batch_number} (Exp ${item.nearest_batch.expiry_date})`
                : '';

            return `
                <tr>
                    <td>
                        <input type="hidden" name="items[${idx}][product_id]" value="${item.product_id}">
                        <div class="fw-semibold small">${item.product_name}</div>
                        <div class="text-muted" style="font-size: 0.72rem;">${formatRp(item.selling_price)} &bull; ${batchLabel}</div>
                    </td>
                    <td>
                        <input type="number" name="items[${idx}][quantity]" value="${item.quantity}"
                               min="1" max="${item.available_stock}" data-idx="${idx}"
                               class="form-control form-control-sm cart-qty-input">
                    </td>
                    <td class="text-end fw-semibold small">${formatRp(lineTotal)}</td>
                    <td class="text-end">
                        <button type="button" class="btn btn-sm text-danger p-0 remove-cart-btn" data-idx="${idx}">&times;</button>
                    </td>
                </tr>
            `;
        }).join('');

        cartBody.querySelectorAll('.cart-qty-input').forEach(input => {
            input.addEventListener('change', function () {
                const idx = parseInt(this.dataset.idx, 10);
                let val = parseInt(this.value || '1', 10);
                val = Math.max(1, Math.min(val, cart[idx].available_stock));
                cart[idx].quantity = val;
                renderCart();
            });
        });

        cartBody.querySelectorAll('.remove-cart-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                const idx = parseInt(this.dataset.idx, 10);
                cart.splice(idx, 1);
                renderCart();
            });
        });

        checkoutBtn.disabled = false;
        recalculateTotals();
    }

    function recalculateTotals() {
        const subtotal = cart.reduce((sum, item) => sum + (item.quantity * item.selling_price), 0);
        const discount = parseFloat(discountInput.value || '0');
        currentGrandTotal = Math.max(0, subtotal - discount);

        document.getElementById('posSubtotal').textContent = formatRp(subtotal);
        document.getElementById('posGrandTotal').textContent = formatRp(currentGrandTotal);

        if (paymentMethod.value !== 'cash') {
            paidInput.value = currentGrandTotal;
        }

        const paid = parseFloat(paidInput.value || '0');
        const change = Math.max(0, paid - currentGrandTotal);
        document.getElementById('posChange').textContent = formatRp(change);
    }

    searchInput.addEventListener('input', () => renderProducts(searchInput.value));
    discountInput.addEventListener('input', recalculateTotals);
    paidInput.addEventListener('input', recalculateTotals);
    paymentMethod.addEventListener('change', recalculateTotals);
    document.getElementById('exactCashBtn').addEventListener('click', function () {
        paidInput.value = currentGrandTotal;
        recalculateTotals();
    });

    renderProducts();
});
</script>
@endsection