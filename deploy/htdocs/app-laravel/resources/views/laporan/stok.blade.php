@extends('layouts.main')

@section('title', 'Laporan Stok - Smart Koperasi')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('laporan.index') }}">Laporan</a></li>
    <li class="breadcrumb-item active" aria-current="page">Stok</li>
@endsection

@section('content')
    <x-page-header
        icon="bi-box-seam"
        title="Laporan Stok"
        subtitle="Nilai persediaan berdasarkan harga beli dan harga jual."
    >
        <x-slot:actions>
            <a href="{{ route('laporan.index') }}" class="btn btn-light">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
            <a href="{{ route('laporan.export.stok-csv', request()->only('kategori_id')) }}" class="btn btn-success">
                <i class="bi bi-file-earmark-excel me-1"></i> Export CSV
            </a>
        </x-slot:actions>
    </x-page-header>

    <form method="GET" class="sk-toolbar">
        <div style="min-width: 220px;">
            <select name="kategori_id" class="form-select">
                <option value="">Semua Kategori</option>
                @foreach (\App\Models\Kategori::orderBy('nama_kategori')->get() as $k)
                    <option value="{{ $k->id }}" {{ (string) request('kategori_id') === (string) $k->id ? 'selected' : '' }}>
                        {{ $k->nama_kategori }}
                    </option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Filter</button>
        @if (request()->filled('kategori_id'))
            <a href="{{ route('laporan.stok') }}" class="btn btn-light"><i class="bi bi-x-circle me-1"></i> Reset</a>
        @endif
    </form>

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="sk-stat sk-stat-blue" data-aos="fade-up">
                <span class="sk-stat-icon"><i class="bi bi-cash-coin"></i></span>
                <div>
                    <div class="sk-stat-label">Total Nilai Beli</div>
                    <div class="sk-stat-value">Rp {{ number_format($totalNilaiBeli, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="sk-stat sk-stat-green" data-aos="fade-up" data-aos-delay="70">
                <span class="sk-stat-icon"><i class="bi bi-graph-up"></i></span>
                <div>
                    <div class="sk-stat-label">Total Nilai Jual</div>
                    <div class="sk-stat-value">Rp {{ number_format($totalNilaiJual, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="sk-stat sk-stat-violet" data-aos="fade-up" data-aos-delay="140">
                <span class="sk-stat-icon"><i class="bi bi-boxes"></i></span>
                <div>
                    <div class="sk-stat-label">Jumlah Barang</div>
                    <div class="sk-stat-value">{{ number_format($barangs->count(), 0, ',', '.') }} barang</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card" data-aos="fade-up">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table sk-table align-middle w-100" id="tableLaporanStok">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Barang</th>
                            <th>Kategori</th>
                            <th class="text-center">Stok</th>
                            <th class="text-end">Harga Beli</th>
                            <th class="text-end">Harga Jual</th>
                            <th class="text-end">Nilai Jual</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($barangs as $b)
                            @php
                                $badge = $b->stok <= 0 ? 'out' : ($b->stok <= $b->stok_minimum ? 'low' : 'ok');
                            @endphp
                            <tr>
                                <td><code>{{ $b->kode_barang }}</code></td>
                                <td class="fw-semibold">{{ $b->nama_barang }}</td>
                                <td class="text-muted">{{ $b->kategori?->nama_kategori ?? '-' }}</td>
                                <td class="text-center" data-order="{{ $b->stok }}">
                                    <span class="stock-badge {{ $badge }}">{{ number_format($b->stok, 0, ',', '.') }}</span>
                                </td>
                                <td class="text-end" data-order="{{ $b->harga_beli }}">
                                    Rp {{ number_format($b->harga_beli, 0, ',', '.') }}
                                </td>
                                <td class="text-end" data-order="{{ $b->harga_jual }}">
                                    Rp {{ number_format($b->harga_jual, 0, ',', '.') }}
                                </td>
                                <td class="text-end fw-semibold" data-order="{{ $b->harga_jual * $b->stok }}">
                                    Rp {{ number_format($b->harga_jual * $b->stok, 0, ',', '.') }}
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
                window.skDataTable('#tableLaporanStok', {
                    order: [[1, 'asc']],
                    pageLength: 25,
                    title: 'Laporan Stok - Smart Koperasi',
                });
            });
        </script>
    @endpush
@endsection
