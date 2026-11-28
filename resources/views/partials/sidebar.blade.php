<aside class="ps-sidebar" id="psSidebar">
    <a href="{{ route('dashboard') }}" class="ps-sidebar-brand">
        <i class="bi bi-capsule-pill fs-4 me-2"></i>
        <span>PharmaSys</span>
    </a>

    <div class="ps-sidebar-menu">
        <div class="ps-menu-label">Utama</div>
        <a href="{{ route('dashboard') }}" class="ps-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="bi bi-grid-1x2"></i>
            <span>Overview Dashboard</span>
        </a>

        <!-- OWD Quick Access (Kebutuhan K24 Simpang Kades - Akses Langsung) -->
        <a href="{{ route('owd.index') }}" class="ps-nav-link {{ request()->routeIs('owd.*') ? 'active' : '' }}">
            <i class="bi bi-lightning-charge"></i>
            <span>OWD Quick Access</span>
            <span class="badge bg-secondary ms-auto" style="font-size: 0.65rem;">Cepat</span>
        </a>

        <div class="ps-menu-label">Master & Inventori</div>
        <a href="{{ route('products.index') }}" class="ps-nav-link {{ request()->routeIs('products.*') ? 'active' : '' }}">
            <i class="bi bi-box-seam"></i>
            <span>Produk & Kategori</span>
        </a>
        <a href="{{ route('inventory.index') }}" class="ps-nav-link {{ request()->routeIs('inventory.*') ? 'active' : '' }}">
            <i class="bi bi-layers"></i>
            <span>Stok & Pergerakan</span>
        </a>
        <a href="{{ route('expiry.index') }}" class="ps-nav-link {{ request()->routeIs('expiry.*') ? 'active' : '' }}">
            <i class="bi bi-calendar-x"></i>
            <span>Monitoring Kedaluwarsa</span>
        </a>

        <div class="ps-menu-label">Supplier & Transaksi</div>
        <a href="{{ route('suppliers.index') }}" class="ps-nav-link {{ request()->routeIs('suppliers.*') ? 'active' : '' }}">
            <i class="bi bi-truck"></i>
            <span>Supplier & Komparasi</span>
        </a>
        <a href="{{ route('purchasing.index') }}" class="ps-nav-link {{ request()->routeIs('purchasing.*') ? 'active' : '' }}">
            <i class="bi bi-receipt"></i>
            <span>Pembelian (Faktur)</span>
        </a>
        <a href="{{ route('sales.index') }}" class="ps-nav-link {{ request()->routeIs('sales.*') ? 'active' : '' }}">
            <i class="bi bi-cart-check"></i>
            <span>Penjualan (POS)</span>
        </a>

        <div class="ps-menu-label">Performa & Laporan</div>
        <a href="{{ route('incentives.index') }}" class="ps-nav-link {{ request()->routeIs('incentives.*') ? 'active' : '' }}">
            <i class="bi bi-trophy"></i>
            <span>Target & Insentif</span>
        </a>
        <a href="{{ route('reports.index') }}" class="ps-nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
            <i class="bi bi-file-earmark-bar-graph"></i>
            <span>Laporan & Analitik</span>
        </a>

        <div class="ps-menu-label">Sistem</div>
        <a href="{{ route('notifications.index') }}" class="ps-nav-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}">
            <i class="bi bi-bell"></i>
            <span>Pusat Notifikasi</span>
        </a>
        <a href="{{ route('settings.index') }}" class="ps-nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}">
            <i class="bi bi-gear"></i>
            <span>Pengaturan & Paket</span>
        </a>
    </div>

    <!-- Subscription Tier Card -->
    <div class="ps-sidebar-footer">
        <div class="p-3 rounded-3" style="background: rgba(255,255,255,0.06);">
            <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="small text-white fw-semibold">Paket Aktif</span>
                <span class="badge bg-light text-dark text-uppercase" style="font-size: 0.68rem;">
                    {{ session('active_plan_name', 'Enterprise') }}
                </span>
            </div>
            <p class="mb-2" style="font-size: 0.75rem; color: var(--ps-sidebar-text);">
                Seluruh fitur operasional & analitik apotek aktif.
            </p>
            <a href="{{ route('settings.index') }}" class="btn btn-sm btn-light w-100 fw-semibold" style="font-size: 0.78rem;">
                Kelola Langganan
            </a>
        </div>
    </div>
</aside>