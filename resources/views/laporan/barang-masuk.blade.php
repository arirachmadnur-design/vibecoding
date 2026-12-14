@extends('layouts.main')

@section('title', 'Laporan Barang Masuk - Smart Koperasi')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('laporan.index') }}">Laporan</a></li>
    <li class="breadcrumb-item active" aria-current="page">Barang Masuk</li>
@endsection

@section('content')
    <x-page-header
        icon="bi-arrow-down-circle"
        title="Laporan Barang Masuk"
        subtitle="Riwayat restock dari supplier beserta nilai pembeliannya."
    >
        <x-slot:actions>
            <a href="{{ route('laporan.index') }}" class="btn btn-light">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
            <a href="{{ route('laporan.export.barang-masuk-csv', request()->only('tanggal_awal', 'tanggal_akhir')) }}"
               class="btn btn-success">
                <i class="bi bi-file-earmark-excel me-1"></i> Export CSV
            </a>
            <button type="button" class="btn btn-outline-secondary" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> Cetak
            </button>
        </x-slot:actions>
    </x-page-header>

    <form method="GET" class="sk-toolbar">
        <div style="min-width: 160px;">
            <input type="date" name="tanggal_awal" class="form-control" value="{{ $tanggalAwal }}">
        </div>
        <div style="min-width: 160px;">
            <input type="date" name="tanggal_akhir" class="form-control" value="{{ $tanggalAkhir }}">
        </div>
        <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Terapkan</button>
        <span class="text-muted small ms-auto">
            Periode: {{ \Carbon\Carbon::parse($tanggalAwal)->locale('id')->isoFormat('D MMM Y') }}
            – {{ \Carbon\Carbon::parse($tanggalAkhir)->locale('id')->isoFormat('D MMM Y') }}
        </span>
    </form>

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
                    <div class="sk-stat-label">Total Nilai</div>
                    <div class="sk-stat-value">Rp {{ number_format($totalNilai, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="sk-stat sk-stat-violet" data-aos="fade-up" data-aos-delay="140">
                <span class="sk-stat-icon"><i class="bi bi-journal-check"></i></span>
                <div>
                    <div class="sk-stat-label">Jumlah Catatan</div>
                    <div class="sk-stat-value">{{ number_format($barangMasuks->count(), 0, ',', '.') }} catatan</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card" data-aos="fade-up">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table sk-table align-middle w-100" id="tableLaporanBarangMasuk">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Supplier</th>
                            <th>Barang</th>
                            <th class="text-center">Jumlah</th>
                            <th class="text-end">Harga</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($barangMasuks as $bm)
                            <tr>
                                <td data-order="{{ \Carbon\Carbon::parse($bm->tanggal)->timestamp }}">
                                    {{ \Carbon\Carbon::parse($bm->tanggal)->locale('id')->isoFormat('D MMM Y') }}
                                </td>
                                <td class="fw-semibold">{{ $bm->supplier?->nama_supplier ?? '-' }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $bm->barang?->nama_barang ?? '-' }}</div>
                                    <div class="text-muted small"><code>{{ $bm->barang?->kode_barang ?? '-' }}</code></div>
                                </td>
                                <td class="text-center" data-order="{{ $bm->jumlah }}">
                                    <span class="badge rounded-pill text-bg-primary">+{{ number_format($bm->jumlah, 0, ',', '.') }}</span>
                                </td>
                                <td class="text-end" data-order="{{ $bm->harga_beli }}">
                                    Rp {{ number_format($bm->harga_beli, 0, ',', '.') }}
                                </td>
                                <td class="text-end fw-semibold" data-order="{{ $bm->jumlah * $bm->harga_beli }}">
                                    Rp {{ number_format($bm->jumlah * $bm->harga_beli, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @include('layouts.partials.datatables-assets')
    @include('layouts.partials.datatables-scripts')

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                window.skDataTable('#tableLaporanBarangMasuk', {
                    order: [[0, 'desc']],
                    pageLength: 25,
                    title: 'Laporan Barang Masuk - Smart Koperasi',
                });
            });
        </script>
    @endpush
@endsection
