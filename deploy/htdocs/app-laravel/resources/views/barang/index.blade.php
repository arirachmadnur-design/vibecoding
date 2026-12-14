@extends('layouts.main')

@section('title', 'Barang - Smart Koperasi')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Barang</li>
@endsection

@section('content')
    @php
        $formGagal = old('form_mode');
        $formGagalCreate = $formGagal === 'create';
    @endphp

    <x-page-header
        icon="bi-box-seam"
        title="Kelola Barang"
        subtitle="Data master barang dan jasa, harga, foto, serta status stok terkini."
    >
        <x-slot:actions>
            @if (auth()->user()->role === 'admin')
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tambahModal">
                    <i class="bi bi-plus-circle me-1"></i> Tambah Barang
                </button>
            @endif
        </x-slot:actions>
    </x-page-header>

    @include('layouts.partials.form-errors')

    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-3">
            <div class="sk-stat sk-stat-blue" data-aos="fade-up">
                <span class="sk-stat-icon"><i class="bi bi-box-seam"></i></span>
                <div>
                    <div class="sk-stat-label">Total Item</div>
                    <div class="sk-stat-value">{{ number_format($statistik['total'], 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="sk-stat sk-stat-violet" data-aos="fade-up" data-aos-delay="70">
                <span class="sk-stat-icon"><i class="bi bi-scissors"></i></span>
                <div>
                    <div class="sk-stat-label">Barang Jasa</div>
                    <div class="sk-stat-value">{{ number_format($statistik['jasa'], 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="sk-stat sk-stat-amber" data-aos="fade-up" data-aos-delay="140">
                <span class="sk-stat-icon"><i class="bi bi-exclamation-triangle"></i></span>
                <div>
                    <div class="sk-stat-label">Stok Menipis</div>
                    <div class="sk-stat-value">{{ number_format($statistik['menipis'], 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="sk-stat sk-stat-red" data-aos="fade-up" data-aos-delay="210">
                <span class="sk-stat-icon"><i class="bi bi-slash-circle"></i></span>
                <div>
                    <div class="sk-stat-label">Nonaktif</div>
                    <div class="sk-stat-value">{{ number_format($statistik['nonaktif'], 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
    </div>

    <form method="GET" class="sk-toolbar">
        <div class="flex-grow-1" style="min-width: 220px;">
            <input type="text" name="cari" class="form-control"
                   placeholder="Cari nama, kode, atau barcode..." value="{{ request('cari') }}">
        </div>
        <div style="min-width: 170px;">
            <select name="kategori_id" class="form-select">
                <option value="">Semua Kategori</option>
                @foreach ($kategoris as $k)
                    <option value="{{ $k->id }}" {{ (string) request('kategori_id') === (string) $k->id ? 'selected' : '' }}>
                        {{ $k->nama_kategori }}
                    </option>
                @endforeach
            </select>
        </div>
        <div style="min-width: 140px;">
            <select name="jenis" class="form-select">
                <option value="">Semua Jenis</option>
                <option value="barang" {{ request('jenis') === 'barang' ? 'selected' : '' }}>Barang Fisik</option>
                <option value="jasa" {{ request('jenis') === 'jasa' ? 'selected' : '' }}>Jasa</option>
            </select>
        </div>
        <div style="min-width: 140px;">
            <select name="status" class="form-select">
                <option value="">Semua Status</option>
                <option value="aktif" {{ request('status') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                <option value="nonaktif" {{ request('status') === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary"><i class="bi bi-search me-1"></i> Cari</button>
        @if (request()->filled('cari') || request()->filled('kategori_id') || request()->filled('jenis') || request()->filled('status'))
            <a href="{{ route('barang.index') }}" class="btn btn-light"><i class="bi bi-x-circle me-1"></i> Reset</a>
        @endif
        <div class="ms-auto text-muted small">
            {{ number_format($barangs->count(), 0, ',', '.') }} item ditampilkan
        </div>
    </form>

    <div class="card" data-aos="fade-up">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table sk-table align-middle w-100" id="tableBarang">
                    <thead>
                        <tr>
                            <th class="no-export" style="width: 62px;">Foto</th>
                            <th>Kode</th>
                            <th>Nama Barang</th>
                            <th>Kategori</th>
                            <th>Satuan</th>
                            <th class="text-end">Harga Beli</th>
                            <th class="text-end">Harga Jual</th>
                            <th class="text-center">Stok</th>
                            <th class="text-center">Status</th>
                            <th class="text-end no-export" style="width: 110px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($barangs as $barang)
                            @php
                                $badge = $barang->is_jasa
                                    ? 'ok'
                                    : ($barang->stok <= 0 ? 'out' : ($barang->stok <= $barang->stok_minimum ? 'low' : 'ok'));
                            @endphp
                            <tr>
                                <td>
                                    @if ($barang->foto)
                                        <a href="{{ \Storage::url($barang->foto) }}" class="glightbox d-inline-block"
                                           data-gallery="barang-list" data-title="{{ $barang->nama_barang }}">
                                            <img src="{{ \Storage::url($barang->foto) }}" alt="{{ $barang->nama_barang }}"
                                                 loading="lazy" class="rounded"
                                                 style="width: 44px; height: 44px; object-fit: cover;">
                                        </a>
                                    @else
                                        <span class="d-inline-flex align-items-center justify-content-center rounded bg-light text-muted"
                                              style="width: 44px; height: 44px;">
                                            <i class="bi {{ $barang->ikon_kategori }}"></i>
                                        </span>
                                    @endif
                                </td>
                                <td><code>{{ $barang->kode_barang }}</code></td>
                                <td>
                                    <div class="fw-semibold">
                                        {{ $barang->nama_barang }}
                                        @if ($barang->is_jasa)
                                            <span class="badge rounded-pill text-bg-info ms-1">Jasa</span>
                                        @endif
                                    </div>
                                    @if ($barang->barcode)
                                        <div class="text-muted small"><i class="bi bi-upc-scan me-1"></i>{{ $barang->barcode }}</div>
                                    @endif
                                    @if ($barang->supplierTerakhir)
                                        <div class="text-muted small">
                                            <i class="bi bi-truck me-1"></i>{{ \Illuminate\Support\Str::limit($barang->supplierTerakhir->nama_supplier, 40) }}
                                        </div>
                                    @endif
                                </td>
                                <td>{{ $barang->kategori?->nama_kategori ?? '-' }}</td>
                                <td>{{ $barang->satuan }}</td>
                                <td class="text-end" data-order="{{ $barang->harga_beli }}">
                                    Rp {{ number_format($barang->harga_beli, 0, ',', '.') }}
                                </td>
                                <td class="text-end fw-semibold" data-order="{{ $barang->harga_jual }}">
                                    Rp {{ number_format($barang->harga_jual, 0, ',', '.') }}
                                </td>
                                <td class="text-center" data-order="{{ $barang->is_jasa ? -1 : $barang->stok }}">
                                    @if ($barang->is_jasa)
                                        <span class="text-muted" title="Barang jasa tidak memiliki stok">&mdash;</span>
                                    @else
                                        <span class="stock-badge {{ $badge }}">
                                            {{ number_format($barang->stok, 0, ',', '.') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if ($barang->is_aktif)
                                        <span class="badge rounded-pill text-bg-success">Aktif</span>
                                    @else
                                        <span class="badge rounded-pill text-bg-secondary">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @if (auth()->user()->role === 'admin')
                                        <span class="sk-actions">
                                            <button class="sk-action sk-action-edit" data-bs-toggle="modal"
                                                    data-bs-target="#editModal{{ $barang->id }}"
                                                    title="Edit barang" aria-label="Edit barang">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <form action="{{ route('barang.destroy', $barang->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="sk-action sk-action-delete"
                                                        title="Hapus barang" aria-label="Hapus barang"
                                                        data-confirm="Barang {{ $barang->nama_barang }} akan dihapus. Barang yang punya riwayat transaksi hanya akan dinonaktifkan."
                                                        data-confirm-button="Ya, lanjutkan">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </span>
                                    @else
                                        <span class="text-muted small">Lihat saja</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if (auth()->user()->role === 'admin')
        {{-- Modal tambah --}}
        <div class="modal fade barang-modal" id="tambahModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <form action="{{ route('barang.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="form_mode" value="create">
                        <div class="modal-header">
                            <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Tambah Barang</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Nama Barang</label>
                                    <input type="text" name="nama_barang" class="form-control" required
                                           value="{{ $formGagalCreate ? old('nama_barang') : '' }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Kategori</label>
                                    <select name="kategori_id" class="form-select" required>
                                        @foreach ($kategoris as $k)
                                            <option value="{{ $k->id }}" {{ $formGagalCreate && (string) old('kategori_id') === (string) $k->id ? 'selected' : '' }}>
                                                {{ $k->nama_kategori }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Jenis</label>
                                    <select name="is_jasa" class="form-select input-jenis">
                                        <option value="0" {{ $formGagalCreate && (string) old('is_jasa') === '1' ? '' : 'selected' }}>
                                            Barang fisik
                                        </option>
                                        <option value="1" {{ $formGagalCreate && (string) old('is_jasa') === '1' ? 'selected' : '' }}>
                                            Jasa (tanpa stok)
                                        </option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Satuan</label>
                                    <input type="text" name="satuan" class="form-control" placeholder="pcs, pak, botol" required
                                           value="{{ $formGagalCreate ? old('satuan') : '' }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Barcode (opsional)</label>
                                    <input type="text" name="barcode" class="form-control"
                                           value="{{ $formGagalCreate ? old('barcode') : '' }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Status</label>
                                    <select name="is_aktif" class="form-select">
                                        <option value="1" {{ $formGagalCreate && old('is_aktif') === '0' ? '' : 'selected' }}>Aktif</option>
                                        <option value="0" {{ $formGagalCreate && old('is_aktif') === '0' ? 'selected' : '' }}>Nonaktif</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Harga Beli</label>
                                    <input type="number" name="harga_beli" class="form-control" min="0" required
                                           value="{{ $formGagalCreate ? old('harga_beli') : '' }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Harga Jual</label>
                                    <input type="number" name="harga_jual" class="form-control" min="0" required
                                           value="{{ $formGagalCreate ? old('harga_jual') : '' }}">
                                </div>
                                <div class="col-md-6 wrap-stok-minimum">
                                    <label class="form-label">Stok Minimum</label>
                                    <input type="number" name="stok_minimum" class="form-control" value="{{ $formGagalCreate ? old('stok_minimum', 5) : 5 }}" min="0" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Foto</label>
                                    <input type="file" name="foto" class="form-control" accept="image/*">
                                </div>
                            </div>
                            <div class="alert alert-light border mt-3 mb-0 small">
                                <i class="bi bi-info-circle me-1"></i>
                                Stok awal diisi melalui menu <strong>Barang Masuk</strong> agar tercatat di mutasi stok.
                            </div>
                            <div class="alert alert-info border mt-2 mb-0 small info-jasa d-none">
                                <i class="bi bi-info-circle me-1"></i>
                                Barang jasa tidak memiliki stok fisik. Checkout jasa tidak akan mengurangi stok
                                dan tidak membuat mutasi stok.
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
        @foreach ($barangs as $barang)
            @php
                $gagalEdit = $formGagal === 'edit' && (string) old('edit_id') === (string) $barang->id;
                $jenisTerpilih = $gagalEdit ? (string) old('is_jasa') : ($barang->is_jasa ? '1' : '0');
                $statusTerpilih = $gagalEdit ? (string) old('is_aktif') : ($barang->is_aktif ? '1' : '0');
            @endphp
            <div class="modal fade barang-modal" id="editModal{{ $barang->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content">
                        <form action="{{ route('barang.update', $barang->id) }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="form_mode" value="edit">
                            <input type="hidden" name="edit_id" value="{{ $barang->id }}">
                            <div class="modal-header">
                                <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Edit Barang</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                            </div>
                            <div class="modal-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Nama Barang</label>
                                        <input type="text" name="nama_barang" class="form-control" required
                                               value="{{ $gagalEdit ? old('nama_barang') : $barang->nama_barang }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Kategori</label>
                                        <select name="kategori_id" class="form-select" required>
                                            @foreach ($kategoris as $k)
                                                <option value="{{ $k->id }}" {{ (string) ($gagalEdit ? old('kategori_id') : $barang->kategori_id) === (string) $k->id ? 'selected' : '' }}>
                                                    {{ $k->nama_kategori }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Jenis</label>
                                        <select name="is_jasa" class="form-select input-jenis">
                                            <option value="0" {{ $jenisTerpilih === '0' ? 'selected' : '' }}>Barang fisik</option>
                                            <option value="1" {{ $jenisTerpilih === '1' ? 'selected' : '' }}>Jasa (tanpa stok)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Satuan</label>
                                        <input type="text" name="satuan" class="form-control" required
                                               value="{{ $gagalEdit ? old('satuan') : $barang->satuan }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Barcode (opsional)</label>
                                        <input type="text" name="barcode" class="form-control"
                                               value="{{ $gagalEdit ? old('barcode') : $barang->barcode }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Status</label>
                                        <select name="is_aktif" class="form-select">
                                            <option value="1" {{ $statusTerpilih === '1' ? 'selected' : '' }}>Aktif</option>
                                            <option value="0" {{ $statusTerpilih === '0' ? 'selected' : '' }}>Nonaktif</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Harga Beli</label>
                                        <input type="number" name="harga_beli" class="form-control" min="0" required
                                               value="{{ $gagalEdit ? old('harga_beli') : $barang->harga_beli }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Harga Jual</label>
                                        <input type="number" name="harga_jual" class="form-control" min="0" required
                                               value="{{ $gagalEdit ? old('harga_jual') : $barang->harga_jual }}">
                                    </div>
                                    <div class="col-md-6 wrap-stok-minimum">
                                        <label class="form-label">Stok Minimum</label>
                                        <input type="number" name="stok_minimum" class="form-control" min="0" required
                                               value="{{ $gagalEdit ? old('stok_minimum') : $barang->stok_minimum }}">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Ganti Foto (opsional)</label>
                                        <input type="file" name="foto" class="form-control" accept="image/*">
                                    </div>
                                </div>
                                <div class="alert alert-light border mt-3 mb-0 small">
                                    <i class="bi bi-box-seam me-1"></i>
                                    @if ($barang->is_jasa)
                                        Barang jasa tidak memiliki stok fisik. Checkout jasa tidak mengurangi stok.
                                    @else
                                        Stok saat ini <strong>{{ number_format($barang->stok, 0, ',', '.') }} {{ $barang->satuan }}</strong>.
                                        Perubahan stok dilakukan lewat Barang Masuk atau Penyesuaian Stok.
                                    @endif
                                </div>
                                <div class="alert alert-info border mt-2 mb-0 small info-jasa {{ $jenisTerpilih === '1' ? '' : 'd-none' }}">
                                    <i class="bi bi-info-circle me-1"></i>
                                    Barang dengan stok lebih dari 0 tidak dapat diubah menjadi jasa. Kosongkan stok
                                    lewat menu Penyesuaian Stok terlebih dahulu.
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
    @endif

    @include('layouts.partials.datatables-assets')
    @include('layouts.partials.datatables-scripts')

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                window.skDataTable('#tableBarang', {
                    order: [[2, 'asc']],
                    pageLength: 25,
                    title: 'Data Barang - Smart Koperasi',
                });

                // Toggle stok minimum saat jenis barang berubah.
                document.querySelectorAll('.barang-modal').forEach(function (modalEl) {
                    const jenis = modalEl.querySelector('.input-jenis');
                    const wrapMin = modalEl.querySelector('.wrap-stok-minimum');
                    const infoJasa = modalEl.querySelector('.info-jasa');

                    if (!jenis || !wrapMin) {
                        return;
                    }

                    const toggle = function () {
                        const jasa = jenis.value === '1';
                        wrapMin.classList.toggle('d-none', jasa);

                        if (infoJasa) {
                            infoJasa.classList.toggle('d-none', !jasa);
                        }

                        const minInput = wrapMin.querySelector('input');
                        if (minInput) {
                            if (jasa) {
                                minInput.value = 0;
                            } else if (Number(minInput.value) === 0) {
                                minInput.value = 5;
                            }
                        }
                    };

                    jenis.addEventListener('change', toggle);
                    toggle();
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
