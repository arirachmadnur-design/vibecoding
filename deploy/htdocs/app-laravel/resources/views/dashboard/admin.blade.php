@extends('layouts.main')

@section('title', 'Dashboard Admin - Smart Koperasi')

@push('styles')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css">
@endpush

@section('content')
@php
    $heroCards = [
        [
            'label' => 'Pendapatan Bulan Ini',
            'value' => $pendapatanBulanIni,
            'prefix' => 'Rp ',
            'perubahan' => $perubahan['pendapatan'],
            'icon' => 'bi-cash-stack',
            'class' => 'hero-green',
            'sub' => 'vs bulan lalu',
            'invert' => false,
        ],
        [
            'label' => 'Transaksi Bulan Ini',
            'value' => $transaksiBulanIni,
            'prefix' => '',
            'perubahan' => $perubahan['transaksi'],
            'icon' => 'bi-receipt',
            'class' => 'hero-blue',
            'sub' => 'vs bulan lalu',
            'invert' => false,
        ],
        [
            'label' => 'Barang Terjual',
            'value' => $barangTerjualBulanIni,
            'prefix' => '',
            'suffix' => ' unit',
            'perubahan' => $perubahan['barang'],
            'icon' => 'bi-box-seam',
            'class' => 'hero-violet',
            'sub' => 'vs bulan lalu',
            'invert' => false,
        ],
        [
            'label' => 'Checkout Gagal',
            'value' => $gagalBulanIni,
            'prefix' => '',
            'perubahan' => $perubahan['gagal'],
            'icon' => 'bi-shield-exclamation',
            'class' => 'hero-red',
            'sub' => 'vs bulan lalu',
            'invert' => true,
        ],
    ];
@endphp

<div class="dash-head" data-aos="fade-down">
    <div>
        <h2>Dashboard Admin</h2>
        <p>Ringkasan performa koperasi · {{ \Carbon\Carbon::now()->locale('id')->isoFormat('dddd, D MMMM Y') }}</p>
    </div>
    <div class="dash-head-actions">
        <label class="dash-year-filter" for="tahunFilter">
            <i class="bi bi-calendar3"></i>
            <span>Tahun</span>
            <select id="tahunFilter">
                @foreach ($tahunTersedia as $tahun)
                    <option value="{{ $tahun }}" {{ $tahun === $tahunAktif ? 'selected' : '' }}>{{ $tahun }}</option>
                @endforeach
            </select>
        </label>
        <a href="{{ route('laporan.index') }}" class="btn btn-primary btn-sm rounded-pill px-3">
            <i class="bi bi-file-earmark-bar-graph me-1"></i> Laporan
        </a>
    </div>
</div>

{{-- Kartu statistik utama --}}
<div class="row g-3 mb-3">
    @foreach ($heroCards as $i => $card)
        @php
            $naik = $card['perubahan'] >= 0;
            $baik = $card['invert'] ? ! $naik : $naik;
        @endphp
        <div class="col-sm-6 col-xl-3">
            <div class="dash-hero {{ $card['class'] }}" data-aos="fade-up" data-aos-delay="{{ 80 + ($i * 70) }}">
                <span class="dash-hero-glow" aria-hidden="true"></span>
                <div class="dash-hero-top">
                    <span class="dash-hero-label">{{ $card['label'] }}</span>
                    <span class="dash-hero-icon"><i class="bi {{ $card['icon'] }}"></i></span>
                </div>
                <div class="dash-hero-value"
                     data-count="{{ $card['value'] }}"
                     data-prefix="{{ $card['prefix'] ?? '' }}"
                     data-suffix="{{ $card['suffix'] ?? '' }}">0</div>
                <div class="dash-hero-compare">
                    <span class="dash-compare-pill {{ $baik ? 'good' : 'bad' }}">
                        <i class="bi {{ $naik ? 'bi-arrow-up-right' : 'bi-arrow-down-right' }}"></i>
                        {{ number_format(abs($card['perubahan']), 1, ',', '.') }}%
                    </span>
                    <span>{{ $card['sub'] }}</span>
                </div>
            </div>
        </div>
    @endforeach
</div>

