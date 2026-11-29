@extends('layouts.app')

@section('title', 'Target & Insentif')

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h4 class="mb-0 fw-bold">Target Penjualan & Insentif</h4>
            <small class="text-muted">Periode {{ $periodMonth }}</small>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTargetModal">
            + Tambah Target
        </button>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Filter --}}
    <form method="GET" action="{{ route('incentives.index') }}" class="card border-0 shadow-sm mb-3">
        <div class="card-body row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small text-muted mb-1">Periode Bulan</label>
                <input type="month" name="period_month" value="{{ $periodMonth }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-4">
                <label class="form-label small text-muted mb-1">Cabang</label>
                <select name="branch_id" class="form-select form-select-sm">
                    <option value="">Semua Cabang</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" @selected($branchId == $branch->id)>
                            {{ $branch->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-sm btn-outline-primary">Filter</button>
                <a href="{{ route('incentives.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </div>
    </form>

    {{-- KPI Summary --}}
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Total Target</div>
                    <h5 class="fw-bold mb-0">Rp {{ number_format($summary['total_target'], 0, ',', '.') }}</h5>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Total Terealisasi</div>
                    <h5 class="fw-bold text-primary mb-0">Rp {{ number_format($summary['total_achieved'], 0, ',', '.') }}</h5>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Insentif Pending</div>
                    <h5 class="fw-bold text-warning mb-0">Rp {{ number_format($summary['pending_bonus'], 0, ',', '.') }}</h5>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Insentif Disetujui / Dibayar</div>
                    <h5 class="fw-bold text-success mb-0">Rp {{ number_format($summary['approved_paid'], 0, ',', '.') }}</h5>
                </div>
            </div>
        </div>
    </div>

    {{-- Tabel Modul J: Target Penjualan --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">Daftar Target Penjualan</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Cabang</th>
                        <th>Tipe / Penerima</th>
                        <th class="text-end">Target</th>
                        <th class="text-end">Terealisasi</th>
                        <th style="width: 180px;">Progres</th>
                        <th class="text-center">Bonus</th>
                        <th class="text-center">Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($targets as $target)
                        @php $pct = min($target->achievement_percentage, 100); @endphp
                        <tr>
                            <td>{{ $branches[$target->branch_id]->name ?? 'Cabang #' . $target->branch_id }}</td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $target->target_type_label }}</span>
                                <div class="small mt-1">{{ $target->user->name ?? 'Seluruh Karyawan Cabang' }}</div>
                            </td>
                            <td class="text-end">Rp {{ number_format($target->target_amount, 0, ',', '.') }}</td>
                            <td class="text-end fw-semibold">Rp {{ number_format($target->achieved_amount, 0, ',', '.') }}</td>
                            <td>
                                <div class="d-flex justify-content-between small mb-1">
                                    <span>{{ $target->achievement_percentage }}%</span>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar {{ $pct >= 100 ? 'bg-success' : 'bg-primary' }}"
                                         style="width: {{ $pct }}%"></div>
                                </div>
                            </td>
                            <td class="text-center">{{ $target->bonus_pct }}%</td>
                            <td class="text-center">
                                <span class="badge {{ $target->status === 'completed' ? 'bg-success' : 'bg-secondary' }}">
                                    {{ strtoupper($target->status) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <form action="{{ route('incentives.targets.recalculate', $target) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-primary">Hitung Ulang</button>
                                </form>
                                <form action="{{ route('incentives.targets.destroy', $target) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Hapus target ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Belum ada target penjualan untuk periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Tabel Modul K: Catatan Insentif --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-semibold">Catatan Insentif Karyawan</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Karyawan</th>
                        <th>Cabang</th>
                        <th class="text-end">Omzet Tercapai</th>
                        <th class="text-end">Nominal Insentif</th>
                        <th class="text-center">Status</th>
                        <th class="text-end">Ubah Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $record)
                        @php
                            $badgeClass = match($record->status) {
                                'paid'     => 'bg-success',
                                'approved' => 'bg-info text-dark',
                                default    => 'bg-warning text-dark',
                            };
                        @endphp
                        <tr>
                            <td class="fw-semibold">{{ $record->user->name ?? 'User #' . $record->user_id }}</td>
                            <td>{{ $branches[$record->branch_id]->name ?? 'Cabang #' . $record->branch_id }}</td>
                            <td class="text-end">Rp {{ number_format($record->sales_achieved, 0, ',', '.') }}</td>
                            <td class="text-end fw-bold text-success">Rp {{ number_format($record->incentive_amount, 0, ',', '.') }}</td>
                            <td class="text-center">
                                <span class="badge {{ $badgeClass }}">{{ strtoupper($record->status) }}</span>
                            </td>
                            <td class="text-end">
                                <form action="{{ route('incentives.records.status', $record) }}" method="POST" class="d-inline-flex gap-1">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" class="form-select form-select-sm" style="width: auto;">
                                        <option value="pending" @selected($record->status === 'pending')>Pending</option>
                                        <option value="approved" @selected($record->status === 'approved')>Approved</option>
                                        <option value="paid" @selected($record->status === 'paid')>Paid</option>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-outline-dark">Simpan</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">Belum ada catatan insentif untuk periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal Tambah Target --}}
<div class="modal fade" id="addTargetModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('incentives.targets.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Tambah Target Penjualan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Cabang</label>
                    <select name="branch_id" class="form-select" required>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Karyawan <small class="text-muted">(Kosongkan untuk Target Cabang)</small></label>
                    <select name="user_id" class="form-select">
                        <option value="">-- Target Cabang --</option>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Periode Bulan</label>
                    <input type="month" name="period_month" value="{{ $periodMonth }}" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Target Omzet (Rp)</label>
                    <input type="number" name="target_amount" min="1" step="1000" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Persentase Bonus (%)</label>
                    <input type="number" name="bonus_pct" min="0" max="100" step="0.1" value="2" class="form-control" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Target</button>
            </div>
        </form>
    </div>
</div>
@endsection