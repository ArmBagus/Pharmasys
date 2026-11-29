@php
use App\Services\FeatureService;
@endphp

<aside class="ps-sidebar" id="psSidebar">
    <a href="{{ route('dashboard') }}" class="ps-sidebar-brand">
        <span class="ps-brand-icon">
            <i class="bi bi-capsule-pill fs-5"></i>
        </span>
        <span>PharmaSys</span>
    </a>

    <div class="ps-sidebar-menu">
        <div class="ps-menu-label">Utama</div>
        <a href="{{ route('dashboard') }}" class="ps-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="bi bi-grid-1x2-fill"></i>
            <span>Overview</span>
        </a>

        @if(FeatureService::enabled('owd_quick_access'))
        <a href="{{ route('owd.index') }}" class="ps-nav-link {{ request()->routeIs('owd.*') ? 'active' : '' }}">
            <i class="bi bi-lightning-charge-fill"></i>
            <span>OWD Quick Access</span>
            <span class="badge rounded-pill ps-badge-lime ms-auto" style="font-size: 0.65rem;">Cepat</span>
        </a>
        @endif

        <div class="ps-menu-label">Master & Inventori</div>
        @if(FeatureService::enabled('product_catalog'))
        <a href="{{ route('products.index') }}" class="ps-nav-link {{ request()->routeIs('products.*') ? 'active' : '' }}">
            <i class="bi bi-box2-heart-fill"></i>
            <span>Produk & Kategori</span>
        </a>
        @endif

        @if(FeatureService::enabled('inventory_fefo'))
        <a href="{{ route('inventory.index') }}" class="ps-nav-link {{ request()->routeIs('inventory.*') ? 'active' : '' }}">
            <i class="bi bi-layers-fill"></i>
            <span>Stok & Batch</span>
        </a>
        @endif

        @if(FeatureService::enabled('expiry_monitoring'))
        <a href="{{ route('expiry.index') }}" class="ps-nav-link {{ request()->routeIs('expiry.*') ? 'active' : '' }}">
            <i class="bi bi-calendar2-week-fill"></i>
            <span>Kedaluwarsa</span>
        </a>
        @endif

        @if(FeatureService::enabled('supplier_management'))
        <a href="{{ route('suppliers.index') }}" class="ps-nav-link {{ request()->routeIs('suppliers.*') ? 'active' : '' }}">
            <i class="bi bi-truck"></i>
            <span>Data Supplier</span>
        </a>
        <a href="{{ route('supplier-comparison.index') }}" class="ps-nav-link {{ request()->routeIs('supplier-comparison.*') ? 'active' : '' }}">
            <i class="bi bi-tags-fill"></i>
            <span>Banding Harga Supplier</span>
        </a>
        @endif

        <div class="ps-menu-label">Supplier & Transaksi</div>
        @if(FeatureService::enabled('supplier_management'))
        <a href="{{ route('suppliers.index') }}" class="ps-nav-link {{ request()->routeIs('suppliers.*') ? 'active' : '' }}">
            <i class="bi bi-truck"></i>
            <span>Supplier & Harga</span>
        </a>
        @endif
        

        @if(FeatureService::enabled('purchasing_management'))
        <a href="{{ route('purchasing.index') }}" class="ps-nav-link {{ request()->routeIs('purchasing.*') ? 'active' : '' }}">
            <i class="bi bi-bag-plus-fill"></i>
            <span>Pembelian</span>
        </a>
        @endif

        @if(FeatureService::enabled('pos_sales'))
        <a href="{{ route('sales.index') }}" class="ps-nav-link {{ request()->routeIs('sales.*') ? 'active' : '' }}">
            <i class="bi bi-cart-check-fill"></i>
            <span>Penjualan (POS)</span>
        </a>
        @endif

        @if(FeatureService::enabled('sales_targets') || FeatureService::enabled('incentives'))
        <div class="ps-menu-label">Performa & Laporan</div>
        <a href="{{ route('incentives.index') }}" class="ps-nav-link {{ request()->routeIs('incentives.*') ? 'active' : '' }}">
            <i class="bi bi-trophy-fill"></i>
            <span>Target & Insentif</span>
        </a>
        @endif

        <div class="ps-menu-label">Sistem</div>
        @if(FeatureService::enabled('notification_center'))
        <a href="{{ route('notifications.index') }}" class="ps-nav-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}">
            <i class="bi bi-bell-fill"></i>
            <span>Notifikasi</span>
        </a>
        @endif

        <a href="{{ route('users.index') }}" class="ps-nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
            <i class="bi bi-people-fill"></i>
            <span>Manajemen User</span>
        </a>

        <a href="{{ route('settings.index') }}" class="ps-nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}">
            <i class="bi bi-sliders"></i>
            <span>Pengaturan & Paket</span>
        </a>
    </div>

        <div class="ps-sidebar-footer">
            <div class="ps-upgrade-card">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 30px; height: 30px; background: rgba(255,255,255,0.2); color: #ffffff;">
                        <i class="bi bi-stars"></i>
                    </div>
                    <div>
                        <div class="text-white fw-bold lh-1" style="font-size: 0.85rem;">Paket {{ session('active_plan_name', 'Enterprise') }}</div>
                        <small style="font-size: 0.68rem; color: rgba(255,255,255,0.8);">Status Langganan Aktif</small>
                    </div>
                </div>
                <p class="mb-2" style="font-size: 0.74rem; color: rgba(255,255,255,0.88); line-height: 1.4;">
                    Atur paket Basic, Pro, Enterprise atau sakelar fitur cabang di sini.
                </p>
                <a href="{{ route('settings.index') }}" class="btn btn-ps-lime btn-sm w-100 fw-bold" style="font-size: 0.78rem;">
                    Kelola Paket & Toggle
                </a>
            </div>
        </div>
</aside>