<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Smart Koperasi System — Inventaris & Kasir Koperasi Kampus">
    <meta name="theme-color" content="#2F3B52">
    <title>@yield('title', 'Smart Koperasi')</title>

    <!-- Google Fonts: Poppins -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 + Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <!-- AOS (scroll reveal) + GLightbox -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/glightbox@3.3.0/dist/css/glightbox.min.css" rel="stylesheet">

    <!-- Tema Smart Koperasi -->
    <link href="{{ asset('css/custom.css') }}" rel="stylesheet">

    @yield('styles')
    @stack('styles')
</head>
<body class="sk-admin">
<script>
    // Terapkan state sidebar yang diciutkan sebelum render untuk mencegah flicker.
    (function () {
        try {
            if (window.innerWidth >= 992 && localStorage.getItem('sk-sidebar-collapsed') === 'true') {
                document.body.classList.add('sk-sidebar-collapsed');
            }
        } catch (e) {}
    })();
</script>
@auth
    @php
        $authUser = Auth::user();
        $titleRaw = trim($__env->yieldContent('title', 'Dashboard'));
        $pageTitle = trim(preg_replace('/\s*[-–—]\s*Smart Koperasi.*$/i', '', $titleRaw)) ?: 'Dashboard';
    @endphp

    <!-- Sidebar desktop -->
    <aside class="sk-sidebar" id="skSidebar" aria-label="Navigasi utama">
        <a href="{{ route('dashboard') }}" class="sk-brand" title="Smart Koperasi">
            <span class="sk-brand-mark" aria-hidden="true"><i class="bi bi-shop"></i></span>
            <span class="sk-brand-text">
                <span class="sk-brand-name">Smart Koperasi</span>
                <span class="sk-brand-sub">System</span>
            </span>
        </a>
        <div class="sk-sidebar-scroll">
            @include('layouts.partials.sidebar-menu', ['idPrefix' => 'd'])
        </div>
    </aside>

    <!-- Sidebar mobile (offcanvas) -->
    <div class="offcanvas offcanvas-start sk-offcanvas" tabindex="-1" id="skMobileSidebar" aria-labelledby="skMobileSidebarLabel">
        <div class="offcanvas-header">
            <div class="sk-brand p-0">
                <span class="sk-brand-mark" aria-hidden="true"><i class="bi bi-shop"></i></span>
                <span class="sk-brand-text">
                    <span class="sk-brand-name" id="skMobileSidebarLabel">Smart Koperasi</span>
                    <span class="sk-brand-sub">System</span>
                </span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup menu"></button>
        </div>
        <div class="offcanvas-body p-0">
            @include('layouts.partials.sidebar-menu', ['idPrefix' => 'm'])
        </div>
    </div>

    <div class="sk-shell">
        <!-- Topbar -->
        <header class="sk-topbar">
            <button type="button" class="sk-icon-btn d-lg-none" data-bs-toggle="offcanvas"
                    data-bs-target="#skMobileSidebar" aria-controls="skMobileSidebar" aria-label="Buka menu">
                <i class="bi bi-list"></i>
            </button>
            <button type="button" class="sk-icon-btn d-none d-lg-inline-flex" id="skCollapseBtn"
                    aria-label="Ciutkan sidebar" aria-pressed="false">
                <i class="bi bi-list"></i>
            </button>

            <h1 class="sk-topbar-title">{{ $pageTitle }}</h1>

            <div class="ms-auto d-flex align-items-center gap-2">
                <a href="{{ route('profil.index') }}" class="sk-icon-btn" title="Pengaturan" aria-label="Pengaturan akun">
                    <i class="bi bi-gear"></i>
                </a>

                <div class="dropdown">
                    <button class="sk-avatar-btn" type="button" data-bs-toggle="dropdown"
                            aria-expanded="false" aria-label="Menu akun">
                        <span class="sk-avatar">{{ strtoupper(mb_substr($authUser->name, 0, 1)) }}</span>
                        <span class="sk-user-meta d-none d-sm-flex">
                            <span class="sk-user-name">{{ $authUser->name }}</span>
                            <span class="sk-user-role">{{ ucfirst($authUser->role) }}</span>
                        </span>
                        <i class="bi bi-chevron-down sk-avatar-caret d-none d-sm-inline"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end sk-dropdown">
                        <li class="px-2 py-1">
                            <div class="sk-dropdown-name">{{ $authUser->name }}</div>
                            <div class="sk-dropdown-role">{{ ucfirst($authUser->role) }} · {{ $authUser->username }}</div>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="{{ route('profil.index') }}">
                                <i class="bi bi-person"></i> Profil
                            </a>
                        </li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger">
                                    <i class="bi bi-box-arrow-right"></i> Logout
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Konten -->
        <main class="sk-content">
            <nav class="sk-breadcrumb" aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item">
                        <a href="{{ route('dashboard') }}"><i class="bi bi-house-door-fill me-1"></i>Home</a>
                    </li>
                    @hasSection('breadcrumb')
                        @yield('breadcrumb')
                    @else
                        <li class="breadcrumb-item active" aria-current="page">{{ $pageTitle }}</li>
                    @endif
                </ol>
            </nav>

            @yield('content')
        </main>

        <footer class="sk-footer">
            &copy; 2026 Smart Koperasi System
        </footer>
    </div>
