@extends('layouts.main')

@section('title', 'Laporan Penjualan - Smart Koperasi')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('laporan.index') }}">Laporan</a></li>
    <li class="breadcrumb-item active" aria-current="page">Penjualan</li>
@endsection

@section('content')
    <x-page-header
        icon="bi-graph-up-arrow"
        title="Laporan Penjualan"
        subtitle="Rekap penjualan per periode, dipisah kasir dan online."
    >
        <x-slot:actions>
            <a href="{{ route('laporan.index') }}" class="btn btn-light">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
            <a href="{{ route('laporan.export.penjualan-csv', request()->only('tanggal_awal', 'tanggal_akhir')) }}"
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
        <div class="col-sm-6 col-xl-3">
            <div class="sk-stat sk-stat-blue" data-aos="fade-up">
                <span class="sk-stat-icon"><i class="bi bi-cash-stack"></i></span>
                <div>
                    <div class="sk-stat-label">Total Penjualan</div>
                    <div class="sk-stat-value">Rp {{ number_format($totalPenjualan, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="sk-stat sk-stat-cyan" data-aos="fade-up" data-aos-delay="60">
                <span class="sk-stat-icon"><i class="bi bi-receipt"></i></span>
                <div>
                    <div class="sk-stat-label">Total Transaksi</div>
                    <div class="sk-stat-value">{{ number_format($totalTransaksi, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="sk-stat sk-stat-green" data-aos="fade-up" data-aos-delay="120">
                <span class="sk-stat-icon"><i class="bi bi-shop"></i></span>
                <div>
                    <div class="sk-stat-label">Kasir ({{ $kasirCount }} transaksi)</div>
                    <div class="sk-stat-value">Rp {{ number_format($kasirTotal, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="sk-stat sk-stat-violet" data-aos="fade-up" data-aos-delay="180">
                <span class="sk-stat-icon"><i class="bi bi-globe2"></i></span>
                <div>
                    <div class="sk-stat-label">Online ({{ $onlineCount }} transaksi)</div>
                    <div class="sk-stat-value">Rp {{ number_format($onlineTotal, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card" data-aos="fade-up">
        <div class="card-header">
            <h5 class="mb-0"><i class="bi bi-trophy me-2"></i>10 Barang Terlaris</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table sk-table align-middle w-100" id="tableBarangTerlaris">
                    <thead>
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th>Kode</th>
                            <th>Nama Barang</th>
                            <th class="text-center">Terjual</th>
                            <th class="text-end">Pendapatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($barangTerlaris as $i => $b)
                            <tr>
                                <td>
                                    <span class="rank-badge {{ $i === 0 ? 'top1' : ($i === 1 ? 'top2' : ($i === 2 ? 'top3' : '')) }}">
                                        {{ $i + 1 }}
                                    </span>
                                </td>
                                <td><code>{{ $b->kode_barang }}</code></td>
                                <td class="fw-semibold">{{ $b->nama_barang }}</td>
                                <td class="text-center fw-semibold" data-order="{{ $b->total_terjual }}">
                                    {{ number_format($b->total_terjual, 0, ',', '.') }}
                                </td>
                                <td class="text-end fw-semibold" data-order="{{ $b->total_pendapatan }}">
                                    Rp {{ number_format($b->total_pendapatan, 0, ',', '.') }}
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
                window.skDataTable('#tableBarangTerlaris', {
                    order: [[3, 'desc']],
                    pageLength: 10,
                    title: 'Laporan Penjualan - Smart Koperasi',
                });
            });
        </script>
    @endpush
@endsection