{{-- Ringkasan stok & hari ini --}}
<div class="row g-3 mb-3">
    <div class="col-6 col-md-4 col-xl">
        <div class="dash-mini" data-aos="fade-up">
            <span class="dash-mini-icon mini-blue"><i class="bi bi-boxes"></i></span>
            <div>
                <div class="dash-mini-label">Jenis Barang Aktif</div>
                <div class="dash-mini-value" data-count="{{ $totalBarang }}">0</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl">
        <div class="dash-mini" data-aos="fade-up" data-aos-delay="60">
            <span class="dash-mini-icon mini-green"><i class="bi bi-inboxes"></i></span>
            <div>
                <div class="dash-mini-label">Total Stok</div>
                <div class="dash-mini-value" data-count="{{ $totalStok }}">0</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl">
        <div class="dash-mini" data-aos="fade-up" data-aos-delay="120">
            <span class="dash-mini-icon mini-amber"><i class="bi bi-exclamation-triangle"></i></span>
            <div>
                <div class="dash-mini-label">Stok Menipis</div>
                <div class="dash-mini-value" data-count="{{ $stokMenipis }}">0</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl">
        <div class="dash-mini" data-aos="fade-up" data-aos-delay="180">
            <span class="dash-mini-icon mini-violet"><i class="bi bi-receipt-cutoff"></i></span>
            <div>
                <div class="dash-mini-label">Transaksi Hari Ini</div>
                <div class="dash-mini-value" data-count="{{ $transaksiHariIni }}">0</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl">
        <div class="dash-mini" data-aos="fade-up" data-aos-delay="240">
            <span class="dash-mini-icon mini-cyan"><i class="bi bi-calendar-check"></i></span>
            <div>
                <div class="dash-mini-label">Pendapatan Hari Ini</div>
                <div class="dash-mini-value" data-count="{{ $pendapatanHariIni }}" data-prefix="Rp ">Rp 0</div>
            </div>
        </div>
    </div>
</div>

{{-- Line chart + donut kategori --}}
<div class="row g-3 mb-3">
    <div class="col-xl-8">
        <div class="card dash-card h-100" data-aos="fade-up">
            <div class="card-body">
                <div class="dash-card-head">
                    <div>
                        <h5 class="dash-card-title">Tren Pendapatan Bulanan</h5>
                        <p class="dash-card-sub">Perbandingan tahun terpilih dengan tahun sebelumnya</p>
                    </div>
                    <span class="dash-soft-badge" id="lineBadge">{{ $chart['tahun'] }} vs {{ $chart['tahunSebelumnya'] }}</span>
                </div>
                <div class="dash-chart" style="height: 320px;">
                    <canvas id="chartLine" aria-label="Grafik tren pendapatan" role="img"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card dash-card h-100" data-aos="fade-up" data-aos-delay="80">
            <div class="card-body">
                <div class="dash-card-head">
                    <div>
                        <h5 class="dash-card-title">Penjualan per Kategori</h5>
                        <p class="dash-card-sub">Kontribusi pendapatan tahun <span id="kategoriTahunLabel">{{ $chart['tahun'] }}</span></p>
                    </div>
                </div>
                <div class="dash-chart" style="height: 320px;">
                    <canvas id="chartKategori" aria-label="Grafik penjualan per kategori" role="img"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Bar per tahun + pie top 5 + kasir vs online --}}
<div class="row g-3 mb-3">
    <div class="col-md-6 col-xl-4">
        <div class="card dash-card h-100" data-aos="fade-up">
            <div class="card-body">
                <div class="dash-card-head">
                    <div>
                        <h5 class="dash-card-title">Pendapatan per Tahun</h5>
                        <p class="dash-card-sub">5 tahun terakhir</p>
                    </div>
                </div>
                <div class="dash-chart" style="height: 260px;">
                    <canvas id="chartBar" aria-label="Grafik pendapatan per tahun" role="img"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-4">
        <div class="card dash-card h-100" data-aos="fade-up" data-aos-delay="70">
            <div class="card-body">
                <div class="dash-card-head">
                    <div>
                        <h5 class="dash-card-title">Top 5 Barang</h5>
                        <p class="dash-card-sub">Berdasarkan jumlah terjual</p>
                    </div>
                </div>
                <div class="dash-chart" style="height: 260px;">
                    <canvas id="chartPie" aria-label="Grafik top 5 barang" role="img"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card dash-card h-100" data-aos="fade-up" data-aos-delay="140">
            <div class="card-body">
                <div class="dash-card-head">
                    <div>
                        <h5 class="dash-card-title">Kasir vs Online</h5>
                        <p class="dash-card-sub">Jumlah transaksi bulan ini</p>
                    </div>
                </div>
                <div class="dash-legend mb-2">
                    <span><span class="dot dot-kasir"></span>Kasir <strong>{{ $kasirCount }}</strong></span>
                    <span><span class="dot dot-online"></span>Online <strong>{{ $onlineCount }}</strong></span>
                </div>
                <div class="dash-chart" style="height: 170px;">
                    <canvas id="chartSumber" aria-label="Grafik kasir vs online" role="img"></canvas>
                </div>
                <div class="dash-sumber-totals">
                    <div><span>Kasir</span><strong>Rp {{ number_format($kasirTotal, 0, ',', '.') }}</strong></div>
                    <div><span>Online</span><strong>Rp {{ number_format($onlineTotal, 0, ',', '.') }}</strong></div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Kasir terbaik + tabel barang terlaris --}}
