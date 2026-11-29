@php
$unreadCount = \Illuminate\Support\Facades\DB::table('notifications')
->where('branch_id', session('active_branch_id', 1))
->where('is_read', 0)
->count();
@endphp

<header class="ps-topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-light border d-lg-none" id="sidebarToggleBtn" type="button">
            <i class="bi bi-list fs-5"></i>
        </button>

        <form action="{{ route('products.index') }}" method="GET" class="ps-search-box d-none d-md-block">
            <i class="bi bi-search"></i>
            <input type="text" name="q" class="form-control" placeholder="Cari produk, generik, atau barcode..." value="{{ request('q') }}">
        </form>
    </div>

    <div class="d-flex align-items-center gap-3">
        <!-- Branch Context Switcher (Untuk Super Admin Lintas Perusahaan) -->
        @if(auth()->user()?->branch_id === null)
        <form action="{{ route('settings.switch-branch') }}" method="POST" class="d-none d-md-flex align-items-center">
            @csrf
            <select name="branch_id" onchange="this.form.submit()" class="form-select form-select-sm rounded-pill border bg-white fw-semibold px-3" style="font-size: 0.82rem; cursor: pointer;">
                @foreach(\Illuminate\Support\Facades\DB::table('branches')->where('is_active', 1)->get() as $br)
                <option value="{{ $br->id }}" {{ session('active_branch_id') == $br->id ? 'selected' : '' }}>
                    🏥 {{ $br->branch_name }}
                </option>
                @endforeach
            </select>
        </form>
        @else
        <div class="d-none d-md-flex align-items-center px-3 py-1 rounded-pill border bg-white small">
            <i class="bi bi-shop me-2 text-muted"></i>
            <span class="fw-semibold">{{ session('active_branch_name') }}</span>
        </div>
        @endif

        <!-- Notification Bell -->
        @if(\App\Services\FeatureService::enabled('notification_center'))
        <a href="{{ route('notifications.index') }}" class="btn btn-light border rounded-circle position-relative d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
            <i class="bi bi-bell"></i>
            @if($unreadCount > 0)
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem;">
                {{ $unreadCount }}
            </span>
            @endif
        </a>
        @endif

        <!-- User Profile Dropdown -->
        <div class="dropdown">
            <button class="btn btn-light border rounded-pill d-flex align-items-center gap-2 py-1 px-2 bg-white" type="button" data-bs-toggle="dropdown">
                <div class="rounded-circle text-white d-flex align-items-center justify-content-center fw-bold" style="width: 30px; height: 30px; font-size: 0.78rem; background: var(--ps-primary-gradient);">
                    {{ strtoupper(substr(auth()->user()->name ?? 'SA', 0, 2)) }}
                </div>
                <div class="text-start d-none d-sm-block">
                    <div class="fw-semibold lh-1" style="font-size: 0.82rem;">{{ auth()->user()->name ?? 'Super Admin' }}</div>
                    <small class="text-muted" style="font-size: 0.7rem;">Super Admin</small>
                </div>
                <i class="bi bi-chevron-down small text-muted"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                <li><a class="dropdown-item small" href="{{ route('settings.index') }}"><i class="bi bi-sliders me-2"></i>Pengaturan & Paket</a></li>
                <li>
                    <hr class="dropdown-divider">
                </li>
                <li>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="dropdown-item small text-danger"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>