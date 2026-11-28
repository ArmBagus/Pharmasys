@extends('layouts.app')

@section('title', 'Produk & Kategori')

@section('content')
@php
$coreFeatureActive = \App\Services\FeatureService::enabled('core_product_classification');
$lowStockFeatureActive = \App\Services\FeatureService::enabled('low_stock_alert');
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Master Produk & Kategori</h4>
        <p class="text-muted small mb-0">Kelola katalog obat, satuan jual, minimum stok, serta penandaan produk inti.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-ps-pill btn-sm" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
            <i class="bi bi-folder-plus me-1"></i> + Kategori
        </button>
        <button type="button" class="btn btn-ps-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addProductModal">
            <i class="bi bi-plus-circle-fill me-1"></i> Tambah Produk
        </button>
    </div>
</div>

<!-- Filter Bar -->
<div class="ps-card p-3 mb-4">
    <form action="{{ route('products.index') }}" method="GET" class="row g-2 align-items-center">
        <div class="col-12 col-md-4">
            <input type="text" name="q" class="form-control form-control-sm rounded-pill px-3" placeholder="Cari nama obat, generik, kode..." value="{{ request('q') }}">
        </div>
        <div class="col-12 col-md-3">
            <select name="category_id" class="form-select form-select-sm rounded-pill px-3">
                <option value="">Semua Kategori</option>
                @foreach($categories as $cat)
                <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->category_name }}</option>
                @endforeach
            </select>
        </div>
        @if($coreFeatureActive)
        <div class="col-auto">
            <div class="form-check form-check-inline small">
                <input class="form-check-input" type="checkbox" name="core_only" value="1" id="coreOnly" {{ request('core_only') ? 'checked' : '' }}>
                <label class="form-check-label fw-semibold" for="coreOnly">★ Produk Inti Saja</label>
            </div>
        </div>
        @endif
        @if($lowStockFeatureActive)
        <div class="col-auto">
            <div class="form-check form-check-inline small">
                <input class="form-check-input" type="checkbox" name="low_stock_only" value="1" id="lowStockOnly" {{ request('low_stock_only') ? 'checked' : '' }}>
                <label class="form-check-label fw-semibold text-danger" for="lowStockOnly">Stok Menipis</label>
            </div>
        </div>
        @endif
        <div class="col-auto ms-auto">
            <button type="submit" class="btn btn-ps-primary btn-sm">Terapkan Filter</button>
            <a href="{{ route('products.index') }}" class="btn btn-ps-pill btn-sm">Reset</a>
        </div>
    </form>
</div>