<div class="row g-3 mb-3">
    <div class="col-xl-4">
        <div class="card dash-card h-100" data-aos="fade-up">
            <div class="card-body d-flex flex-column">
                <div class="dash-card-head">
                    <div>
                        <h5 class="dash-card-title">Kasir Terbaik</h5>
                        <p class="dash-card-sub">Bulan ini</p>
                    </div>
                    <span class="dash-soft-badge dash-soft-amber"><i class="bi bi-award"></i> Top</span>
                </div>
                @if ($kasirTerbaik)
                    <div class="best-cashier">
                        <span class="best-cashier-avatar">{{ strtoupper(mb_substr($kasirTerbaik->name, 0, 1)) }}</span>
                        <div>
                            <div class="best-cashier-name">
                                {{ $kasirTerbaik->name }}
                                <i class="bi bi-award-fill text-warning"></i>
                            </div>
                            <div class="best-cashier-meta">{{ number_format($kasirTerbaik->total_transaksi, 0, ',', '.') }} transaksi</div>
                        </div>
                    </div>
                    <div class="mt-auto">
                        <div class="best-cashier-revenue">Rp {{ number_format($kasirTerbaik->total_pendapatan, 0, ',', '.') }}</div>
                        <div class="best-cashier-foot">Total pendapatan bulan ini</div>
                    </div>
                @else
                    <div class="dash-empty flex-grow-1">
                        <i class="bi bi-person-badge"></i>
                        <span>Belum ada transaksi kasir bulan ini.</span>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-xl-8">
        <div class="card dash-card h-100" data-aos="fade-up" data-aos-delay="80">
            <div class="card-body">
                <div class="dash-card-head flex-wrap gap-2">
                    <div>
                        <h5 class="dash-card-title">Barang Terlaris</h5>
                        <p class="dash-card-sub">Tahun <span id="topTahunLabel">{{ $chart['tahun'] }}</span> · klik judul kolom untuk mengurutkan</p>
                    </div>
                    <div class="input-group input-group-sm dash-search">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" id="topSearch" class="form-control" placeholder="Cari barang...">
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table dash-table align-middle mb-0" id="topTable">
                        <thead>
                            <tr>
                                <th data-sort="nama_barang" class="sortable">
                                    Barang <i class="bi bi-arrow-down-up"></i>
                                </th>
                                <th data-sort="total_terjual" class="sortable text-end">
                                    Terjual <i class="bi bi-arrow-down-up"></i>
                                </th>
                                <th data-sort="total_pendapatan" class="sortable text-end">
                                    Pendapatan <i class="bi bi-arrow-down-up"></i>
                                </th>
                            </tr>
                        </thead>
                        <tbody id="topBody"></tbody>
                    </table>
                </div>
                <div class="dash-pagination">
                    <span id="topInfo">&nbsp;</span>
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-secondary" id="topPrev" aria-label="Halaman sebelumnya">
                            <i class="bi bi-chevron-left"></i>
                        </button>
                        <button type="button" class="btn btn-outline-secondary" id="topNext" aria-label="Halaman berikutnya">
                            <i class="bi bi-chevron-right"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Tabel kategori + checkout gagal --}}
