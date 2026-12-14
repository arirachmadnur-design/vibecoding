@extends('layouts.main')

@section('title', 'Kelola Pengguna - Smart Koperasi')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Pengguna</li>
@endsection

@section('content')
    <x-page-header
        icon="bi-people"
        title="Kelola Pengguna"
        subtitle="Atur akun admin dan kasir, termasuk role dan status aktifnya."
    >
        <x-slot:actions>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tambahModal">
                <i class="bi bi-person-plus me-1"></i> Tambah Pengguna
            </button>
        </x-slot:actions>
    </x-page-header>

    <div class="card" data-aos="fade-up">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table sk-table align-middle w-100" id="tablePengguna">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th class="text-end no-export" style="width: 110px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $user)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="sk-avatar" style="width: 34px; height: 34px; font-size: 0.8rem;">
                                            {{ strtoupper(mb_substr($user->name, 0, 1)) }}
                                        </span>
                                        <div>
                                            <div class="fw-semibold">{{ $user->name }}</div>
                                            @if ($user->id === auth()->id())
                                                <div class="text-muted small">Akun Anda</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td><code>{{ $user->username }}</code></td>
                                <td class="text-muted">{{ $user->email }}</td>
                                <td>
                                    @if ($user->role === 'admin')
                                        <span class="badge rounded-pill text-bg-primary">Admin</span>
                                    @else
                                        <span class="badge rounded-pill text-bg-success">Kasir</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($user->is_active)
                                        <span class="badge rounded-pill text-bg-success">Aktif</span>
                                    @else
                                        <span class="badge rounded-pill text-bg-secondary">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <span class="sk-actions">
                                        <button class="sk-action sk-action-edit" data-bs-toggle="modal"
                                                data-bs-target="#editModal{{ $user->id }}"
                                                title="Edit pengguna" aria-label="Edit pengguna">
                                            <i class="bi bi-pencil"></i>
                                        </button>

                                        @if ($user->id !== auth()->id())
                                            <form action="{{ route('pengguna.destroy', $user->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="sk-action sk-action-delete"
                                                        title="Hapus pengguna" aria-label="Hapus pengguna"
                                                        data-confirm="Akun {{ $user->name }} akan dihapus permanen."
                                                        data-confirm-button="Ya, hapus">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        @else
                                            <span data-bs-toggle="tooltip" title="Anda tidak bisa menghapus akun sendiri">
                                                <button type="button" class="sk-action sk-action-delete" disabled
                                                        aria-label="Tidak bisa dihapus">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </span>
                                        @endif
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Modal tambah --}}
    <div class="modal fade" id="tambahModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <form action="{{ route('pengguna.store') }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-person-plus me-2"></i>Tambah Pengguna</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Nama</label>
                                <input type="text" name="name" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Username</label>
                                <input type="text" name="username" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Role</label>
                                <select name="role" class="form-select">
                                    <option value="kasir">Kasir</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Password</label>
                                <input type="password" name="password" class="form-control" required minlength="6">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Konfirmasi Password</label>
                                <input type="password" name="password_confirmation" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i> Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal edit --}}
    @foreach ($users as $user)
        <div class="modal fade" id="editModal{{ $user->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content">
                    <form action="{{ route('pengguna.update', $user->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="modal-header">
                            <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Edit Pengguna</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Nama</label>
                                    <input type="text" name="name" class="form-control" value="{{ $user->name }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Username</label>
                                    <input type="text" name="username" class="form-control" value="{{ $user->username }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="email" class="form-control" value="{{ $user->email }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Password Baru (opsional)</label>
                                    <input type="password" name="password" class="form-control"
                                           placeholder="Kosongkan jika tidak diubah">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Role</label>
                                    <select name="role" class="form-select">
                                        <option value="kasir" {{ $user->role == 'kasir' ? 'selected' : '' }}>Kasir</option>
                                        <option value="admin" {{ $user->role == 'admin' ? 'selected' : '' }}>Admin</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Status</label>
                                    <select name="is_active" class="form-select">
                                        <option value="1" {{ $user->is_active ? 'selected' : '' }}>Aktif</option>
                                        <option value="0" {{ ! $user->is_active ? 'selected' : '' }}>Nonaktif</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i> Update</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach

    @include('layouts.partials.datatables-assets')
    @include('layouts.partials.datatables-scripts')

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                window.skDataTable('#tablePengguna', {
                    order: [[0, 'asc']],
                    title: 'Data Pengguna - Smart Koperasi',
                });
            });
        </script>
    @endpush
@endsection