<!-- Tabel Produk -->
<div class="ps-card p-4">
    <div class="table-responsive">
        <table class="table ps-table mb-0">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Produk & Generik</th>
                    <th>Kategori</th>
                    <th>Harga Jual</th>
                    <th>Stok Cabang</th>
                    <th>Min. Stok</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($products as $item)
                @php $isLow = $item->total_stock <= $item->minimum_stock; @endphp
                    <tr>
                        <td class="fw-semibold text-muted">{{ $item->product_code }}</td>
                        <td>
                            <div class="fw-bold">
                                {{ $item->product_name }}
                                @if($coreFeatureActive && $item->is_core_product)
                                <span class="badge rounded-pill ps-badge-lime ms-1" style="font-size: 0.68rem;">★ Inti</span>
                                @endif
                            </div>
                            <small class="text-muted">{{ $item->generic_name ?? '-' }} • {{ $item->brand ?? '-' }}</small>
                        </td>
                        <td><span class="badge rounded-pill bg-light text-dark border">{{ $item->category_name }}</span></td>
                        <td class="fw-semibold">Rp {{ number_format($item->selling_price, 0, ',', '.') }} / {{ $item->unit }}</td>
                        <td class="fw-bold {{ $isLow ? 'text-danger' : '' }}">{{ number_format($item->total_stock) }} {{ $item->unit }}</td>
                        <td class="text-muted">{{ $item->minimum_stock }} {{ $item->unit }}</td>
                        <td>
                            @if($item->total_stock == 0)
                            <span class="badge rounded-pill ps-badge-danger">Out of Stock</span>
                            @elseif($isLow && $lowStockFeatureActive)
                            <span class="badge rounded-pill ps-badge-warning">Low Stock</span>
                            @else
                            <span class="badge rounded-pill ps-badge-success">Tersedia</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-light rounded-circle" data-bs-toggle="modal" data-bs-target="#editProductModal{{ $item->id }}" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <form action="{{ route('products.destroy', $item->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Nonaktifkan produk ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-light rounded-circle text-danger" title="Nonaktifkan">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>

                    <!-- Modal Edit Produk -->
                    <div class="modal fade" id="editProductModal{{ $item->id }}" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                            <form action="{{ route('products.update', $item->id) }}" method="POST" class="modal-content border-0 rounded-4">
                                @csrf
                                @method('PUT')
                                <div class="modal-header border-0 pb-0">
                                    <h6 class="modal-title fw-bold">Edit Produk: {{ $item->product_name }}</h6>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Nama Produk *</label>
                                        <input type="text" name="product_name" class="form-control" value="{{ $item->product_name }}" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Kategori *</label>
                                        <select name="category_id" class="form-select" required>
                                            @foreach($categories as $cat)
                                            <option value="{{ $cat->id }}" {{ $item->category_id == $cat->id ? 'selected' : '' }}>{{ $cat->category_name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">Nama Generik</label>
                                        <input type="text" name="generic_name" class="form-control" value="{{ $item->generic_name }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">Pabrik / Brand</label>
                                        <input type="text" name="brand" class="form-control" value="{{ $item->brand }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">Barcode</label>
                                        <input type="text" name="barcode" class="form-control" value="{{ $item->barcode }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">Satuan Jual *</label>
                                        <input type="text" name="unit" class="form-control" value="{{ $item->unit }}" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">Harga Jual (Rp) *</label>
                                        <input type="number" name="selling_price" class="form-control" value="{{ $item->selling_price }}" min="0" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">Minimum Stok *</label>
                                        <input type="number" name="minimum_stock" class="form-control" value="{{ $item->minimum_stock }}" min="0" required>
                                    </div>
                                    @if($coreFeatureActive)
                                    <div class="col-12">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="is_core_product" value="1" id="editCore{{ $item->id }}" {{ $item->is_core_product ? 'checked' : '' }}>
                                            <label class="form-check-label small fw-semibold" for="editCore{{ $item->id }}">
                                                Tandai sebagai Produk Inti (Prioritas Komparasi Harga & Stok)
                                            </label>
                                        </div>
                                    </div>
                                    @endif
                                </div>
                                <div class="modal-footer border-0 pt-0">
                                    <button type="button" class="btn btn-ps-pill btn-sm" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-ps-primary btn-sm">Simpan Perubahan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Belum ada data produk ditemukan.</td>
                    </tr>
                    @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah Produk -->
<div class="modal fade" id="addProductModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="{{ route('products.store') }}" method="POST" class="modal-content border-0 rounded-4">
            @csrf
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold">Tambah Produk Obat Baru</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Kode Produk *</label>
                    <input type="text" name="product_code" class="form-control" placeholder="OBT-004" required>
                </div>
                <div class="col-md-8">
                    <label class="form-label small fw-semibold">Nama Produk *</label>
                    <input type="text" name="product_name" class="form-control" placeholder="Contoh: Paracetamol 500mg" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Kategori *</label>
                    <select name="category_id" class="form-select" required>
                        @foreach($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->category_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Barcode</label>
                    <input type="text" name="barcode" class="form-control" placeholder="899...">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Nama Generik</label>
                    <input type="text" name="generic_name" class="form-control" placeholder="Paracetamol">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Brand / Pabrik</label>
                    <input type="text" name="brand" class="form-control" placeholder="Kimia Farma / Sanbe">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Satuan Jual *</label>
                    <input type="text" name="unit" class="form-control" placeholder="Strip / Botol / Box" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Harga Jual (Rp) *</label>
                    <input type="number" name="selling_price" class="form-control" value="0" min="0" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Minimum Stok *</label>
                    <input type="number" name="minimum_stock" class="form-control" value="10" min="0" required>
                </div>
                @if($coreFeatureActive)
                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_core_product" value="1" id="addCoreCheck">
                        <label class="form-check-label small fw-semibold" for="addCoreCheck">
                            Tandai sebagai Produk Inti (Prioritas Komparasi Harga & Stok)
                        </label>
                    </div>
                </div>
                @endif
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-ps-pill btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-ps-primary btn-sm">Simpan Produk</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tambah Kategori -->
<div class="modal fade" id="addCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('categories.store') }}" method="POST" class="modal-content border-0 rounded-4">
            @csrf
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold">Tambah Kategori Obat</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Kategori *</label>
                    <input type="text" name="category_name" class="form-control" placeholder="Contoh: Obat Bebas Terbatas" required>
                </div>
                <div>
                    <label class="form-label small fw-semibold">Deskripsi</label>
                    <textarea name="description" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-ps-pill btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-ps-primary btn-sm">Simpan Kategori</button>
            </div>
        </form>
    </div>
</div>
@endsection