@else
    @yield('content')
@endauth

<!-- Back to top -->
<button class="back-to-top" id="backToTop" aria-label="Kembali ke atas">
    <i class="bi bi-arrow-up"></i>
</button>

<!-- Library CDN (defer, urutan dijaga) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/glightbox@3.3.0/dist/js/glightbox.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.10.5/dist/sweetalert2.all.min.js" defer></script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const body = document.body;
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        // AOS — scroll reveal (kartu, judul, panel)
        if (window.AOS) {
            window.AOS.init({
                duration: 700,
                once: true,
                easing: 'ease-out-cubic',
                offset: 80,
                disable: reduceMotion
            });
        }

        // GLightbox — lightbox foto barang
        if (window.GLightbox) {
            window.GLightbox({ touchNavigation: true, loop: true });
        }

        // Bootstrap tooltips untuk tombol aksi berikon
        if (window.bootstrap) {
            document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (element) {
                if (!element._tooltipInstance) {
                    element._tooltipInstance = new window.bootstrap.Tooltip(element);
                }
            });
        }

        // SweetAlert2 — notifikasi flash session
        if (window.Swal) {
            @if (session('success'))
                window.Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: @json(session('success')),
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true,
                });
            @endif

            @if (session('error'))
                window.Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'error',
                    title: @json(session('error')),
                    showConfirmButton: false,
                    timer: 4000,
                    timerProgressBar: true,
                });
            @endif
        }

        // SweetAlert2 — konfirmasi sebelum menghapus / menyimpan perubahan penting
        document.addEventListener('click', function (event) {
            const trigger = event.target.closest('[data-confirm]');
            if (!trigger) {
                return;
            }

            const form = trigger.closest('form');
            if (!form) {
                return;
            }

            event.preventDefault();

            if (form.reportValidity && !form.reportValidity()) {
                return;
            }

            const message = trigger.getAttribute('data-confirm') || 'Yakin ingin melanjutkan?';
            const confirmText = trigger.getAttribute('data-confirm-button') || 'Ya, lanjutkan';
            const icon = trigger.getAttribute('data-confirm-icon') || 'warning';

            if (!window.Swal) {
                if (window.confirm(message)) {
                    form.submit();
                }
                return;
            }

            window.Swal.fire({
                icon: icon,
                title: 'Konfirmasi',
                text: message,
                showCancelButton: true,
                confirmButtonText: confirmText,
                cancelButtonText: 'Batal',
                confirmButtonColor: '#1E88E5',
                cancelButtonColor: '#7A869A',
                reverseButtons: true,
            }).then(function (result) {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });

        // Sidebar collapse (desktop)
        const collapseBtn = document.getElementById('skCollapseBtn');
        const setCollapsed = function (collapsed) {
            body.classList.toggle('sk-sidebar-collapsed', collapsed);
            try { localStorage.setItem('sk-sidebar-collapsed', collapsed ? 'true' : 'false'); } catch (e) {}
            if (collapseBtn) {
                collapseBtn.setAttribute('aria-pressed', collapsed ? 'true' : 'false');
            }
        };

        if (collapseBtn) {
            collapseBtn.setAttribute('aria-pressed', body.classList.contains('sk-sidebar-collapsed') ? 'true' : 'false');
            collapseBtn.addEventListener('click', function () {
                setCollapsed(!body.classList.contains('sk-sidebar-collapsed'));
            });
        }

        // Saat sidebar ciut, klik grup menu akan membuka sidebar terlebih dahulu.
        document.querySelectorAll('.sk-sidebar').forEach(function (sidebar) {
            sidebar.addEventListener('click', function (event) {
                const toggle = event.target.closest('.sk-nav-toggle');
                if (toggle && body.classList.contains('sk-sidebar-collapsed')) {
                    event.preventDefault();
                    event.stopPropagation();
                    setCollapsed(false);
                    window.setTimeout(function () { toggle.click(); }, 260);
                }
            });
        });

        // Back to top
        const backToTop = document.getElementById('backToTop');
        if (backToTop) {
            const onScroll = function () {
                backToTop.classList.toggle('show', window.scrollY > 300);
            };
            window.addEventListener('scroll', onScroll, { passive: true });
            onScroll();
            backToTop.addEventListener('click', function () {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        }

        // Parallax banner (desktop, hormati reduced motion)
        const parallaxBg = document.querySelector('.parallax-bg');
        if (parallaxBg && window.innerWidth >= 768 && !reduceMotion) {
            window.addEventListener('scroll', function () {
                parallaxBg.style.transform = 'translate3d(0, ' + (window.scrollY * 0.4) + 'px, 0)';
            }, { passive: true });
        }

        // Smooth scroll untuk tautan anchor
        document.querySelectorAll('a[href^="#"]').forEach(function (anchor) {
            anchor.addEventListener('click', function (event) {
                const href = this.getAttribute('href');
                if (!href || href === '#') return;
                const target = document.querySelector(href);
                if (!target) return;
                event.preventDefault();
                const top = target.getBoundingClientRect().top + window.scrollY - 80;
                window.scrollTo({ top: top, behavior: reduceMotion ? 'auto' : 'smooth' });
            });
        });
    });
</script>

@stack('scripts')
</body>
</html>
