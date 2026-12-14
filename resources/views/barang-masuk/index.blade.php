@extends('layouts.main')

@section('title', 'Barang Masuk - Smart Koperasi')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Barang Masuk</li>
@endsection

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
    <style>
        .bm-item-row .ts-wrapper .ts-control {
            min-height: calc(1.5em + 0.75rem + 2px);
        }
        .bm-item-row.border-danger {
            box-shadow: 0 0 0 0.2rem rgba(var(--bs-danger-rgb), 0.12);
        }
    </style>
@endpush

@section('content')
    @php
        $totalItems = $barangMasuks->sum('jumlah');
        $totalNilai = $barangMasuks->sum(fn ($bm) => $bm->jumlah * $bm->harga_beli);
        $totalNota = $notaGroups->count();
    @endphp

    <x-page-header
        icon="bi-arrow-down-circle"
        title="Barang Masuk"
        subtitle="Catat restock dari supplier. Stok bertambah dan otomatis tercatat di mutasi stok."
    >
        <x-slot:actions>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tambahModal">
                <i class="bi bi-plus-circle me-1"></i> Barang Masuk Baru
            </button>
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="sk-stat sk-stat-blue" data-aos="fade-up">
                <span class="sk-stat-icon"><i class="bi bi-boxes"></i></span>
                <div>
                    <div class="sk-stat-label">Total Item Masuk</div>
                    <div class="sk-stat-value">{{ number_format($totalItems, 0, ',', '.') }} unit</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="sk-stat sk-stat-green" data-aos="fade-up" data-aos-delay="70">
                <span class="sk-stat-icon"><i class="bi bi-cash-stack"></i></span>
                <div>
                    <div class="sk-stat-label">Total Nilai Pembelian</div>
                    <div class="sk-stat-value">Rp {{ number_format($totalNilai, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="sk-stat sk-stat-violet" data-aos="fade-up" data-aos-delay="140">
                <span class="sk-stat-icon"><i class="bi bi-journal-check"></i></span>
                <div>
                    <div class="sk-stat-label">Jumlah Nota</div>
                    <div class="sk-stat-value">{{ number_format($totalNota, 0, ',', '.') }} nota</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card" data-aos="fade-up">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table sk-table align-middle w-100" id="tableBarangMasuk">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>No. Nota</th>
                            <th>Supplier</th>
                            <th>Barang</th>
                            <th class="text-center">Total Item</th>
                            <th class="text-end">Total Nilai</th>
                            <th class="text-end no-export" style="width: 110px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($notaGroups as $items)
                            @php
                                $pertama = $items->first();
                                $nota = $pertama->no_nota;
                                $tanggal = $pertama->tanggal;
                                $totalJumlah = $items->sum('jumlah');
                                $totalNilaiNota = $items->sum(fn ($bm) => $bm->jumlah * $bm->harga_beli);
                            @endphp
                            <tr>
                                <td data-order="{{ $tanggal?->timestamp }}">
                                    <div class="fw-semibold">{{ $tanggal?->locale('id')->isoFormat('D MMM Y') ?? '-' }}</div>
                                    <div class="text-muted small">{{ $pertama->user?->name ?? '-' }}</div>
                                </td>
                                <td>
                                    @if ($nota)
                                        <code>{{ $nota }}</code>
                                    @else
                                        <span class="text-muted">Tanpa nota</span>
                                    @endif
                                    @if ($pertama->no_faktur_supplier)
                                        <div class="small text-muted">Faktur: {{ $pertama->no_faktur_supplier }}</div>
                                    @endif
                                    @if ($pertama->keterangan)
                                        <div class="small text-muted">{{ \Illuminate\Support\Str::limit($pertama->keterangan, 45) }}</div>
                                    @endif
                                </td>
                                <td class="fw-semibold">{{ $pertama->supplier?->nama_supplier ?? '-' }}</td>
                                <td>
                                    <ul class="list-unstyled mb-0 small">
                                        @foreach ($items->take(3) as $bm)
                                            <li>
                                                <span class="fw-semibold">{{ $bm->barang?->nama_barang ?? '-' }}</span>
                                                <span class="text-muted">
                                                    &times; {{ number_format($bm->jumlah, 0, ',', '.') }}
                                                    {{ $bm->barang?->satuan }}
                                                </span>
                                            </li>
                                        @endforeach
                                        @if ($items->count() > 3)
                                            <li class="text-muted">+{{ $items->count() - 3 }} barang lainnya</li>
                                        @endif
                                    </ul>
                                </td>
                                <td class="text-center" data-order="{{ $totalJumlah }}">
                                    <span class="badge rounded-pill text-bg-primary">
                                        +{{ number_format($totalJumlah, 0, ',', '.') }}
                                    </span>
                                </td>
                                <td class="text-end fw-semibold" data-order="{{ $totalNilaiNota }}">
                                    Rp {{ number_format($totalNilaiNota, 0, ',', '.') }}
                                </td>
                                <td class="text-end no-export">
                                    @if ($nota)
                                        <a href="{{ route('barang-masuk.edit', $nota) }}"
                                           class="btn btn-sm btn-outline-primary" title="Edit nota" aria-label="Edit nota">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form action="{{ route('barang-masuk.destroy', $nota) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                                    title="Hapus nota" aria-label="Hapus nota"
                                                    data-confirm="Hapus nota {{ $nota }}? Stok barang pada nota ini akan dikoreksi dan perubahan tercatat di mutasi stok.">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">Belum ada barang masuk.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Modal barang masuk --}}
    <div class="modal fade" id="tambahModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <form action="{{ route('barang-masuk.store') }}" method="POST" id="formBarangMasuk" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-arrow-down-circle me-2"></i>Barang Masuk</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        @include('barang-masuk._form-fields')
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check2-circle me-1"></i> Simpan Barang Masuk
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <template id="barangRowTemplate">
        @include('barang-masuk._item-row', [
            'index' => '__INDEX__',
            'item' => [],
            'barang' => null,
            'isEdit' => false,
        ])
    </template>

    @include('layouts.partials.datatables-assets')
    @include('layouts.partials.datatables-scripts')

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js" defer></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                window.skDataTable('#tableBarangMasuk', {
                    order: [[0, 'desc']],
                    pageLength: 25,
                    title: 'Data Barang Masuk - Smart Koperasi',
                });
            });
        </script>
        @include('barang-masuk._form-script')
    @endpush
@endsection
