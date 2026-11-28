@extends('layouts.app')

@section('title', 'Pengaturan Paket & Feature Toggle')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Pengaturan Paket & Feature Toggle</h4>
        <p class="text-muted small mb-0">
            Kelola tingkatan paket langganan, sakelar fitur (toggle switch), dan parameter cabang <strong>{{ session('active_branch_name') }}</strong>.
        </p>
    </div>
</div>

<!-- Pilihan Paket Langganan -->
<div class="row g-3 mb-4">
    @foreach($plans as $plan)
    @php $isCurrent = $plan->id == $activePlanId; @endphp
    <div class="col-12 col-md-4">
        <div class="ps-card p-4 h-100 d-flex flex-column justify-content-between {{ $isCurrent ? 'ps-plan-active' : '' }}">
            <div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold fs-5">{{ $plan->plan_name }}</span>
                    @if($isCurrent)
                    <span class="badge rounded-pill ps-badge-success px-3">Paket Aktif</span>
                    @endif
                </div>
                <h4 class="fw-bold mb-2 text-primary">
                    Rp {{ number_format($plan->price, 0, ',', '.') }}
                    <span class="text-muted fw-normal fs-6">/ 30 hari</span>
                </h4>
                <p class="text-muted small mb-3">{{ $plan->description }}</p>
            </div>

            <form action="{{ route('settings.switch-plan') }}" method="POST">
                @csrf
                <input type="hidden" name="subscription_plan_id" value="{{ $plan->id }}">
                <button type="submit" class="btn {{ $isCurrent ? 'btn-ps-pill disabled' : 'btn-ps-primary' }} w-100">
                    {{ $isCurrent ? 'Sedang Digunakan' : 'Pilih Paket ' . $plan->plan_name }}
                </button>
            </form>
        </div>
    </div>
    @endforeach
</div>

<!-- Pengaturan Parameter Cabang -->
<div class="ps-card p-4 mb-4">
    <h6 class="fw-bold mb-1">Parameter Aturan Operasional Cabang</h6>
    <p class="text-muted small mb-3">Sesuaikan batas toleransi selisih harga supplier dan waktu pengingat kedaluwarsa obat.</p>

    <form action="{{ route('settings.update-branch') }}" method="POST" class="row g-3 align-items-end">
        @csrf
        <div class="col-12 col-md-4">
            <label class="form-label small fw-semibold">Toleransi Selisih Harga Supplier (%)</label>
            <input type="number" name="price_diff_tolerance_pct" class="form-control" value="{{ $branchSettings['price_diff_tolerance_pct'] ?? 40 }}" min="1" max="200" required>
        </div>
        <div class="col-12 col-md-3">
            <label class="form-label small fw-semibold">Pengingat Exp Utama (Hari)</label>
            <input type="number" name="expiry_reminder_primary_days" class="form-control" value="{{ $branchSettings['expiry_reminder_primary_days'] ?? 90 }}" min="7" max="365" required>
        </div>
        <div class="col-12 col-md-3">
            <label class="form-label small fw-semibold">Pengingat Exp Kritis (Hari)</label>
            <input type="number" name="expiry_reminder_secondary_days" class="form-control" value="{{ $branchSettings['expiry_reminder_secondary_days'] ?? 30 }}" min="1" max="180" required>
        </div>
        <div class="col-12 col-md-2">
            <button type="submit" class="btn btn-ps-primary w-100">Simpan</button>
        </div>
    </form>
</div>

<!-- Daftar 12 Feature Toggle Switch -->
<div class="ps-card p-4">
    <div class="mb-3">
        <h6 class="fw-bold mb-1">Sakelar Fitur (Feature Toggles)</h6>
        <p class="text-muted small mb-0">Geser sakelar untuk mengaktifkan atau menonaktifkan modul secara langsung.</p>
    </div>

    <div class="table-responsive">
        <table class="table ps-table mb-0">
            <thead>
                <tr>
                    <th>Fitur</th>
                    <th>Key Sistem</th>
                    <th>Deskripsi</th>
                    <th class="text-end">Status Toggle</th>
                </tr>
            </thead>
            <tbody>
                @foreach($features as $feat)
                <tr>
                    <td class="fw-bold">{{ $feat->feature_name }}</td>
                    <td><code class="small">{{ $feat->feature_key }}</code></td>
                    <td class="text-muted small">{{ $feat->description }}</td>
                    <td class="text-end">
                        <form action="{{ route('settings.toggle-feature') }}" method="POST" class="d-inline">
                            @csrf
                            <input type="hidden" name="feature_id" value="{{ $feat->id }}">
                            <div class="form-check form-switch d-inline-block">
                                <input class="form-check-input ps-feature-switch" type="checkbox" role="switch"
                                    onchange="this.form.submit()"
                                    {{ $feat->is_enabled ? 'checked' : '' }}
                                    {{ $feat->feature_key === 'core_operations' ? 'disabled' : '' }}>
                            </div>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection