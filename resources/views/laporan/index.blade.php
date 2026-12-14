@extends('layouts.main')

@section('title', 'Laporan - Smart Koperasi')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Laporan</li>
@endsection

@section('content')
    <x-page-header
        icon="bi-file-earmark-bar-graph"
        title="Laporan"
        subtitle="Pilih jenis laporan untuk melihat dan mencetak data koperasi."
    />

    <div class="row g-3">
        <div class="col-sm-6 col-xl-3">
            <a href="{{ route('laporan.stok') }}" class="report-card report-blue" data-aos="fade-up">
                <span class="report-card-glow" aria-hidden="true"></span>
                <div>
                    <span class="report-card-icon"><i class="bi bi-box-seam"></i></span>
                    <h5>Laporan Stok</h5>
                    <p>Nilai persediaan dan stok seluruh barang.</p>
                </div>
                <span class="report-card-foot">Buka laporan <i class="bi bi-arrow-right"></i></span>
            </a>
        </div>
        <div class="col-sm-6 col-xl-3">
            <a href="{{ route('laporan.penjualan') }}" class="report-card report-green" data-aos="fade-up" data-aos-delay="70">
                <span class="report-card-glow" aria-hidden="true"></span>
                <div>
                    <span class="report-card-icon"><i class="bi bi-graph-up-arrow"></i></span>
                    <h5>Laporan Penjualan</h5>
                    <p>Penjualan kasir vs online dan barang terlaris.</p>
                </div>
                <span class="report-card-foot">Buka laporan <i class="bi bi-arrow-right"></i></span>
            </a>
        </div>
        <div class="col-sm-6 col-xl-3">
            <a href="{{ route('laporan.barang-masuk') }}" class="report-card report-violet" data-aos="fade-up" data-aos-delay="140">
                <span class="report-card-glow" aria-hidden="true"></span>
                <div>
                    <span class="report-card-icon"><i class="bi bi-arrow-down-circle"></i></span>
                    <h5>Laporan Barang Masuk</h5>
                    <p>Riwayat restock dan nilai pembelian per periode.</p>
                </div>
                <span class="report-card-foot">Buka laporan <i class="bi bi-arrow-right"></i></span>
            </a>
        </div>
        <div class="col-sm-6 col-xl-3">
            <a href="{{ route('mutasi-stok.index') }}" class="report-card report-amber" data-aos="fade-up" data-aos-delay="210">
                <span class="report-card-glow" aria-hidden="true"></span>
                <div>
                    <span class="report-card-icon"><i class="bi bi-arrow-left-right"></i></span>
                    <h5>Mutasi Stok</h5>
                    <p>Jejak perubahan stok masuk, keluar, dan penyesuaian.</p>
                </div>
                <span class="report-card-foot">Buka laporan <i class="bi bi-arrow-right"></i></span>
            </a>
        </div>
    </div>
@endsection
