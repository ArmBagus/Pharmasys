@extends('layouts.app')

@section('title', 'Supplier Management')

@push('styles')
<style>
    .supplier-page {
        color: #263445;
    }

    .supplier-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 24px;
    }

    .supplier-header h4 {
        font-weight: 800;
        margin-bottom: 5px;
    }

    .supplier-card {
        background: #fff;
        border: 1px solid #e9edf2;
        border-radius: 14px;
        box-shadow: 0 3px 12px rgba(20, 40, 60, .04);
        margin-bottom: 22px;
    }

    .supplier-card-header {
        padding: 18px 20px;
        border-bottom: 1px solid #edf0f4;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
    }

    .supplier-card-header h5 {
        font-size: 15px;
        font-weight: 800;
        margin: 0;
    }

    .supplier-card-body {
        padding: 20px;
    }

    .supplier-table {
        vertical-align: middle;
        font-size: 13px;
    }

    .supplier-table thead th {
        background: #f7f9fc;
        color: #64748b;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: .4px;
        white-space: nowrap;
        padding: 13px 12px;
    }

    .supplier-table tbody td {
        padding: 13px 12px;
    }

    .supplier-code {
        font-weight: 700;
        color: #0d9488;
    }

    .supplier-stat {
        background: #fff;
        border: 1px solid #e9edf2;
        border-radius: 12px;
        padding: 17px;
        height: 100%;
    }

    .supplier-stat small {
        color: #64748b;
        font-size: 12px;
    }

    .supplier-stat h3 {
        font-weight: 800;
        margin: 8px 0 0;
    }

    .supplier-search {
        max-width: 300px;
    }

    .supplier-tabs .nav-link {
        color: #64748b;
        font-weight: 600;
        font-size: 13px;
        border-radius: 8px;
    }

    .supplier-tabs .nav-link.active {
        color: #0d9488;
        background: #e9f8f6;
    }

    .supplier-empty {
        text-align: center;
        padding: 35px 15px;
        color: #94a3b8;
    }

    .supplier-empty i {
        font-size: 32px;
        display: block;
        margin-bottom: 8px;
    }
</style>
@endpush

