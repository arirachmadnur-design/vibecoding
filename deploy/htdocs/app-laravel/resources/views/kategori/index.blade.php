@extends('layouts.main')

@section('title', 'Kategori - Smart Koperasi')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Kategori</li>
@endsection

@section('content')
    <x-page-header
        icon="bi-tags"
        title="Kelola Kategori"
        subtitle="Kelompokkan barang agar pencarian dan laporan lebih rapi."
    >
        <x-slot:actions>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tambahModal">
                <i class="bi bi-plus-circle me-1"></i> Tambah Kategori
            </button>
        </x-slot:actions>
    </x-page-header>

    <div class="card" data-aos="fade-up">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table sk-table align-middle w-100" id="tableKategori">
                    <thead>
                        <tr>
                            <th style="width: 60px;">No</th>
                            <th>Nama Kategori</th>
                            <th>Keterangan</th>
                            <th class="text-center">Jumlah Barang</th>
                            <th class="text-end no-export" style="width: 120px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($kategoris as $index => $kategori)
                            <tr>
                                <td class="text-muted">{{ $index + 1 }}</td>
                                <td class="fw-semibold">{{ $kategori->nama_kategori }}</td>
                                <td class="text-muted">{{ \Illuminate\Support\Str::limit($kategori->keterangan ?? '-', 60) }}</td>
                                <td class="text-center">
                                    <span class="badge rounded-pill text-bg-primary">{{ $kategori->barang_count }} barang</span>
                                </td>
                                <td class="text-end">
                                    <span class="sk-actions">
                                        <button class="sk-action sk-action-edit" data-bs-toggle="modal"
                                                data-bs-target="#editModal{{ $kategori->id }}"
                                                title="Edit kategori" aria-label="Edit kategori">
                                            <i class="bi bi-pencil"></i>
                                        </button>

                                        @if ($kategori->barang_count == 0)
                                            <form action="{{ route('kategori.destroy', $kategori->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="sk-action sk-action-delete"
                                                        title="Hapus kategori" aria-label="Hapus kategori"
                                                        data-confirm="Kategori {{ $kategori->nama_kategori }} akan dihapus permanen."
                                                        data-confirm-button="Ya, hapus">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        @else
                                            <span data-bs-toggle="tooltip" title="Tidak bisa dihapus karena masih dipakai barang">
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
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="{{ route('kategori.store') }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Tambah Kategori</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Nama Kategori</label>
                            <input type="text" name="nama_kategori" class="form-control" required>
                        </div>
                        <div class="mb-0">
                            <label class="form-label">Keterangan</label>
                            <textarea name="keterangan" class="form-control" rows="3" placeholder="Opsional"></textarea>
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
    @foreach ($kategoris as $kategori)
        <div class="modal fade" id="editModal{{ $kategori->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form action="{{ route('kategori.update', $kategori->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="modal-header">
                            <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Edit Kategori</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">Nama Kategori</label>
                                <input type="text" name="nama_kategori" class="form-control"
                                       value="{{ $kategori->nama_kategori }}" required>
                            </div>
                            <div class="mb-0">
                                <label class="form-label">Keterangan</label>
                                <textarea name="keterangan" class="form-control" rows="3">{{ $kategori->keterangan }}</textarea>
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
                window.skDataTable('#tableKategori', {
                    order: [[1, 'asc']],
                    title: 'Data Kategori - Smart Koperasi',
                    numberingColumn: 0,
                });
            });
        </script>
    @endpush
@endsection
