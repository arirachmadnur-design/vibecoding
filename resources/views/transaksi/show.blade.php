@extends('layouts.main')

@section('title', 'Detail Transaksi - Smart Koperasi')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('transaksi.index') }}">Riwayat Transaksi</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $transaksi->no_transaksi }}</li>
@endsection

@section('content')
    @php
        $jumlahItem = $transaksi->detailTransaksi->sum('jumlah');
    @endphp

    <x-page-header
        icon="bi-receipt-cutoff"
        title="Detail Transaksi"
        subtitle="{{ $transaksi->no_transaksi }}"
    >
        <x-slot:actions>
            <a href="{{ route('transaksi.index') }}" class="btn btn-light">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
            <a href="{{ route('transaksi.cetak', $transaksi->no_transaksi) }}" target="_blank" class="btn btn-primary">
                <i class="bi bi-printer me-1"></i> Cetak Struk
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3 mb-3">
        <div class="col-sm-6 col-xl-3">
            <div class="sk-stat sk-stat-blue" data-aos="fade-up">
                <span class="sk-stat-icon"><i class="bi bi-calendar3"></i></span>
                <div>
                    <div class="sk-stat-label">Tanggal Transaksi</div>
                    <div class="sk-stat-value">{{ $transaksi->tanggal?->locale('id')->isoFormat('D MMM Y') }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="sk-stat sk-stat-violet" data-aos="fade-up" data-aos-delay="60">
                <span class="sk-stat-icon"><i class="bi bi-person-badge"></i></span>
                <div>
                    <div class="sk-stat-label">Kasir / Sumber</div>
                    <div class="sk-stat-value">{{ $transaksi->user?->name ?? 'Online' }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="sk-stat sk-stat-amber" data-aos="fade-up" data-aos-delay="120">
                <span class="sk-stat-icon"><i class="bi bi-bag-check"></i></span>
                <div>
                    <div class="sk-stat-label">Jumlah Item</div>
                    <div class="sk-stat-value">{{ number_format($jumlahItem, 0, ',', '.') }} unit</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="sk-stat sk-stat-green" data-aos="fade-up" data-aos-delay="180">
                <span class="sk-stat-icon"><i class="bi bi-cash-stack"></i></span>
                <div>
                    <div class="sk-stat-label">Total Belanja</div>
                    <div class="sk-stat-value">Rp {{ number_format($transaksi->total, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-8">
            <div class="card" data-aos="fade-up">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-basket me-2"></i>Rincian Barang</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table sk-table align-middle w-100" id="tableDetailTransaksi">
                            <thead>
                                <tr>
                                    <th style="width: 50px;">No</th>
                                    <th>Barang</th>
                                    <th class="text-end">Harga</th>
                                    <th class="text-center">Jumlah</th>
                                    <th class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($transaksi->detailTransaksi as $i => $dt)
                                    <tr>
                                        <td class="text-muted">{{ $i + 1 }}</td>
                                        <td>
                                            <div class="fw-semibold">{{ $dt->barang?->nama_barang ?? '-' }}</div>
                                            <div class="text-muted small"><code>{{ $dt->barang?->kode_barang ?? '-' }}</code></div>
                                        </td>
                                        <td class="text-end" data-order="{{ $dt->harga_jual }}">
                                            Rp {{ number_format($dt->harga_jual, 0, ',', '.') }}
                                        </td>
                                        <td class="text-center" data-order="{{ $dt->jumlah }}">{{ $dt->jumlah }}</td>
                                        <td class="text-end fw-semibold" data-order="{{ $dt->subtotal }}">
                                            Rp {{ number_format($dt->subtotal, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card" data-aos="fade-up" data-aos-delay="80">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-wallet2 me-2"></i>Pembayaran</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Total</span>
                        <strong>Rp {{ number_format($transaksi->total, 0, ',', '.') }}</strong>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Bayar</span>
                        <strong>Rp {{ number_format($transaksi->bayar ?? 0, 0, ',', '.') }}</strong>
                    </div>
                    <div class="d-flex justify-content-between py-2">
                        <span class="text-muted">Kembalian</span>
                        <strong class="text-success">Rp {{ number_format($transaksi->kembalian ?? 0, 0, ',', '.') }}</strong>
                    </div>

                    <div class="mt-3 pt-3 border-top">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted small">Sumber</span>
                            @if ($transaksi->sumber === 'kasir')
                                <span class="badge rounded-pill badge-kasir">Kasir</span>
                            @else
                                <span class="badge rounded-pill badge-online">Online</span>
                            @endif
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted small">Waktu dibuat</span>
                            <span class="small">{{ $transaksi->created_at?->locale('id')->isoFormat('D MMM Y · HH:mm') }}</span>
                        </div>
                    </div>

                    <a href="{{ route('transaksi.cetak', $transaksi->no_transaksi) }}" target="_blank"
                       class="btn btn-primary w-100 mt-3">
                        <i class="bi bi-printer me-1"></i> Cetak Ulang Struk
                    </a>
                </div>
            </div>
        </div>
    </div>

    @include('layouts.partials.datatables-assets')
    @include('layouts.partials.datatables-scripts')

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                window.skDataTable('#tableDetailTransaksi', {
                    order: [],
                    pageLength: 25,
                    buttons: false,
                    title: 'Detail Transaksi - Smart Koperasi',
                });
            });
        </script>
    @endpush
@endsection