@section('content')
<div class="supplier-page">

    {{-- Header --}}
    <div class="supplier-header">
        <div>
            <h4><i class="bi bi-truck me-2 text-success"></i>Supplier Management</h4>
            <p class="text-muted mb-0 small">
                Kelola data supplier, produk pemasok, dan riwayat perubahan harga.
            </p>
        </div>

        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addSupplierModal">
            <i class="bi bi-plus-lg me-1"></i> Tambah Supplier
        </button>
    </div>

    {{-- Statistics --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="supplier-stat">
                <small><i class="bi bi-buildings me-1"></i> Total Supplier</small>
                <h3>{{ $suppliers->count() }}</h3>
            </div>
        </div>

        <div class="col-md-4">
            <div class="supplier-stat">
                <small><i class="bi bi-box-seam me-1"></i> Produk Terhubung</small>
                <h3>{{ $supplierProducts->count() }}</h3>
            </div>
        </div>

        <div class="col-md-4">
            <div class="supplier-stat">
                <small><i class="bi bi-clock-history me-1"></i> Riwayat Harga</small>
                <h3>{{ $priceHistories->count() }}</h3>
            </div>
        </div>
    </div>

    {{-- Supplier List --}}
    <div class="supplier-card">
        <div class="supplier-card-header">
            <h5><i class="bi bi-buildings me-2 text-success"></i>Daftar Supplier</h5>

            <form action="{{ route('suppliers.index') }}" method="GET" class="supplier-search">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text" name="q" class="form-control"
                           placeholder="Cari nama, kode, kontak..."
                           value="{{ request('q') }}">
                    <button class="btn btn-outline-success" type="submit">Cari</button>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover supplier-table mb-0">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kode Supplier</th>
                        <th>Nama Supplier</th>
                        <th>Kontak</th>
                        <th>Telepon</th>
                        <th>Termin Pembayaran</th>
                        <th>Status</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($suppliers as $index => $supplier)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td><span class="supplier-code">{{ $supplier->supplier_code }}</span></td>
                        <td class="fw-semibold">{{ $supplier->supplier_name }}</td>
                        <td>{{ $supplier->contact_person ?: '-' }}</td>
                        <td>{{ $supplier->phone ?: '-' }}</td>
                        <td>{{ $supplier->payment_term_days }} hari</td>
                        <td>
                            @if($supplier->is_active)
                                <span class="badge bg-success-subtle text-success">Aktif</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary">Nonaktif</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <button class="btn btn-sm btn-outline-primary"
                                    data-bs-toggle="modal"
                                    data-bs-target="#editSupplier{{ $supplier->id }}"
                                    title="Edit supplier">
                                <i class="bi bi-pencil"></i>
                            </button>

                            @if($supplier->is_active)
                            <form action="{{ route('suppliers.destroy', $supplier->id) }}"
                                  method="POST" class="d-inline"
                                  onsubmit="return confirm('Yakin ingin menonaktifkan supplier ini?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" title="Nonaktifkan supplier">
                                    <i class="bi bi-person-x"></i>
                                </button>
                            </form>
                            @endif
                        </td>
                    </tr>

                    {{-- Edit Supplier Modal --}}
                    <div class="modal fade" id="editSupplier{{ $supplier->id }}" tabindex="-1">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content">
                                <form action="{{ route('suppliers.update', $supplier->id) }}" method="POST">
                                    @csrf
                                    @method('PUT')

                                    <div class="modal-header">
                                        <h5 class="modal-title fw-bold">Edit Supplier</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>

                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <label class="form-label">Kode Supplier *</label>
                                            <input type="text" name="supplier_code" class="form-control"
                                                   value="{{ $supplier->supplier_code }}" required>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Nama Supplier *</label>
                                            <input type="text" name="supplier_name" class="form-control"
                                                   value="{{ $supplier->supplier_name }}" required>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Nama Kontak</label>
                                            <input type="text" name="contact_person" class="form-control"
                                                   value="{{ $supplier->contact_person }}">
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Nomor Telepon</label>
                                            <input type="text" name="phone" class="form-control"
                                                   value="{{ $supplier->phone }}">
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Alamat</label>
                                            <textarea name="address" class="form-control" rows="3">{{ $supplier->address }}</textarea>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Termin Pembayaran (hari) *</label>
                                            <input type="number" name="payment_term_days" class="form-control"
                                                   min="0" value="{{ $supplier->payment_term_days }}" required>
                                        </div>
                                    </div>

                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" class="btn btn-success">
                                            <i class="bi bi-save me-1"></i> Simpan Perubahan
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    @empty
                    <tr>
                        <td colspan="8">
                            <div class="supplier-empty">
                                <i class="bi bi-buildings"></i>
                                Belum ada data supplier.
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="supplier-card">
        <div class="supplier-card-body">
            <ul class="nav nav-pills supplier-tabs gap-2 mb-4" role="tablist">
                <li class="nav-item">
                    <button class="nav-link active" data-bs-toggle="pill" data-bs-target="#supplierProducts" type="button">
                        <i class="bi bi-box-seam me-1"></i> Produk Supplier
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" data-bs-toggle="pill" data-bs-target="#priceHistory" type="button">
                        <i class="bi bi-clock-history me-1"></i> Riwayat Harga
                    </button>
                </li>
            </ul>

            <div class="tab-content">

                {{-- Supplier Products --}}
                <div class="tab-pane fade show active" id="supplierProducts">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                        <div>
                            <h5 class="fw-bold mb-1">Produk dari Supplier</h5>
                            <small class="text-muted">Hubungkan produk dengan pemasok dan atur harga pembelian.</small>
                        </div>

                        <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#addSupplierProductModal">
                            <i class="bi bi-plus-lg me-1"></i> Hubungkan Produk
                        </button>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover supplier-table mb-0">
                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Supplier</th>
                                    <th>Produk</th>
                                    <th>SKU</th>
                                    <th>Satuan Supplier</th>
                                    <th>Konversi</th>
                                    <th>Harga Terbaru</th>
                                    <th>Harga per Unit</th>
                                    <th>Supplier Pilihan</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($supplierProducts as $index => $item)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td class="fw-semibold">{{ $item->supplier_name }}</td>
                                    <td>{{ $item->product_name }}</td>
                                    <td>{{ $item->product_code ?? '-' }}</td>
                                    <td>{{ $item->supplier_unit ?? ($item->unit ?? '-') }}</td>
                                    <td>{{ $item->unit_multiplier ?? 1 }} unit</td>
                                    <td>Rp {{ number_format($item->latest_price ?? 0, 0, ',', '.') }}</td>
                                    <td>Rp {{ number_format($item->normalized_unit_price ?? 0, 0, ',', '.') }}</td>
                                    <td>
                                        @if($item->is_preferred)
                                            <span class="badge bg-warning-subtle text-warning-emphasis">
                                                <i class="bi bi-star-fill me-1"></i> Pilihan
                                            </span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-nowrap">
                                        <button class="btn btn-sm btn-outline-primary"
                                                data-bs-toggle="modal"
                                                data-bs-target="#editSupplierProduct{{ $item->id }}">
                                            <i class="bi bi-pencil"></i>
                                        </button>

                                        <form action="{{ route('suppliers.products.destroy', $item->id) }}"
                                              method="POST" class="d-inline"
                                              onsubmit="return confirm('Lepaskan produk dari supplier ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>

                                {{-- Edit Supplier Product Modal --}}
                                <div class="modal fade" id="editSupplierProduct{{ $item->id }}" tabindex="-1">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <form action="{{ route('suppliers.products.update', $item->id) }}" method="POST">
                                                @csrf
                                                @method('PUT')

                                                <div class="modal-header">
                                                    <h5 class="modal-title fw-bold">Edit Produk Supplier</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>

                                                <div class="modal-body">
                                                    <p class="text-muted small">
                                                        {{ $item->supplier_name }} — {{ $item->product_name }}
                                                    </p>

                                                    <div class="mb-3">
                                                        <label class="form-label">Satuan Supplier *</label>
                                                        <input type="text" name="supplier_unit" class="form-control"
                                                               value="{{ $item->supplier_unit ?? ($item->unit ?? '-') }}" required>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label">Jumlah Unit dalam Satuan *</label>
                                                        <input type="number" name="unit_multiplier" class="form-control"
                                                               min="1" value="{{ $item->unit_multiplier ?? 1 }} unit" required>
                                                        <small class="text-muted">Contoh: 1 dus berisi 10 unit, isi 10.</small>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label">Harga Terbaru *</label>
                                                        <input type="number" name="latest_price" class="form-control"
                                                               min="0" step="0.01" value="{{ $item->latest_price ?? 0 }}" required>
                                                    </div>

                                                    <div class="form-check">
                                                        <input type="checkbox" name="is_preferred" value="1"
                                                               class="form-check-input" id="preferred{{ $item->id }}"
                                                               {{ $item->is_preferred ? 'checked' : '' }}>
                                                        <label class="form-check-label" for="preferred{{ $item->id }}">
                                                            Jadikan supplier pilihan
                                                        </label>
                                                    </div>
                                                </div>

                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" class="btn btn-success">Simpan Perubahan</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                @empty
                                <tr>
                                    <td colspan="10">
                                        <div class="supplier-empty">
                                            <i class="bi bi-box-seam"></i>
                                            Belum ada produk yang terhubung dengan supplier.
                                        </div>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Price History --}}
                <div class="tab-pane fade" id="priceHistory">
                    <div class="mb-3">
                        <h5 class="fw-bold mb-1">Riwayat Perubahan Harga</h5>
                        <small class="text-muted">Perubahan harga tercatat otomatis saat harga produk supplier diperbarui.</small>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover supplier-table mb-0">
                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Tanggal</th>
                                    <th>Supplier</th>
                                    <th>Produk</th>
                                    <th>SKU</th>
                                    <th>Harga Lama</th>
                                    <th>Harga Baru</th>
                                    <th>Perubahan</th>
                                    <th>Penanda</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($priceHistories as $index => $history)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ \Carbon\Carbon::parse($history->created_at)->format('d/m/Y H:i') }}</td>
                                    <td class="fw-semibold">{{ $history->supplier_name }}</td>
                                    <td>{{ $history->product_name }}</td>
                                    <td>{{ $history->product_code ?? '-' }}</td>
                                    <td>Rp {{ number_format($history->old_price, 0, ',', '.') }}</td>
                                    <td>Rp {{ number_format($history->new_price, 0, ',', '.') }}</td>
                                    <td>
                                        <span class="{{ $history->diff_pct > 0 ? 'text-danger' : ($history->diff_pct < 0 ? 'text-success' : 'text-muted') }} fw-semibold">
                                            {{ $history->diff_pct > 0 ? '+' : '' }}{{ number_format($history->diff_pct, 2, ',', '.') }}%
                                        </span>
                                    </td>
                                    <td>
                                        @if($history->is_flagged)
                                            <span class="badge bg-danger-subtle text-danger">
                                                <i class="bi bi-exclamation-triangle me-1"></i> Perlu Perhatian
                                            </span>
                                        @else
                                            <span class="badge bg-success-subtle text-success">Normal</span>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="9">
                                        <div class="supplier-empty">
                                            <i class="bi bi-clock-history"></i>
                                            Belum ada riwayat perubahan harga.
                                        </div>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

