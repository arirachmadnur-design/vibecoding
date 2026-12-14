@extends('layouts.main')

@section('title', 'Supplier - Smart Koperasi')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Supplier</li>
@endsection

@section('content')
    <x-page-header
        icon="bi-truck"
        title="Kelola Supplier"
        subtitle="Data pemasok beserta ringkasan pembelian dan tanggal restock terakhir."
    >
        <x-slot:actions>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tambahModal">
                <i class="bi bi-plus-circle me-1"></i> Tambah Supplier
            </button>
        </x-slot:actions>
    </x-page-header>

    @include('layouts.partials.form-errors')

    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-3">
            <div class="sk-stat sk-stat-blue" data-aos="fade-up">
                <span class="sk-stat-icon"><i class="bi bi-truck"></i></span>
                <div>
                    <div class="sk-stat-label">Total Supplier</div>
                    <div class="sk-stat-value">{{ number_format($statistik['supplier'], 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="sk-stat sk-stat-green" data-aos="fade-up" data-aos-delay="70">
                <span class="sk-stat-icon"><i class="bi bi-patch-check"></i></span>
                <div>
                    <div class="sk-stat-label">Supplier Bertransaksi</div>
                    <div class="sk-stat-value">{{ number_format($statistik['riwayat'], 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="sk-stat sk-stat-violet" data-aos="fade-up" data-aos-delay="140">
                <span class="sk-stat-icon"><i class="bi bi-journal-check"></i></span>
                <div>
                    <div class="sk-stat-label">Total Nota Masuk</div>
                    <div class="sk-stat-value">{{ number_format($statistik['nota'], 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="sk-stat sk-stat-amber" data-aos="fade-up" data-aos-delay="210">
                <span class="sk-stat-icon"><i class="bi bi-cash-stack"></i></span>
                <div>
                    <div class="sk-stat-label">Total Nilai Pembelian</div>
                    <div class="sk-stat-value">Rp {{ number_format($statistik['nilai'], 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
    </div>

    <form method="GET" class="sk-toolbar">
        <div class="flex-grow-1" style="min-width: 240px;">
            <input type="text" name="cari" class="form-control"
                   placeholder="Cari nama, telepon, atau alamat supplier..." value="{{ $cari }}">
        </div>
        <button type="submit" class="btn btn-primary"><i class="bi bi-search me-1"></i> Cari</button>
        @if ($cari !== '')
            <a href="{{ route('supplier.index') }}" class="btn btn-light"><i class="bi bi-x-circle me-1"></i> Reset</a>
        @endif
        <div class="ms-auto text-muted small">
            {{ number_format($suppliers->count(), 0, ',', '.') }} supplier ditampilkan
        </div>
    </form>

    <div class="card" data-aos="fade-up">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table sk-table align-middle w-100" id="tableSupplier">
                    <thead>
                        <tr>
                            <th style="width: 60px;">No</th>
                            <th>Supplier</th>
                            <th>Kontak</th>
                            <th class="text-center">Nota</th>
                            <th class="text-center">Total Item</th>
                            <th class="text-end">Total Nilai</th>
                            <th>Terakhir Masuk</th>
                            <th class="text-end no-export" style="width: 110px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($suppliers as $index => $supplier)
                            @php
                                $r = $ringkasan->get($supplier->id);
                                $terakhir = $supplier->terakhir_masuk
                                    ? \Illuminate\Support\Carbon::parse($supplier->terakhir_masuk)
                                    : null;
                            @endphp
                            <tr>
                                <td class="text-muted">{{ $index + 1 }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $supplier->nama_supplier }}</div>
                                    <div class="text-muted small">
                                        <i class="bi bi-geo-alt me-1"></i>{{ \Illuminate\Support\Str::limit($supplier->alamat ?? '-', 70) }}
                                    </div>
                                </td>
                                <td>
                                    <a href="tel:{{ $supplier->telepon }}" class="text-decoration-none">
                                        <i class="bi bi-telephone me-1"></i>{{ $supplier->telepon }}
                                    </a>
                                </td>
                                <td class="text-center" data-order="{{ (int) ($r->total_nota ?? 0) }}">
                                    @if ((int) ($r->total_nota ?? 0) > 0)
                                        <span class="badge rounded-pill text-bg-primary">{{ number_format($r->total_nota, 0, ',', '.') }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-center" data-order="{{ (int) ($r->total_item ?? 0) }}">
                                    {{ number_format((int) ($r->total_item ?? 0), 0, ',', '.') }}
                                </td>
                                <td class="text-end fw-semibold" data-order="{{ (int) ($r->total_nilai ?? 0) }}">
                                    Rp {{ number_format((int) ($r->total_nilai ?? 0), 0, ',', '.') }}
                                </td>
                                <td data-order="{{ $terakhir?->timestamp ?? 0 }}">
                                    @if ($terakhir)
                                        <div class="fw-semibold">{{ $terakhir->locale('id')->isoFormat('D MMM Y') }}</div>
                                        <div class="text-muted small">{{ $supplier->barang_masuk_count }} catatan</div>
                                    @else
                                        <span class="text-muted">Belum ada</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <span class="sk-actions">
                                        <button class="sk-action sk-action-edit" data-bs-toggle="modal"
                                                data-bs-target="#editModal{{ $supplier->id }}"
                                                title="Edit supplier" aria-label="Edit supplier">
                                            <i class="bi bi-pencil"></i>
                                        </button>

                                        @if ($supplier->barang_masuk_count == 0)
                                            <form action="{{ route('supplier.destroy', $supplier->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="sk-action sk-action-delete"
                                                        title="Hapus supplier" aria-label="Hapus supplier"
                                                        data-confirm="Supplier {{ $supplier->nama_supplier }} akan dihapus permanen."
                                                        data-confirm-button="Ya, hapus">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        @else
                                            <span data-bs-toggle="tooltip" title="Tidak bisa dihapus karena memiliki riwayat barang masuk">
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

    @php
        $formGagal = old('form_mode');
    @endphp

    {{-- Modal tambah --}}
    <div class="modal fade" id="tambahModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="{{ route('supplier.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="form_mode" value="create">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Tambah Supplier</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Nama Supplier</label>
                            <input type="text" name="nama_supplier" class="form-control" required
                                   value="{{ $formGagal === 'create' ? old('nama_supplier') : '' }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Telepon</label>
                            <input type="text" name="telepon" class="form-control" required
                                   value="{{ $formGagal === 'create' ? old('telepon') : '' }}">
                        </div>
                        <div class="mb-0">
                            <label class="form-label">Alamat</label>
                            <textarea name="alamat" class="form-control" rows="2">{{ $formGagal === 'create' ? old('alamat') : '' }}</textarea>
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
    @foreach ($suppliers as $supplier)
        @php
            $gagalEdit = $formGagal === 'edit' && (string) old('edit_id') === (string) $supplier->id;
        @endphp
        <div class="modal fade" id="editModal{{ $supplier->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form action="{{ route('supplier.update', $supplier->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="form_mode" value="edit">
                        <input type="hidden" name="edit_id" value="{{ $supplier->id }}">
                        <div class="modal-header">
                            <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Edit Supplier</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">Nama Supplier</label>
                                <input type="text" name="nama_supplier" class="form-control" required
                                       value="{{ $gagalEdit ? old('nama_supplier') : $supplier->nama_supplier }}">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Telepon</label>
                                <input type="text" name="telepon" class="form-control" required
                                       value="{{ $gagalEdit ? old('telepon') : $supplier->telepon }}">
                            </div>
                            <div class="mb-0">
                                <label class="form-label">Alamat</label>
                                <textarea name="alamat" class="form-control" rows="2">{{ $gagalEdit ? old('alamat') : $supplier->alamat }}</textarea>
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
                window.skDataTable('#tableSupplier', {
                    order: [[1, 'asc']],
                    title: 'Data Supplier - Smart Koperasi',
                    numberingColumn: 0,
                });

                @if ($errors->any() && $formGagal)
                    const modalGagal = document.getElementById(@json($formGagal === 'edit' ? 'editModal'.old('edit_id') : 'tambahModal'));

                    if (modalGagal && window.bootstrap) {
                        window.bootstrap.Modal.getOrCreateInstance(modalGagal).show();
                    }
                @endif
            });
        </script>
    @endpush
@endsection
