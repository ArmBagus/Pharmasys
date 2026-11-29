@extends('layouts.app')

@section('title', 'Manajemen Pengguna & Hak Akses')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Manajemen Pengguna & Hak Akses</h4>
        <p class="text-muted small mb-0">Kelola akun staf apotek, pembagian role (RBAC), serta penempatan cabang.</p>
    </div>
    <button type="button" class="btn btn-ps-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addUserModal">
        <i class="bi bi-person-plus-fill me-1"></i> Tambah Pengguna
    </button>
</div>

@if ($errors->any())
<div class="alert alert-danger rounded-4 border-0 small mb-4">
    <strong>Terjadi kesalahan validasi:</strong>
    <ul class="mb-0 mt-1">
        @foreach ($errors->all() as $err)
        <li>{{ $err }}</li>
        @endforeach
    </ul>
</div>
@endif

<!-- Filter Bar -->
<div class="ps-card p-3 mb-4">
    <form action="{{ route('users.index') }}" method="GET" class="row g-2 align-items-center">
        <div class="col-12 col-md-4">
            <input type="text" name="q" class="form-control form-control-sm rounded-pill px-3" placeholder="Cari nama, email, atau no. HP..." value="{{ request('q') }}">
        </div>
        <div class="col-12 col-md-3">
            <select name="role_id" class="form-select form-select-sm rounded-pill px-3">
                <option value="">Semua Role</option>
                @foreach($roles as $role)
                <option value="{{ $role->id }}" {{ request('role_id') == $role->id ? 'selected' : '' }}>{{ $role->role_name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-3">
            <select name="branch_id" class="form-select form-select-sm rounded-pill px-3">
                <option value="">Semua Cabang</option>
                @foreach($branches as $branch)
                <option value="{{ $branch->id }}" {{ request('branch_id') == $branch->id ? 'selected' : '' }}>{{ $branch->branch_name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto ms-auto">
            <button type="submit" class="btn btn-ps-primary btn-sm">Filter</button>
            <a href="{{ route('users.index') }}" class="btn btn-ps-pill btn-sm">Reset</a>
        </div>
    </form>
</div>

<!-- Tabel Pengguna -->
<div class="ps-card p-4">
    <div class="table-responsive">
        <table class="table ps-table mb-0">
            <thead>
                <tr>
                    <th>Nama Pengguna</th>
                    <th>Email & Kontak</th>
                    <th>Role</th>
                    <th>Penempatan Cabang</th>
                    <th>Status Akun</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $u)
                <tr>
                    <td>
                        <div class="fw-bold">
                            {{ $u->name }}
                            @if(Auth::id() === $u->id)
                            <span class="badge rounded-pill ps-badge-lime ms-1" style="font-size: 0.68rem;">Anda</span>
                            @endif
                        </div>
                        <small class="text-muted">ID #{{ $u->id }}</small>
                    </td>
                    <td>
                        <div class="small fw-semibold">{{ $u->email }}</div>
                        <small class="text-muted">{{ $u->phone ?? '-' }}</small>
                    </td>
                    <td>
                        <span class="badge rounded-pill bg-light text-dark border">{{ $u->role_name ?? 'User' }}</span>
                    </td>
                    <td>
                        @if($u->branch_name)
                        <span class="small fw-semibold">{{ $u->branch_name }}</span>
                        @else
                        <span class="badge rounded-pill ps-badge-lime">Semua Cabang (Pusat)</span>
                        @endif
                    </td>
                    <td>
                        @if($u->is_active)
                        <span class="badge rounded-pill ps-badge-success">Aktif</span>
                        @else
                        <span class="badge rounded-pill ps-badge-danger">Nonaktif</span>
                        @endif
                    </td>
                    <td class="text-end">
                        <button type="button" class="btn btn-sm btn-light rounded-circle" data-bs-toggle="modal" data-bs-target="#editUserModal{{ $u->id }}" title="Edit Pengguna">
                            <i class="bi bi-pencil"></i>
                        </button>
                        @if(Auth::id() !== $u->id)
                        <form action="{{ route('users.toggle-status', $u->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Ubah status aktif akun {{ $u->name }}?')">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-sm btn-light rounded-circle {{ $u->is_active ? 'text-danger' : 'text-success' }}" title="{{ $u->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}">
                                <i class="bi {{ $u->is_active ? 'bi-person-x' : 'bi-person-check' }}"></i>
                            </button>
                        </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">Belum ada data pengguna ditemukan.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Edit Pengguna -->
@foreach($users as $u)
<div class="modal fade" id="editUserModal{{ $u->id }}" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="{{ route('users.update', $u->id) }}" method="POST" class="modal-content border-0 rounded-4">
            @csrf
            @method('PUT')
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold">Edit Pengguna: {{ $u->name }}</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Nama Lengkap *</label>
                    <input type="text" name="name" class="form-control" value="{{ $u->name }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Email Login *</label>
                    <input type="email" name="email" class="form-control" value="{{ $u->email }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">No. Telepon / WhatsApp</label>
                    <input type="text" name="phone" class="form-control" value="{{ $u->phone }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Password Baru <span class="text-muted fw-normal">(Kosongkan jika tidak diubah)</span></label>
                    <input type="password" name="password" class="form-control" minlength="8" placeholder="Minimal 8 karakter">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Role / Hak Akses *</label>
                    <select name="role_id" class="form-select" required>
                        @foreach($roles as $role)
                        <option value="{{ $role->id }}" {{ $u->role_id == $role->id ? 'selected' : '' }}>{{ $role->role_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Cabang Penempatan</label>
                    <select name="branch_id" class="form-select">
                        <option value="">Semua Cabang (Akses Pusat)</option>
                        @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" {{ $u->branch_id == $branch->id ? 'selected' : '' }}>{{ $branch->branch_name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-ps-pill btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-ps-primary btn-sm">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endforeach

<!-- Modal Tambah Pengguna Baru -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="{{ route('users.store') }}" method="POST" class="modal-content border-0 rounded-4">
            @csrf
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold">Tambah Akun Pengguna Baru</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Nama Lengkap *</label>
                    <input type="text" name="name" class="form-control" placeholder="Contoh: Apt. Rina Marlina, S.Farm" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Email Login *</label>
                    <input type="email" name="email" class="form-control" placeholder="rina@pharmasys.id" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">No. Telepon / WhatsApp</label>
                    <input type="text" name="phone" class="form-control" placeholder="0812...">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Password Awal *</label>
                    <input type="password" name="password" class="form-control" minlength="8" placeholder="Minimal 8 karakter" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Role / Hak Akses *</label>
                    <select name="role_id" class="form-select" required>
                        @foreach($roles as $role)
                        <option value="{{ $role->id }}">{{ $role->role_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Cabang Penempatan</label>
                    <select name="branch_id" class="form-select">
                        <option value="">Semua Cabang (Akses Pusat)</option>
                        @foreach($branches as $branch)
                        <option value="{{ $branch->id }}">{{ $branch->branch_name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-ps-pill btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-ps-primary btn-sm">Simpan Pengguna</button>
            </div>
        </form>
    </div>
</div>
@endsection