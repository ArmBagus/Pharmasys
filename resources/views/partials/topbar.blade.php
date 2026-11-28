<header class="ps-topbar">
    <div class="d-flex align-items-center gap-3">
        <!-- Toggle Sidebar Mobile -->
        <button class="btn btn-light border d-lg-none" id="sidebarToggleBtn" type="button">
            <i class="bi bi-list fs-5"></i>
        </button>

        <!-- Global Search Bar -->
        <form action="{{ route('products.index') }}" method="GET" class="ps-search-box d-none sm-d-block d-md-block">
            <i class="bi bi-search"></i>
            <input type="text" name="q" class="form-control" placeholder="Cari produk, barcode, atau batch..." value="{{ request('q') }}">
        </form>
    </div>

    <div class="d-flex align-items-center gap-3">
        <!-- Active Company / Branch Indicator -->
        <div class="d-none d-md-flex align-items-center px-3 py-1 rounded-pill border bg-light small">
            <i class="bi bi-shop me-2 text-muted"></i>
            <span class="fw-semibold">{{ session('active_branch_name', 'Semua Cabang') }}</span>
        </div>

        <!-- Notification Dropdown -->
        <div class="dropdown">
            <button class="btn btn-light border rounded-circle position-relative" type="button" data-bs-toggle="dropdown" style="width: 40px; height: 40px;">
                <i class="bi bi-bell"></i>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem;">
                    {{ $unreadNotificationsCount ?? 0 }}
                </span>
            </button>
            <div class="dropdown-menu dropdown-menu-end shadow-sm border-0 p-0" style="width: 320px;">
                <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                    <span class="fw-semibold small">Notifikasi Terbaru</span>
                    <a href="{{ route('notifications.index') }}" class="small text-decoration-none">Lihat Semua</a>
                </div>
                <div class="p-3 text-center text-muted small">
                    Klik "Lihat Semua" untuk memantau alert stok, kedaluwarsa, dan insentif.
                </div>
            </div>
        </div>

        <!-- User Profile Dropdown -->
        <div class="dropdown">
            <button class="btn btn-light border rounded-pill d-flex align-items-center gap-2 py-1 px-2" type="button" data-bs-toggle="dropdown">
                <div class="rounded-circle bg-dark text-white d-flex align-items-center justify-content-center fw-bold" style="width: 30px; height: 30px; font-size: 0.8rem;">
                    {{ strtoupper(substr(auth()->user()->name ?? 'SA', 0, 2)) }}
                </div>
                <div class="text-start d-none d-sm-block">
                    <div class="fw-semibold lh-1" style="font-size: 0.82rem;">{{ auth()->user()->name ?? 'Super Admin' }}</div>
                    <small class="text-muted" style="font-size: 0.7rem;">Super Admin</small>
                </div>
                <i class="bi bi-chevron-down small text-muted"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                <li><a class="dropdown-item small" href="{{ route('settings.index') }}"><i class="bi bi-person me-2"></i>Profil & Pengaturan</a></li>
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