@extends('layouts.main')

@section('title', 'Profil - Smart Koperasi')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Profil</li>
@endsection

@section('content')
    @php
        $user = auth()->user();
    @endphp

    <x-page-header
        icon="bi-person-circle"
        title="Profil Saya"
        subtitle="Perbarui data akun dan kata sandi Anda."
    />

    <div class="profile-hero" data-aos="fade-up">
        <span class="profile-hero-glow" aria-hidden="true"></span>
        <span class="profile-hero-avatar">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
        <div>
            <h3 class="profile-hero-name">{{ $user->name }}</h3>
            <p class="profile-hero-meta">
                <i class="bi bi-at me-1"></i>{{ $user->username }}
                <span class="mx-2">·</span>
                <i class="bi bi-envelope me-1"></i>{{ $user->email }}
            </p>
            <span class="profile-hero-badge">
                <i class="bi bi-patch-check-fill"></i> {{ ucfirst($user->role) }}
            </span>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-6">
            <div class="card sk-form-card" data-aos="fade-up">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-person-gear me-2"></i>Edit Profil</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('profil.update') }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="mb-3">
                            <label class="form-label">Nama</label>
                            <div class="sk-field-icon">
                                <i class="bi bi-person"></i>
                                <input type="text" name="name" class="form-control" value="{{ $user->name }}" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <div class="sk-field-icon">
                                <i class="bi bi-at"></i>
                                <input type="text" name="username" class="form-control" value="{{ $user->username }}" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <div class="sk-field-icon">
                                <i class="bi bi-envelope"></i>
                                <input type="email" name="email" class="form-control" value="{{ $user->email }}" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check2 me-1"></i> Simpan Perubahan
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card sk-form-card" data-aos="fade-up" data-aos-delay="80">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-shield-lock me-2"></i>Ganti Password</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('profil.password') }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="mb-3">
                            <label class="form-label">Password Lama</label>
                            <div class="sk-field-icon">
                                <i class="bi bi-lock"></i>
                                <input type="password" name="current_password" class="form-control" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password Baru</label>
                            <div class="sk-field-icon">
                                <i class="bi bi-key"></i>
                                <input type="password" name="password" class="form-control" required minlength="6">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Konfirmasi Password Baru</label>
                            <div class="sk-field-icon">
                                <i class="bi bi-key-fill"></i>
                                <input type="password" name="password_confirmation" class="form-control" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-warning">
                            <i class="bi bi-arrow-repeat me-1"></i> Ganti Password
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