{{-- Add Supplier Modal --}}
<div class="modal fade" id="addSupplierModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('suppliers.store') }}" method="POST">
                @csrf

                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Tambah Supplier Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Kode Supplier *</label>
                        <input type="text" name="supplier_code" class="form-control"
                               placeholder="Contoh: SUP001" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Nama Supplier *</label>
                        <input type="text" name="supplier_name" class="form-control"
                               placeholder="Nama perusahaan pemasok" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Nama Kontak</label>
                        <input type="text" name="contact_person" class="form-control"
                               placeholder="Nama narahubung">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Nomor Telepon</label>
                        <input type="text" name="phone" class="form-control"
                               placeholder="Nomor telepon supplier">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Alamat</label>
                        <textarea name="address" class="form-control" rows="3"
                                  placeholder="Alamat supplier"></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Termin Pembayaran (hari) *</label>
                        <input type="number" name="payment_term_days" class="form-control"
                               min="0" value="0" required>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-save me-1"></i> Simpan Supplier
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Add Supplier Product Modal --}}
<div class="modal fade" id="addSupplierProductModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('suppliers.products.store') }}" method="POST">
                @csrf

                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Hubungkan Produk Supplier</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Supplier *</label>
                        <select name="supplier_id" class="form-select" required>
                            <option value="">Pilih Supplier</option>
                            @foreach($suppliers->where('is_active', 1) as $supplier)
                                <option value="{{ $supplier->id }}">{{ $supplier->supplier_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Produk *</label>
                        <select name="product_id" class="form-select" required>
                            <option value="">Pilih Produk</option>
                            @foreach($products as $product)
                                <option value="{{ $product->id }}">
                                    {{ $product->product_name }} ({{ $product->product_code ?? '-' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Satuan Supplier *</label>
                        <input type="text" name="supplier_unit" class="form-control"
                               placeholder="Contoh: Dus, Box, Strip" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Jumlah Unit dalam Satuan *</label>
                        <input type="number" name="unit_multiplier" class="form-control"
                               min="1" value="1" required>
                        <small class="text-muted">Contoh: 1 dus berisi 10 tablet, isi 10.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Harga Pembelian *</label>
                        <input type="number" name="latest_price" class="form-control"
                               min="0" step="0.01" placeholder="Masukkan harga" required>
                    </div>

                    <div class="form-check">
                        <input type="checkbox" name="is_preferred" value="1"
                               class="form-check-input" id="newPreferred">
                        <label class="form-check-label" for="newPreferred">
                            Jadikan supplier pilihan
                        </label>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-link-45deg me-1"></i> Hubungkan Produk
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