<div class="row g-3 mb-3">
    <div class="col-xl-7">
        <div class="card dash-card h-100" data-aos="fade-up">
            <div class="card-body">
                <div class="dash-card-head">
                    <div>
                        <h5 class="dash-card-title">Penjualan per Kategori</h5>
                        <p class="dash-card-sub">Rincian unit & pendapatan tahun <span id="kategoriTahunLabel2">{{ $chart['tahun'] }}</span></p>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table dash-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Kategori</th>
                                <th class="text-end">Pendapatan</th>
                                <th style="min-width: 140px;">Kontribusi</th>
                            </tr>
                        </thead>
                        <tbody id="kategoriBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-5">
        <div class="card dash-card dash-failed h-100" data-aos="fade-up" data-aos-delay="80">
            <div class="card-body d-flex flex-column">
                <div class="dash-card-head">
                    <div>
                        <h5 class="dash-card-title">Checkout Gagal Hari Ini</h5>
                        <p class="dash-card-sub">Transaksi di-rollback penuh</p>
                    </div>
                    <span class="failed-count">{{ $checkoutGagalHariIni }}</span>
                </div>

                @if ($logGagalTerbaru->isEmpty())
                    <div class="dash-empty flex-grow-1">
                        <i class="bi bi-shield-check"></i>
                        <span>Tidak ada checkout gagal. Semua transaksi aman.</span>
                    </div>
                @else
                    <div class="flex-grow-1">
                        @foreach ($logGagalTerbaru as $log)
                            <div class="failed-item">
                                <span class="failed-dot"></span>
                                <div>
                                    <div class="failed-title">
                                        {{ $log->user?->name ?? 'Tidak diketahui' }}
                                        <span class="text-muted">·</span>
                                        <span class="text-capitalize">{{ $log->sumber }}</span>
                                    </div>
                                    <div class="failed-reason">{{ \Illuminate\Support\Str::limit($log->alasan, 70) }}</div>
                                    <div class="failed-time">{{ $log->created_at?->diffForHumans() }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <a href="{{ route('log-checkout-gagal.index') }}" class="btn btn-sm btn-outline-danger w-100 mt-2">
                    <i class="bi bi-list-ul me-1"></i> Lihat semua log
                </a>
            </div>
        </div>
    </div>
</div>

{{-- Barang terbaru --}}
<div class="card dash-card mb-3" data-aos="fade-up">
    <div class="card-body">
        <div class="dash-card-head">
            <div>
                <h5 class="dash-card-title">Barang Terbaru</h5>
                <p class="dash-card-sub">Klik foto untuk memperbesar (lightbox)</p>
            </div>
            <a href="{{ route('barang.index') }}" class="btn btn-sm btn-light rounded-pill px-3">
                Semua Barang <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        <div class="row g-3">
            @forelse ($barangTerbaru as $barang)
                @php
                    $badge = $barang->is_jasa
                        ? 'ok'
                        : ($barang->stok <= 0 ? 'out' : ($barang->stok <= $barang->stok_minimum ? 'low' : 'ok'));
                @endphp
                <div class="col-6 col-lg-3">
                    <div class="latest-item">
                        <div class="latest-item-media">
                            @if ($barang->foto)
                                <a href="{{ \Storage::url($barang->foto) }}" class="glightbox"
                                   data-gallery="barang-terbaru" data-title="{{ $barang->nama_barang }}">
                                    <img src="{{ \Storage::url($barang->foto) }}" alt="{{ $barang->nama_barang }}" loading="lazy">
                                </a>
                            @else
                                <div class="latest-item-placeholder"><i class="bi {{ $barang->ikon_kategori }}"></i></div>
                            @endif
                        </div>
                        <div class="latest-item-body">
                            <div class="latest-item-name">{{ $barang->nama_barang }}</div>
                            <div class="latest-item-meta">{{ $barang->kategori?->nama_kategori ?? 'Tanpa kategori' }}</div>
                            <span class="stock-badge {{ $badge }}">
                                {{ $barang->is_jasa ? 'Jasa' : 'Stok '.number_format($barang->stok, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="dash-empty">
                        <i class="bi bi-box-seam"></i>
                        <span>Belum ada barang aktif.</span>
                    </div>
                </div>
            @endforelse
        </div>
    </div>
</div>

{{-- Transaksi terbaru --}}
<div class="card dash-card" data-aos="fade-up">
    <div class="card-body">
        <div class="dash-card-head">
            <div>
                <h5 class="dash-card-title">Transaksi Terbaru</h5>
                <p class="dash-card-sub">50 transaksi terakhir · Copy / Excel / PDF</p>
            </div>
            <a href="{{ route('transaksi.index') }}" class="btn btn-sm btn-light rounded-pill px-3">
                Lihat Semua <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        <div class="table-responsive">
            <table class="table dash-table align-middle w-100" id="tableTransaksi">
                <thead>
                    <tr>
                        <th>No. Transaksi</th>
                        <th>Tanggal</th>
                        <th>Kasir</th>
                        <th>Sumber</th>
                        <th class="text-end">Total</th>
                        <th class="text-end no-export">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($transaksiTerbaru as $transaksi)
                        <tr>
                            <td class="fw-semibold">{{ $transaksi->no_transaksi }}</td>
                            <td data-order="{{ $transaksi->tanggal->timestamp }}">
                                {{ $transaksi->tanggal->locale('id')->isoFormat('D MMM Y') }}
                            </td>
                            <td>{{ $transaksi->user?->name ?? 'Online' }}</td>
                            <td>
                                @if ($transaksi->sumber === 'kasir')
                                    <span class="badge badge-kasir">Kasir</span>
                                @else
                                    <span class="badge badge-online">Online</span>
                                @endif
                            </td>
                            <td class="text-end fw-semibold">Rp {{ number_format($transaksi->total, 0, ',', '.') }}</td>
                            <td class="text-end no-export">
                                <a href="{{ route('transaksi.show', $transaksi->no_transaksi) }}"
                                   class="btn btn-sm btn-light" title="Detail transaksi" data-bs-toggle="tooltip">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="https://code.jquery.com/jquery-3.7.1.min.js" defer></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js" defer></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js" defer></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js" defer></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js" defer></script>
    <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js" defer></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js" defer></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap5.min.js" defer></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js" defer></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js" defer></script>

    <script>
        (function () {
            const initial = @json($chart);
            const dataUrl = @json(route('dashboard.data'));
            const kasirCount = @json($kasirCount);
            const onlineCount = @json($onlineCount);
            const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const palette = ['#1E88E5', '#00D2D3', '#F700FF', '#7C3AED', '#12B76A', '#F59E0B', '#F04438', '#64748B'];

            const charts = {};

            const rupiah = (value) => 'Rp ' + Number(value || 0).toLocaleString('id-ID');

            const shortRupiah = (value) => {
                const n = Number(value || 0);
                if (n >= 1000000000) return (n / 1000000000).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' M';
                if (n >= 1000000) return (n / 1000000).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt';
                if (n >= 1000) return (n / 1000).toLocaleString('id-ID', { maximumFractionDigits: 0 }) + ' rb';
                return String(n);
            };

            const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
            }[char]));

            function destroyChart(key) {
                if (charts[key]) {
                    charts[key].destroy();
                    charts[key] = null;
                }
            }

            function buildLine(line, tahun) {
                const canvas = document.getElementById('chartLine');
                if (!canvas || !window.Chart) return;

                const ctx = canvas.getContext('2d');
                const gradient = ctx.createLinearGradient(0, 0, 0, 320);
                gradient.addColorStop(0, 'rgba(0, 210, 211, 0.30)');
                gradient.addColorStop(1, 'rgba(0, 210, 211, 0)');

                destroyChart('line');
                charts.line = new window.Chart(canvas, {
                    type: 'line',
                    data: {
                        labels: line.labels,
                        datasets: [
                            {
                                label: 'Tahun ' + tahun,
                                data: line.current,
                                borderColor: '#00D2D3',
                                backgroundColor: gradient,
                                fill: true,
                                tension: 0.35,
                                borderWidth: 3,
                                pointRadius: 3,
                                pointHoverRadius: 5,
                                pointBackgroundColor: '#00D2D3',
                                pointBorderColor: '#fff',
                                pointBorderWidth: 2,
                            },
                            {
                                label: 'Tahun ' + (tahun - 1),
                                data: line.previous,
                                borderColor: '#B7C1D1',
                                borderDash: [6, 6],
                                fill: false,
                                tension: 0.35,
                                borderWidth: 2,
                                pointRadius: 0,
                                pointHoverRadius: 4,
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: {
                                position: 'top',
                                align: 'end',
                                labels: { usePointStyle: true, boxWidth: 8, padding: 16 },
                            },
                            tooltip: {
                                callbacks: {
                                    label: (context) => context.dataset.label + ': ' + rupiah(context.parsed.y),
                                },
                            },
                        },
                        scales: {
                            x: { grid: { display: false } },
                            y: {
                                beginAtZero: true,
                                ticks: { callback: (value) => shortRupiah(value) },
                                grid: { color: '#EEF1F6' },
                            },
                        },
                    },
                });
            }

            function buildBar(bar) {
                const canvas = document.getElementById('chartBar');
                if (!canvas || !window.Chart) return;

                destroyChart('bar');
                charts.bar = new window.Chart(canvas, {
                    type: 'bar',
                    data: {
                        labels: bar.labels,
                        datasets: [{
                            label: 'Pendapatan',
                            data: bar.totals,
                            backgroundColor: bar.labels.map((_, index) => (
                                index === bar.labels.length - 1 ? '#1E88E5' : 'rgba(30, 136, 229, 0.35)'
                            )),
                            borderRadius: 8,
                            maxBarThickness: 42,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: (context) => rupiah(context.parsed.y),
                                },
                            },
                        },
                        scales: {
                            x: { grid: { display: false } },
                            y: {
                                beginAtZero: true,
                                ticks: { callback: (value) => shortRupiah(value) },
                                grid: { color: '#EEF1F6' },
                            },
                        },
                    },
                });
            }

            function buildPie(pie) {
                const canvas = document.getElementById('chartPie');
                if (!canvas || !window.Chart) return;

                destroyChart('pie');
                charts.pie = new window.Chart(canvas, {
                    type: 'pie',
                    data: {
                        labels: pie.map((item) => item.nama_barang),
                        datasets: [{
                            data: pie.map((item) => item.total_terjual),
                            backgroundColor: palette,
                            borderWidth: 0,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: { usePointStyle: true, boxWidth: 10, padding: 12, font: { size: 10 } },
                            },
                            tooltip: {
                                callbacks: {
                                    label: (context) => context.label + ': ' + context.parsed + ' unit',
                                },
                            },
                        },
                    },
                });
            }

            function buildKategori(kategori) {
                const canvas = document.getElementById('chartKategori');
                if (!canvas || !window.Chart) return;

                destroyChart('kategori');
                charts.kategori = new window.Chart(canvas, {
                    type: 'doughnut',
                    data: {
                        labels: kategori.map((item) => item.nama_kategori),
                        datasets: [{
                            data: kategori.map((item) => item.total_pendapatan),
                            backgroundColor: palette,
                            borderWidth: 0,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '62%',
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: { usePointStyle: true, boxWidth: 10, padding: 12, font: { size: 10 } },
                            },
                            tooltip: {
                                callbacks: {
                                    label: (context) => context.label + ': ' + rupiah(context.parsed),
                                },
                            },
                        },
                    },
                });
            }

            function buildSumber() {
                const canvas = document.getElementById('chartSumber');
                if (!canvas || !window.Chart) return;

                destroyChart('sumber');
                charts.sumber = new window.Chart(canvas, {
                    type: 'doughnut',
                    data: {
                        labels: ['Kasir', 'Online'],
                        datasets: [{
                            data: [kasirCount, onlineCount],
                            backgroundColor: ['#1E88E5', '#F700FF'],
                            borderWidth: 0,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '68%',
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: (context) => context.label + ': ' + context.parsed + ' transaksi',
                                },
                            },
                        },
                    },
                });
            }

            // ---- Count-up ----
            function animateCount(element) {
                const target = Number(element.dataset.count || 0);
                const prefix = element.dataset.prefix || '';
                const suffix = element.dataset.suffix || '';
                const decimals = Number(element.dataset.decimals || 0);

                const format = (value) => prefix + value.toLocaleString('id-ID', {
                    minimumFractionDigits: decimals,
                    maximumFractionDigits: decimals,
                }) + suffix;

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

            // ---- Tabel barang terlaris (search, sort, pagination) ----
            const topState = {
                data: initial.topBarang || [],
                query: '',
                sortKey: 'total_terjual',
                sortDir: 'desc',
                page: 1,
                perPage: 5,
            };

            function topFiltered() {
                let rows = topState.data.slice();

                if (topState.query) {
                    const query = topState.query.toLowerCase();
                    rows = rows.filter((row) => (
                        row.nama_barang.toLowerCase().includes(query)
                        || row.kode_barang.toLowerCase().includes(query)
                    ));
                }

                rows.sort((a, b) => {
                    const left = a[topState.sortKey];
                    const right = b[topState.sortKey];

                    if (typeof left === 'string') {
                        return topState.sortDir === 'asc'
                            ? left.localeCompare(right)
                            : right.localeCompare(left);
                    }

                    return topState.sortDir === 'asc' ? left - right : right - left;
                });

                return rows;
            }

            function renderTop() {
                const body = document.getElementById('topBody');
                if (!body) return;

                const rows = topFiltered();
                const totalPages = Math.max(1, Math.ceil(rows.length / topState.perPage));

                if (topState.page > totalPages) topState.page = totalPages;

                const start = (topState.page - 1) * topState.perPage;
                const pageRows = rows.slice(start, start + topState.perPage);

                if (pageRows.length === 0) {
                    body.innerHTML = '<tr><td colspan="3"><div class="dash-empty"><i class="bi bi-inbox"></i><span>Tidak ada penjualan pada tahun ini.</span></div></td></tr>';
                } else {
                    body.innerHTML = pageRows.map((row, index) => {
                        const rank = start + index + 1;
                        const rankClass = rank === 1 ? 'top1' : (rank === 2 ? 'top2' : (rank === 3 ? 'top3' : ''));

                        return '<tr>'
                            + '<td><div class="d-flex align-items-center gap-2">'
                            + '<span class="rank-badge ' + rankClass + '">' + rank + '</span>'
                            + '<div><div class="fw-semibold">' + esc(row.nama_barang) + '</div>'
                            + '<div class="text-muted small">' + esc(row.kode_barang) + '</div></div>'
                            + '</div></td>'
                            + '<td class="text-end fw-semibold">' + Number(row.total_terjual).toLocaleString('id-ID') + '</td>'
                            + '<td class="text-end">' + rupiah(row.total_pendapatan) + '</td>'
                            + '</tr>';
                    }).join('');
                }

                const info = document.getElementById('topInfo');
                if (info) {
                    const from = rows.length === 0 ? 0 : start + 1;
                    const to = Math.min(start + topState.perPage, rows.length);
                    info.textContent = 'Menampilkan ' + from + '–' + to + ' dari ' + rows.length + ' barang';
                }

                const prev = document.getElementById('topPrev');
                const next = document.getElementById('topNext');
                if (prev) prev.disabled = topState.page <= 1;
                if (next) next.disabled = topState.page >= totalPages;

                document.querySelectorAll('#topTable th[data-sort]').forEach((th) => {
                    const active = th.dataset.sort === topState.sortKey;
                    th.classList.toggle('sorted', active);
                    const icon = th.querySelector('i');
                    if (icon) {
                        icon.className = 'bi ' + (active
                            ? (topState.sortDir === 'asc' ? 'bi-arrow-up' : 'bi-arrow-down')
                            : 'bi-arrow-down-up');
                    }
                });
            }

            // ---- Tabel kategori ----
            function renderKategori(rows) {
                const body = document.getElementById('kategoriBody');
                if (!body) return;

                if (!rows || rows.length === 0) {
                    body.innerHTML = '<tr><td colspan="3"><div class="dash-empty"><i class="bi bi-pie-chart"></i><span>Belum ada penjualan pada tahun ini.</span></div></td></tr>';
                    return;
                }

                body.innerHTML = rows.map((row) => (
                    '<tr>'
                    + '<td><div class="fw-semibold">' + esc(row.nama_kategori) + '</div>'
                    + '<div class="text-muted small">' + Number(row.total_terjual).toLocaleString('id-ID') + ' unit</div></td>'
                    + '<td class="text-end fw-semibold">' + rupiah(row.total_pendapatan) + '</td>'
                    + '<td><div class="d-flex align-items-center gap-2">'
                    + '<div class="progress dash-progress flex-grow-1"><div class="progress-bar" style="width:' + row.persen + '%"></div></div>'
                    + '<span class="small text-muted">' + row.persen + '%</span>'
                    + '</div></td>'
                    + '</tr>'
                )).join('');
            }

            // ---- Muat ulang data saat filter tahun berubah ----
            async function muatTahun(tahun) {
                const select = document.getElementById('tahunFilter');
                if (select) select.disabled = true;

                try {
                    const response = await fetch(dataUrl + '?tahun=' + encodeURIComponent(tahun), {
                        headers: { 'Accept': 'application/json' },
                    });

                    if (!response.ok) throw new Error('HTTP ' + response.status);

                    const data = await response.json();

                    topState.data = data.topBarang || [];
                    topState.page = 1;
                    renderTop();
                    renderKategori(data.kategori || []);
                    buildLine(data.line, data.tahun);
                    buildPie(data.pie || []);
                    buildKategori(data.kategori || []);
                    buildBar(data.bar);

                    const lineBadge = document.getElementById('lineBadge');
                    if (lineBadge) lineBadge.textContent = data.tahun + ' vs ' + data.tahunSebelumnya;

                    ['topTahunLabel', 'kategoriTahunLabel', 'kategoriTahunLabel2'].forEach((id) => {
                        const label = document.getElementById(id);
                        if (label) label.textContent = data.tahun;
                    });
                } catch (error) {
                    if (window.Swal) {
                        window.Swal.fire({
                            icon: 'error',
                            title: 'Gagal memuat data',
                            text: 'Data tahun ' + tahun + ' tidak dapat dimuat. Silakan coba lagi.',
                            confirmButtonColor: '#1E88E5',
                        });
                    }
                } finally {
                    if (select) select.disabled = false;
                }
            }

            document.addEventListener('DOMContentLoaded', function () {
                if (window.Chart) {
                    window.Chart.defaults.font.family = "'Poppins', system-ui, sans-serif";
                    window.Chart.defaults.color = '#7A869A';
                    if (reduceMotion) {
                        window.Chart.defaults.animation.duration = 0;
                    }
                }

                document.querySelectorAll('[data-count]').forEach(animateCount);

                buildLine(initial.line, initial.tahun);
                buildBar(initial.bar);
                buildPie(initial.pie || []);
                buildKategori(initial.kategori || []);
                buildSumber();

                renderTop();
                renderKategori(initial.kategori || []);

                const search = document.getElementById('topSearch');
                if (search) {
                    search.addEventListener('input', function () {
                        topState.query = this.value.trim();
                        topState.page = 1;
                        renderTop();
                    });
                }

                document.querySelectorAll('#topTable th[data-sort]').forEach((th) => {
                    th.addEventListener('click', function () {
                        const key = this.dataset.sort;
                        if (topState.sortKey === key) {
                            topState.sortDir = topState.sortDir === 'asc' ? 'desc' : 'asc';
                        } else {
                            topState.sortKey = key;
                            topState.sortDir = key === 'nama_barang' ? 'asc' : 'desc';
                        }
                        topState.page = 1;
                        renderTop();
                    });
                });

                const prev = document.getElementById('topPrev');
                const next = document.getElementById('topNext');
                if (prev) {
                    prev.addEventListener('click', function () {
                        if (topState.page > 1) {
                            topState.page -= 1;
                            renderTop();
                        }
                    });
                }
                if (next) {
                    next.addEventListener('click', function () {
                        const totalPages = Math.max(1, Math.ceil(topFiltered().length / topState.perPage));
                        if (topState.page < totalPages) {
                            topState.page += 1;
                            renderTop();
                        }
                    });
                }

                const tahunFilter = document.getElementById('tahunFilter');
                if (tahunFilter) {
                    tahunFilter.addEventListener('change', function () {
                        muatTahun(this.value);
                    });
                }

                // DataTables: transaksi terbaru + Copy / Excel / PDF
                if (window.jQuery && window.jQuery.fn && window.jQuery.fn.DataTable) {
                    window.jQuery('#tableTransaksi').DataTable({
                        dom: "<'row g-2 align-items-center mb-2'<'col-sm-auto'l><'col-sm-auto'B><'col-sm ms-auto'f>>t<'row g-2 align-items-center mt-2'<'col-sm-6'i><'col-sm-6'p>>",
                        order: [[1, 'desc']],
                        pageLength: 5,
                        lengthMenu: [5, 10, 25, 50],
                        buttons: [
                            {
                                extend: 'copy',
                                text: '<i class="bi bi-clipboard"></i> Copy',
                                className: 'btn btn-sm btn-outline-secondary',
                                exportOptions: { columns: ':not(.no-export)' },
                            },
                            {
                                extend: 'excelHtml5',
                                text: '<i class="bi bi-file-earmark-excel"></i> Excel',
                                className: 'btn btn-sm btn-outline-success',
                                title: 'Transaksi Terbaru - Smart Koperasi',
                                exportOptions: { columns: ':not(.no-export)' },
                            },
                            {
                                extend: 'pdfHtml5',
                                text: '<i class="bi bi-file-earmark-pdf"></i> PDF',
                                className: 'btn btn-sm btn-outline-danger',
                                title: 'Transaksi Terbaru - Smart Koperasi',
                                orientation: 'landscape',
                                pageSize: 'A4',
                                exportOptions: { columns: ':not(.no-export)' },
                            },
                        ],
                        language: {
                            search: 'Cari:',
                            lengthMenu: 'Tampilkan _MENU_ data',
                            info: 'Menampilkan _START_–_END_ dari _TOTAL_ transaksi',
                            infoEmpty: 'Tidak ada data',
                            zeroRecords: 'Transaksi tidak ditemukan',
                            paginate: { previous: '‹', next: '›' },
                        },
                    });

                    // Tooltip global ditangani oleh layout utama.
                }
            });
        })();
    </script>
@endpush
