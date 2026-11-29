<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — PharmaSys</title>

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 CSS & Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- PharmaSys Theme Variables & Styles -->
    <link href="{{ asset('css/pharmasys-theme.css') }}" rel="stylesheet">
    @stack('styles')
</head>

<body>

    <div class="ps-wrapper">
        <!-- Sidebar -->
        @include('partials.sidebar')

        <!-- Main Content Area -->
        <div class="ps-main">
            <!-- Topbar -->
            @include('partials.topbar')

            <!-- Page Content -->
            <main class="ps-content">
                @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                @endif

                @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    <!-- Overlay untuk Sidebar Mobile -->
    <div id="sidebarBackdrop" class="position-fixed top-0 start-0 w-100 h-100 bg-dark bg-opacity-50 d-none" style="z-index: 1035;"></div>

    <!-- Bootstrap 5 JS Bundle & Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>

    <!-- PharmaSys Base JS -->
    <script src="{{ asset('js/pharmasys-app.js') }}"></script>
    @stack('scripts')
    <style>
        /* 1. Kunci Stacking Context Global: Dropdown tidak akan pernah tertimpa Card */
        .ps-topbar {
            position: relative !important;
            z-index: 1045 !important;
        }

        .ps-content {
            position: relative;
            z-index: 1;
        }

        .dropdown-menu,
        #topbarQuickJump {
            z-index: 1085 !important;
        }

        .table-responsive:has(.dropdown-menu.show),
        .ps-card:has(.dropdown-menu.show) {
            overflow: visible !important;
            z-index: 20 !important;
        }

        /* 2. Animasi Gulir Halus (Unfold Roll-Down) untuk Semua Dropdown & Quick Jump */
        @keyframes psUnfoldDropdown {
            0% {
                opacity: 0;
                transform: translateY(-10px) scaleY(0.92);
                clip-path: inset(0 0 100% 0 round 16px);
            }

            100% {
                opacity: 1;
                transform: translateY(0) scaleY(1);
                clip-path: inset(0 0 0% 0 round 16px);
            }
        }

        .dropdown-menu.show,
        #topbarQuickJump:not(.d-none) {
            display: block;
            transform-origin: top center;
            animation: psUnfoldDropdown 0.24s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            box-shadow: 0 14px 34px rgba(15, 23, 42, 0.12), 0 2px 8px rgba(31, 122, 117, 0.08) !important;
            border: 1px solid rgba(31, 122, 117, 0.12) !important;
        }

        /* Animasi item di dalam dropdown saat disentuh kursor */
        .dropdown-menu .dropdown-item,
        #topbarQuickJump .dropdown-item {
            transition: transform 0.16s ease, background-color 0.16s ease, padding-left 0.16s ease;
        }

        .dropdown-menu .dropdown-item:hover,
        #topbarQuickJump .dropdown-item:hover {
            background-color: rgba(31, 122, 117, 0.08) !important;
            padding-left: 0.85rem !important;
        }

        /* 3. Animasi Scroll-Reveal Halus untuk Kartu & Baris di Semua Layar */
        .ps-reveal-item {
            opacity: 0;
            transform: translateY(14px);
            transition: opacity 0.42s cubic-bezier(0.16, 1, 0.3, 1), transform 0.42s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .ps-reveal-item.is-visible {
            opacity: 1;
            transform: none !important;
        }

        /* Pastikan Modal & Backdrop selalu di lapisan teratas dan bisa diklik */
        .modal-backdrop {
            z-index: 1090 !important;
        }
        .modal {
            z-index: 1095 !important;
        }

        /* 4. Interactive Profile & Compact Mode Styles */
        .ps-profile-trigger {
            transition: all 0.18s ease;
        }

        .ps-profile-trigger:hover {
            border-color: rgba(31, 122, 117, 0.4) !important;
            box-shadow: 0 4px 12px rgba(31, 122, 117, 0.1) !important;
        }

        .shift-status-btn {
            background: #fff;
            color: #475569;
            transition: all 0.15s ease;
        }

        .shift-status-btn.active {
            background: #e6f5f4;
            border-color: #1f7a75 !important;
            color: #1f7a75;
            font-weight: 600;
        }

        body.ps-compact-tables .ps-table td,
        body.ps-compact-tables .ps-table th {
            padding-top: 0.42rem !important;
            padding-bottom: 0.42rem !important;
            font-size: 0.82rem !important;
        }

        /* 5. Sidebar Scrollable Navigation (Mencegah Menu Tertimpa Kartu Paket Enterprise) */
        .ps-sidebar,
        .ps-wrapper > aside {
            display: flex !important;
            flex-direction: column !important;
            height: 100vh !important;
            max-height: 100vh !important;
            overflow-y: auto !important;
            overflow-x: hidden !important;
            scrollbar-width: thin;
            scrollbar-color: rgba(31, 122, 117, 0.28) transparent;
        }

        .ps-sidebar::-webkit-scrollbar,
        .ps-wrapper > aside::-webkit-scrollbar,
        .ps-sidebar-scroll::-webkit-scrollbar {
            width: 5px;
        }

        .ps-sidebar::-webkit-scrollbar-track,
        .ps-wrapper > aside::-webkit-scrollbar-track,
        .ps-sidebar-scroll::-webkit-scrollbar-track {
            background: transparent;
        }

        .ps-sidebar::-webkit-scrollbar-thumb,
        .ps-wrapper > aside::-webkit-scrollbar-thumb,
        .ps-sidebar-scroll::-webkit-scrollbar-thumb {
            background: rgba(31, 122, 117, 0.25);
            border-radius: 999px;
        }

        .ps-sidebar::-webkit-scrollbar-thumb:hover,
        .ps-wrapper > aside::-webkit-scrollbar-thumb:hover,
        .ps-sidebar-scroll::-webkit-scrollbar-thumb:hover {
            background: rgba(31, 122, 117, 0.45);
        }

        .ps-sidebar-scroll {
            flex: 1 1 auto !important;
            min-height: 0 !important;
            overflow-y: auto !important;
            overflow-x: hidden !important;
            padding-bottom: 0.75rem;
            scrollbar-width: thin;
            scrollbar-color: rgba(31, 122, 117, 0.28) transparent;
        }

        .ps-sidebar-bottom-fixed {
            flex-shrink: 0 !important;
            position: static !important;
            inset: auto !important;
            margin-top: auto !important;
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // 1. Paksa semua dropdown di seluruh layar pakai strategi fixed agar tidak pernah tertimpa/terpotong card
            document.querySelectorAll('[data-bs-toggle="dropdown"]').forEach(toggle => {
                if (!toggle.hasAttribute('data-bs-popper-config')) {
                    toggle.setAttribute('data-bs-popper-config', '{"strategy":"fixed"}');
                }
            });

            // 2. Animasi Gulir Masuk (Scroll Reveal) untuk semua .ps-card dan .ps-stat-card di seluruh screen
            const animatedBlocks = document.querySelectorAll('.ps-content .ps-card, .ps-content .ps-stat-card');
            animatedBlocks.forEach((el, idx) => {
                el.classList.add('ps-reveal-item');
                el.style.transitionDelay = `${Math.min(idx * 45, 220)}ms`;
            });

            const revealObserver = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        revealObserver.unobserve(entry.target);
                    }
                });
            }, {
                threshold: 0.06
            });

            animatedBlocks.forEach(el => revealObserver.observe(el));

            // 3. Shortcut Ctrl+K Global Search
            const topSearch = document.getElementById('globalTopbarSearch');
            const quickJump = document.getElementById('topbarQuickJump');

            document.addEventListener('keydown', function(e) {
                if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                    e.preventDefault();
                    topSearch?.focus();
                    topSearch?.select();
                }
            });

            topSearch?.addEventListener('focus', () => quickJump?.classList.remove('d-none'));
            document.addEventListener('click', (e) => {
                if (!topSearch?.contains(e.target) && !quickJump?.contains(e.target)) {
                    quickJump?.classList.add('d-none');
                }
            });

            // 4. Interactive Shift Status Switcher
            const statusDot = document.getElementById('topbarStatusDot');
            const statusLabel = document.getElementById('topbarStatusLabel');
            const statusBtns = document.querySelectorAll('.shift-status-btn');

            function applyShiftStatus(status, color) {
                if (statusDot) statusDot.style.background = color;
                if (statusLabel) statusLabel.textContent = status;
                statusBtns.forEach(btn => {
                    btn.classList.toggle('active', btn.dataset.status === status);
                });
                localStorage.setItem('ps_shift_status', JSON.stringify({
                    status,
                    color
                }));
            }

            const savedShift = localStorage.getItem('ps_shift_status');
            if (savedShift) {
                try {
                    const parsed = JSON.parse(savedShift);
                    applyShiftStatus(parsed.status, parsed.color);
                } catch (_) {}
            }

            statusBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    applyShiftStatus(this.dataset.status, this.dataset.color);
                });
            });

            // 5. Interactive Compact Table Mode Switch
            const compactSwitch = document.getElementById('compactModeSwitch');
            const compactRow = document.getElementById('compactModeToggleRow');

            function setCompactMode(enabled) {
                document.body.classList.toggle('ps-compact-tables', enabled);
                if (compactSwitch) compactSwitch.checked = enabled;
                localStorage.setItem('ps_compact_tables', enabled ? '1' : '0');
            }

            if (localStorage.getItem('ps_compact_tables') === '1') {
                setCompactMode(true);
            }

            compactRow?.addEventListener('click', function(e) {
                if (e.target !== compactSwitch) {
                    setCompactMode(!compactSwitch.checked);
                }
            });
            compactSwitch?.addEventListener('change', function() {
                setCompactMode(this.checked);
            });
            document.addEventListener('show.bs.modal', function(event) {
                if (event.target && event.target.parentNode !== document.body) {
                    document.body.appendChild(event.target);
                }
            });

            // 6. Pastikan Area Menu Sidebar Bisa Di-scroll Tanpa Tertimpa Kartu Paket
            const sidebarEl = document.querySelector('.ps-sidebar, .ps-wrapper > aside');
            if (sidebarEl) {
                const children = Array.from(sidebarEl.children);
                children.forEach((child, index) => {
                    const style = window.getComputedStyle(child);
                    const isLastCard = index === children.length - 1 && index > 0;
                    if (style.position === 'absolute' || style.position === 'fixed' || isLastCard) {
                        child.classList.add('ps-sidebar-bottom-fixed');
                    } else if (
                        child.tagName === 'NAV' ||
                        child.querySelector('a.nav-link, a[href]')
                    ) {
                        child.classList.add('ps-sidebar-scroll');
                    }
                });

                sidebarEl.querySelectorAll('*').forEach(el => {
                    if (window.getComputedStyle(el).position === 'absolute') {
                        el.classList.add('ps-sidebar-bottom-fixed');
                    }
                });
            }
        });
    </script>
</body>

</html>