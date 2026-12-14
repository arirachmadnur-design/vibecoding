@extends('layouts.main')

@section('title', 'Dashboard Kasir - Smart Koperasi')

@section('content')
<div class="dash-head" data-aos="fade-down">
    <div>
        <h2>Dashboard Kasir</h2>
        <p>Halo, {{ Auth::user()->name }} · {{ \Carbon\Carbon::now()->locale('id')->isoFormat('dddd, D MMMM Y') }}</p>
    </div>
    <div class="dash-head-actions">
        <a href="{{ route('transaksi.index') }}" class="btn btn-light btn-sm rounded-pill px-3">
            <i class="bi bi-clock-history me-1"></i> Riwayat
        </a>
        <a href="{{ route('kasir.index') }}" class="btn btn-primary btn-sm rounded-pill px-3">
            <i class="bi bi-cart3 me-1"></i> Buka Kasir
        </a>
    </div>
</div>

{{-- Statistik hari ini --}}
<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="dash-hero hero-blue" data-aos="fade-up">
            <span class="dash-hero-glow" aria-hidden="true"></span>
            <div class="dash-hero-top">
                <span class="dash-hero-label">Transaksi Hari Ini</span>
                <span class="dash-hero-icon"><i class="bi bi-receipt"></i></span>
            </div>
            <div class="dash-hero-value" data-count="{{ $transaksiHariIni }}">0</div>
            <div class="dash-hero-compare">
                <i class="bi bi-clock"></i>
                <span>Transaksi milik Anda</span>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="dash-hero hero-green" data-aos="fade-up" data-aos-delay="70">
            <span class="dash-hero-glow" aria-hidden="true"></span>
            <div class="dash-hero-top">
                <span class="dash-hero-label">Penjualan Hari Ini</span>
                <span class="dash-hero-icon"><i class="bi bi-cash-stack"></i></span>
            </div>
            <div class="dash-hero-value" data-count="{{ $pendapatanHariIni }}" data-prefix="Rp ">Rp 0</div>
            <div class="dash-hero-compare">
                <i class="bi bi-graph-up-arrow"></i>
                <span>Total pendapatan Anda</span>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="dash-hero hero-violet" data-aos="fade-up" data-aos-delay="140">
            <span class="dash-hero-glow" aria-hidden="true"></span>
            <div class="dash-hero-top">
                <span class="dash-hero-label">Barang Terjual</span>
                <span class="dash-hero-icon"><i class="bi bi-box-seam"></i></span>
            </div>
            <div class="dash-hero-value" data-count="{{ $barangTerjualHariIni }}" data-suffix=" unit">0</div>
            <div class="dash-hero-compare">
                <i class="bi bi-bag-check"></i>
                <span>Unit terjual hari ini</span>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    {{-- CTA Buka Kasir --}}
    <div class="col-xl-5">
        <div class="kasir-cta h-100" data-aos="fade-up">
            <span class="kasir-cta-glow" aria-hidden="true"></span>
            <span class="kasir-cta-icon"><i class="bi bi-cart-check"></i></span>
            <h3>Siap melayani?</h3>
            <p>Buka layar kasir untuk mulai memindai barang, menghitung total, dan mencetak struk.</p>
            <a href="{{ route('kasir.index') }}" class="btn kasir-cta-btn">
                <i class="bi bi-cart3 me-2"></i> Buka Kasir
            </a>
            <div class="kasir-cta-foot">
                <span><i class="bi bi-shield-check me-1"></i>Stok diperbarui otomatis</span>
            </div>
        </div>
    </div>

    {{-- 5 transaksi terakhir --}}
    <div class="col-xl-7">
        <div class="card dash-card h-100" data-aos="fade-up" data-aos-delay="80">
            <div class="card-body d-flex flex-column">
                <div class="dash-card-head">
                    <div>
                        <h5 class="dash-card-title">5 Transaksi Terakhir</h5>
                        <p class="dash-card-sub">Transaksi terbaru milik Anda</p>
                    </div>
                    <a href="{{ route('transaksi.index') }}" class="btn btn-sm btn-light rounded-pill px-3">
                        Lihat semua
                    </a>
                </div>

                @if ($transaksiTerakhir->isEmpty())
                    <div class="dash-empty flex-grow-1">
                        <i class="bi bi-receipt"></i>
                        <span>Belum ada transaksi. Mulai dari tombol Buka Kasir.</span>
                    </div>
                @else
                    <div class="table-responsive flex-grow-1">
                        <table class="table dash-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>No. Transaksi</th>
                                    <th>Tanggal</th>
                                    <th class="text-end">Total</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($transaksiTerakhir as $transaksi)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold">{{ $transaksi->no_transaksi }}</div>
                                            <div class="text-muted small text-capitalize">{{ $transaksi->sumber }}</div>
                                        </td>
                                        <td data-order="{{ $transaksi->tanggal->timestamp }}">
                                            {{ $transaksi->tanggal->locale('id')->isoFormat('D MMM Y') }}
                                        </td>
                                        <td class="text-end fw-semibold">
                                            Rp {{ number_format($transaksi->total, 0, ',', '.') }}
                                        </td>
                                        <td class="text-end">
                                            <a href="{{ route('transaksi.show', $transaksi->no_transaksi) }}"
                                               class="btn btn-sm btn-light" title="Detail transaksi">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        function animateCount(element) {
            const target = Number(element.dataset.count || 0);
            const prefix = element.dataset.prefix || '';
            const suffix = element.dataset.suffix || '';

            const format = (value) => prefix + Math.round(value).toLocaleString('id-ID') + suffix;

            if (reduceMotion || target === 0) {
                element.textContent = format(target);
                return;
            }

            const start = performance.now();
            const duration = 900;

            function step(now) {
                const progress = Math.min((now - start) / duration, 1);
                const eased = 1 - Math.pow(1 - progress, 3);
                element.textContent = format(target * eased);
                if (progress < 1) {
                    requestAnimationFrame(step);
                } else {
                    element.textContent = format(target);
                }
            }

            requestAnimationFrame(step);
        }

        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('[data-count]').forEach(animateCount);
        });
    })();
</script>
@endpush
