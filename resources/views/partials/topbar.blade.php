@php
$activeBranchId = session('active_branch_id', 1);
$unreadNotifications = \Illuminate\Support\Facades\DB::table('notifications')
->where('branch_id', $activeBranchId)
->where('is_read', 0)
->orderByDesc('created_at')
->limit(4)
->get();
$unreadCount = \Illuminate\Support\Facades\DB::table('notifications')
->where('branch_id', $activeBranchId)
->where('is_read', 0)
->count();
@endphp

<header class="ps-topbar" style="position: relative; z-index: 1045;">
    <!-- Kiri: Toggle Mobile + Global Command Search -->
    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-light border d-lg-none rounded-3" id="sidebarToggleBtn" type="button">
            <i class="bi bi-list fs-5"></i>
        </button>

        <div class="position-relative d-none d-md-block">
            <form action="{{ route('products.index') }}" method="GET" class="ps-search-box" style="width: 340px;">
                <i class="bi bi-search text-muted"></i>
                <input type="text" id="globalTopbarSearch" name="q" class="form-control pe-5" placeholder="Cari obat, generik, atau barcode..." value="{{ request('q') }}" autocomplete="off">
                <kbd class="position-absolute end-0 top-50 translate-middle-y me-2 bg-light text-muted border rounded px-1" style="font-size: 0.68rem;">Ctrl+K</kbd>
            </form>

            <!-- Quick Jump Dropdown saat Search Fokus -->
            <div id="topbarQuickJump" class="position-absolute start-0 mt-2 bg-white rounded-4 shadow-lg border p-2 d-none" style="width: 340px; z-index: 1080;">
                <div class="px-2 py-1 text-muted fw-semibold" style="font-size: 0.68rem; letter-spacing: 0.04em;">PINTASAN NAVIGASI CEPAT</div>
                <a href="{{ route('sales.index') }}" class="dropdown-item rounded-3 py-2 px-2 d-flex align-items-center justify-content-between small">
                    <span><i class="bi bi-cart-check text-success me-2"></i>Buka Kasir POS</span>
                    <span class="text-muted" style="font-size: 0.7rem;">Transaksi</span>
                </a>
                <a href="{{ route('purchasing.index') }}" class="dropdown-item rounded-3 py-2 px-2 d-flex align-items-center justify-content-between small">
                    <span><i class="bi bi-bag-plus text-primary me-2"></i>Buat Pesanan Pembelian (PO)</span>
                    <span class="text-muted" style="font-size: 0.7rem;">PBF</span>
                </a>
                <a href="{{ route('inventory.index') }}" class="dropdown-item rounded-3 py-2 px-2 d-flex align-items-center justify-content-between small">
                    <span><i class="bi bi-layers text-info me-2"></i>Cek Stok & Batch FEFO</span>
                    <span class="text-muted" style="font-size: 0.7rem;">Gudang</span>
                </a>
                <a href="{{ route('owd.index') }}" class="dropdown-item rounded-3 py-2 px-2 d-flex align-items-center justify-content-between small">
                    <span><i class="bi bi-lightning-charge-fill text-warning me-2"></i>Masuk OWD Quick Access</span>
                    <span class="badge rounded-pill ps-badge-lime" style="font-size: 0.65rem;">Kilat</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Kanan: Quick POS + Branch Switcher + Notifikasi Popover + Interactive Profile -->
    <div class="d-flex align-items-center gap-2 gap-md-3">
        <!-- Quick Action POS -->
        <a href="{{ route('sales.index') }}" class="btn btn-ps-lime btn-sm px-3 d-none d-xl-inline-flex align-items-center gap-2 shadow-sm">
            <i class="bi bi-cart-check-fill"></i>
            <span>Kasir POS</span>
        </a>

        <!-- Branch Context Switcher -->
        @if(auth()->user()?->branch_id === null)
        <form action="{{ route('settings.switch-branch') }}" method="POST" class="d-none d-md-flex align-items-center">
            @csrf
            <div class="input-group input-group-sm rounded-pill border bg-white px-2 py-1">
                <span class="input-group-text bg-transparent border-0 pe-1 text-success">
                    <i class="bi bi-hospital"></i>
                </span>
                <select name="branch_id" onchange="this.form.submit()" class="form-select form-select-sm border-0 bg-transparent fw-semibold py-0 pe-4" style="font-size: 0.8rem; cursor: pointer; box-shadow: none;">
                    @foreach(\Illuminate\Support\Facades\DB::table('branches')->where('is_active', 1)->get() as $br)
                    <option value="{{ $br->id }}" {{ session('active_branch_id') == $br->id ? 'selected' : '' }}>
                        {{ $br->branch_name }}
                    </option>
                    @endforeach
                </select>
            </div>
        </form>
        @else
        <div class="d-none d-md-flex align-items-center gap-2 px-3 py-1 rounded-pill border bg-white small">
            <span class="rounded-circle d-inline-block" style="width: 7px; height: 7px; background: #10b981;"></span>
            <span class="fw-semibold">{{ session('active_branch_name') }}</span>
        </div>
        @endif

        <!-- Notification Bell Dropdown -->
        @if(\App\Services\FeatureService::enabled('notification_center'))
        <div class="dropdown">
            <button id="psNotifBellBtn"
                class="btn btn-light border rounded-circle position-relative d-flex align-items-center justify-content-center bg-white ps-bell-trigger"
                type="button"
                data-bs-toggle="dropdown"
                data-bs-popper-config='{"strategy":"fixed"}'
                aria-expanded="false"
                style="width: 38px; height: 38px;">
                <i class="bi bi-bell ps-bell-icon"></i>
                @if($unreadCount > 0)
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.62rem;">
                    {{ $unreadCount }}
                </span>
                @endif
            </button>
            <div class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-4 p-0 mt-2 overflow-hidden" style="width: 315px; z-index: 1085;">
                <div class="p-3 border-bottom d-flex justify-content-between align-items-center bg-light bg-opacity-50">
                    <span class="fw-bold small">Notifikasi Apotek</span>
                    @if($unreadCount > 0)
                    <span class="badge rounded-pill ps-badge-danger" style="font-size: 0.68rem;">{{ $unreadCount }} Baru</span>
                    @endif
                </div>
                <div class="p-2" style="max-height: 240px; overflow-y: auto;">
                    @forelse($unreadNotifications as $notif)
                    <a href="{{ route('notifications.index') }}" class="dropdown-item rounded-3 p-2 text-wrap border-bottom">
                        <div class="fw-semibold small">{{ $notif->title ?? 'Peringatan Sistem' }}</div>
                        <div class="text-muted" style="font-size: 0.72rem;">{{ \Illuminate\Support\Str::limit($notif->message ?? '', 65) }}</div>
                    </a>
                    @empty
                    <div class="text-center text-muted small py-4">
                        <i class="bi bi-check2-circle fs-4 d-block text-success mb-1"></i>
                        Tidak ada notifikasi baru
                    </div>
                    @endforelse
                </div>
                <div class="p-2 border-top text-center bg-light bg-opacity-50">
                    <a href="{{ route('notifications.index') }}" class="small fw-semibold text-decoration-none">Lihat Semua Notifikasi &rarr;</a>
                </div>
            </div>
        </div>
        @endif

        <!-- Interactive User Profile Dropdown -->
        <div class="dropdown">
            <button class="btn border rounded-pill d-flex align-items-center gap-2 py-1 px-2 bg-white ps-profile-trigger"
                type="button"
                data-bs-toggle="dropdown"
                data-bs-auto-close="outside"
                data-bs-popper-config='{"strategy":"fixed"}'
                aria-expanded="false">
                <div class="position-relative">
                    <div class="rounded-circle text-white d-flex align-items-center justify-content-center fw-bold"
                        style="width: 32px; height: 32px; font-size: 0.78rem; background: var(--ps-primary-gradient);">
                        {{ strtoupper(substr(auth()->user()->name ?? 'SA', 0, 2)) }}
                    </div>
                    <span id="topbarStatusDot"
                        class="position-absolute bottom-0 end-0 rounded-circle border border-2 border-white"
                        style="width: 10px; height: 10px; background: #10b981;"
                        title="Status Aktif"></span>
                </div>
                <div class="text-start d-none d-sm-block pe-1">
                    <div class="fw-semibold lh-1 text-dark" style="font-size: 0.8rem;">{{ auth()->user()->name ?? 'Super Admin' }}</div>
                    <small class="text-muted d-flex align-items-center gap-1" style="font-size: 0.68rem;">
                        <span id="topbarStatusLabel">Bertugas</span> · {{ auth()->user()->role->name ?? 'Admin' }}
                    </small>
                </div>
                <i class="bi bi-chevron-down small text-muted pe-1"></i>
            </button>

            <div class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-4 p-0 mt-2 overflow-hidden" style="width: 285px; z-index: 1080;">
                <!-- Banner Header Profil -->
                <div class="p-3 text-white position-relative" style="background: var(--ps-primary-gradient);">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle bg-white text-dark d-flex align-items-center justify-content-center fw-bold flex-shrink-0 shadow-sm"
                            style="width: 44px; height: 44px; font-size: 1rem;">
                            {{ strtoupper(substr(auth()->user()->name ?? 'SA', 0, 2)) }}
                        </div>
                        <div class="overflow-hidden">
                            <div class="fw-bold text-truncate" style="font-size: 0.9rem;">{{ auth()->user()->name ?? 'Super Admin' }}</div>
                            <div class="text-white-50 text-truncate" style="font-size: 0.72rem;">{{ auth()->user()->email ?? 'admin@pharmasys.id' }}</div>
                            <span class="badge bg-white bg-opacity-25 text-white rounded-pill mt-1" style="font-size: 0.65rem;">
                                <i class="bi bi-hospital me-1"></i>{{ session('active_branch_name', 'Semua Cabang') }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Pemilih Status Kerja Interaktif -->
                <div class="px-3 pt-3 pb-2 border-bottom bg-light bg-opacity-50">
                    <div class="text-muted fw-semibold mb-2" style="font-size: 0.68rem; letter-spacing: 0.04em;">STATUS SHIFT SAAT INI</div>
                    <div class="d-flex gap-1">
                        <button type="button" class="btn btn-sm flex-fill rounded-pill py-1 px-2 border shift-status-btn active"
                            data-status="Bertugas" data-color="#10b981" style="font-size: 0.72rem;">
                            <span class="rounded-circle d-inline-block me-1" style="width:7px;height:7px;background:#10b981;"></span>Bertugas
                        </button>
                        <button type="button" class="btn btn-sm flex-fill rounded-pill py-1 px-2 border shift-status-btn"
                            data-status="Audit Stok" data-color="#f59e0b" style="font-size: 0.72rem;">
                            <span class="rounded-circle d-inline-block me-1" style="width:7px;height:7px;background:#f59e0b;"></span>Audit
                        </button>
                        <button type="button" class="btn btn-sm flex-fill rounded-pill py-1 px-2 border shift-status-btn"
                            data-status="Istirahat" data-color="#64748b" style="font-size: 0.72rem;">
                            <span class="rounded-circle d-inline-block me-1" style="width:7px;height:7px;background:#64748b;"></span>Jeda
                        </button>
                    </div>
                </div>

                <!-- Menu Navigasi & Preferensi Tampilan -->
                <div class="p-2">
                    <a class="dropdown-item rounded-3 py-2 px-2 d-flex align-items-center justify-content-between small" href="{{ route('owd.index') }}">
                        <span><i class="bi bi-lightning-charge-fill text-warning me-2"></i>OWD Quick Workspace</span>
                        <span class="badge rounded-pill ps-badge-lime" style="font-size: 0.64rem;">Cepat</span>
                    </a>
                    <a class="dropdown-item rounded-3 py-2 px-2 d-flex align-items-center justify-content-between small" href="{{ route('settings.index') }}">
                        <span><i class="bi bi-sliders text-primary me-2"></i>Pengaturan & Paket</span>
                        <i class="bi bi-chevron-right text-muted" style="font-size: 0.7rem;"></i>
                    </a>
                    @if(Route::has('users.index'))
                    <a class="dropdown-item rounded-3 py-2 px-2 d-flex align-items-center justify-content-between small" href="{{ route('users.index') }}">
                        <span><i class="bi bi-people text-success me-2"></i>Manajemen User</span>
                        <i class="bi bi-chevron-right text-muted" style="font-size: 0.7rem;"></i>
                    </a>
                    @endif

                    <!-- Saklar Mode Tabel Padat -->
                    <div class="dropdown-item rounded-3 py-2 px-2 d-flex align-items-center justify-content-between small" style="cursor: pointer;" id="compactModeToggleRow">
                        <span><i class="bi bi-layout-three-columns text-info me-2"></i>Mode Tabel Ringkas</span>
                        <div class="form-check form-switch m-0">
                            <input class="form-check-input" type="checkbox" id="compactModeSwitch" style="cursor: pointer;">
                        </div>
                    </div>
                </div>

                <!-- Footer Logout -->
                <div class="p-2 border-top bg-light bg-opacity-50">
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-danger w-100 rounded-pill fw-semibold py-1">
                            <i class="bi bi-box-arrow-right me-1"></i> Keluar Sesi
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>