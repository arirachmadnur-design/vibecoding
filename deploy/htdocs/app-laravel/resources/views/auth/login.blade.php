@extends('layouts.auth')

@section('title', 'Login - Smart Koperasi')

@section('content')
<div class="login-page">
    {{-- Lingkaran blur untuk parallax (disembunyikan di layar < 768px) --}}
    <div class="login-bg" aria-hidden="true">
        <span class="login-blob login-blob--1" data-speed="0.55"></span>
        <span class="login-blob login-blob--2" data-speed="0.9"></span>
        <span class="login-blob login-blob--3" data-speed="0.7"></span>
        <span class="login-blob login-blob--4" data-speed="1.15"></span>
        <span class="login-blob login-blob--5" data-speed="0.45"></span>
    </div>

    <main class="login-card" aria-labelledby="loginTitle">
        <div class="login-brand">
            <span class="login-brand-mark" aria-hidden="true">
                <i class="bi bi-shop"></i>
            </span>
            <span class="login-brand-name">Smart Koperasi</span>
        </div>

        <h1 class="login-title" id="loginTitle">Login</h1>
        <p class="login-subtitle">Smart Koperasi System</p>

        @if ($errors->any())
            <div class="login-alert" role="alert">
                <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                <div>{{ $errors->first() }}</div>
            </div>
        @endif

        @if (session('success'))
            <div class="login-alert login-alert--success" role="status">
                <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                <div>{{ session('success') }}</div>
            </div>
        @endif

        <form method="POST" action="{{ route('login.post') }}" id="loginForm" autocomplete="on">
            @csrf

            <div class="login-field">
                <label for="identifier" class="login-label">Username</label>
                <i class="bi bi-person login-field-icon" aria-hidden="true"></i>
                <input
                    type="text"
                    class="login-input @error('identifier') is-invalid @enderror"
                    id="identifier"
                    name="identifier"
                    value="{{ old('identifier') }}"
                    placeholder="Masukkan username atau email"
                    autocomplete="username"
                    required
                    autofocus
                >
            </div>

            <div class="login-field">
                <label for="password" class="login-label">Password</label>
                <i class="bi bi-lock login-field-icon" aria-hidden="true"></i>
                <input
                    type="password"
                    class="login-input @error('password') is-invalid @enderror"
                    id="password"
                    name="password"
                    placeholder="Masukkan password"
                    autocomplete="current-password"
                    required
                >
                <button
                    type="button"
                    class="login-password-toggle"
                    id="togglePassword"
                    aria-label="Tampilkan password"
                    aria-pressed="false"
                >
                    <i class="bi bi-eye" id="togglePasswordIcon" aria-hidden="true"></i>
                </button>
            </div>

            <div class="login-options">
                <label class="login-check" for="remember">
                    <input
                        type="checkbox"
                        id="remember"
                        name="remember"
                        value="1"
                        {{ old('remember') ? 'checked' : '' }}
                    >
                    <span>Ingat saya</span>
                </label>
                <span class="login-help">Lupa password? <strong>Hubungi admin</strong></span>
            </div>

            <button type="submit" class="login-btn" id="loginButton">
                <span class="login-btn-label">
                    <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                    LOGIN
                </span>
                <span class="login-btn-loading d-none" aria-hidden="true">
                    <span class="spinner-border spinner-border-sm" role="status"></span>
                    Memproses...
                </span>
            </button>
        </form>
    </main>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const form = document.getElementById('loginForm');
        const button = document.getElementById('loginButton');
        const label = button.querySelector('.login-btn-label');
        const loading = button.querySelector('.login-btn-loading');
        const password = document.getElementById('password');
        const toggle = document.getElementById('togglePassword');
        const toggleIcon = document.getElementById('togglePasswordIcon');

        // Tampilkan / sembunyikan password
        toggle.addEventListener('click', function () {
            const show = password.type === 'password';
            password.type = show ? 'text' : 'password';
            toggleIcon.classList.toggle('bi-eye', !show);
            toggleIcon.classList.toggle('bi-eye-slash', show);
            toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
            toggle.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
            password.focus({ preventScroll: true });
        });

        // Spinner "Memproses..." saat submit
        form.addEventListener('submit', function () {
            button.disabled = true;
            label.classList.add('d-none');
            loading.classList.remove('d-none');
        });

        // Kembalikan tombol jika halaman dipulihkan dari cache browser
        window.addEventListener('pageshow', function () {
            button.disabled = false;
            label.classList.remove('d-none');
            loading.classList.add('d-none');
        });

        // Parallax lingkaran: hanya desktop & tanpa reduced motion
        const blobs = Array.from(document.querySelectorAll('.login-blob'));
        const canParallax = window.matchMedia('(min-width: 768px)').matches
            && !window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        if (canParallax && blobs.length > 0) {
            let mouseX = 0;
            let mouseY = 0;
            let scrollY = 0;
            let frame = null;

            const render = function () {
                blobs.forEach(function (blob) {
                    const speed = parseFloat(blob.dataset.speed || '1');
                    const x = mouseX * 18 * speed;
                    const y = (mouseY * 18 * speed) + (scrollY * 0.08 * speed);
                    blob.style.transform = 'translate3d(' + x + 'px, ' + y + 'px, 0)';
                });
                frame = null;
            };

            const requestRender = function () {
                if (frame === null) {
                    frame = window.requestAnimationFrame(render);
                }
            };

            window.addEventListener('mousemove', function (event) {
                mouseX = (event.clientX / window.innerWidth) - 0.5;
                mouseY = (event.clientY / window.innerHeight) - 0.5;
                requestRender();
            }, { passive: true });

            window.addEventListener('scroll', function () {
                scrollY = window.scrollY || window.pageYOffset || 0;
                requestRender();
            }, { passive: true });

            requestRender();
        }
    })();
</script>
@endpush
