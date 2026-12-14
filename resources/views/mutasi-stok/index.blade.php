@extends('layouts.main')

@section('title', 'Mutasi Stok - Smart Koperasi')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Mutasi Stok</li>
@endsection

@section('content')
    <x-page-header
        icon="bi-arrow-left-right"
        title="Riwayat Mutasi Stok"
        subtitle="Jejak setiap perubahan stok: masuk, keluar, dan penyesuaian."
    />

    <form method="GET" class="sk-toolbar">
        <div style="min-width: 200px;">
            <select name="barang_id" class="form-select">
                <option value="">Semua Barang</option>
                @foreach (\App\Models\Barang::orderBy('nama_barang')->get() as $b)
                    <option value="{{ $b->id }}" {{ (string) request('barang_id') === (string) $b->id ? 'selected' : '' }}>
                        {{ $b->nama_barang }}
                    </option>
                @endforeach
            </select>
        </div>
        <div style="min-width: 150px;">
            <select name="tipe" class="form-select">
                <option value="">Semua Tipe</option>
                <option value="masuk" {{ request('tipe') === 'masuk' ? 'selected' : '' }}>Masuk</option>
                <option value="keluar" {{ request('tipe') === 'keluar' ? 'selected' : '' }}>Keluar</option>
                <option value="penyesuaian" {{ request('tipe') === 'penyesuaian' ? 'selected' : '' }}>Penyesuaian</option>
            </select>
        </div>
        <div style="min-width: 160px;">
            <input type="date" name="tanggal_awal" class="form-control" value="{{ request('tanggal_awal') }}">
        </div>
        <div style="min-width: 160px;">
            <input type="date" name="tanggal_akhir" class="form-control" value="{{ request('tanggal_akhir') }}">
        </div>
        <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Filter</button>
        @if (request()->hasAny(['barang_id', 'tipe', 'tanggal_awal', 'tanggal_akhir']))
            <a href="{{ route('mutasi-stok.index') }}" class="btn btn-light"><i class="bi bi-x-circle me-1"></i> Reset</a>
        @endif
    </form>

    <div class="card" data-aos="fade-up">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table sk-table align-middle w-100" id="tableMutasi">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Barang</th>
                            <th class="text-center">Tipe</th>
                            <th class="text-center">Jumlah</th>
                            <th class="text-center">Stok Sebelum</th>
                            <th class="text-center">Stok Sesudah</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($mutasis as $m)
                            @php
                                $tipeClass = $m->tipe === 'masuk' ? 'text-bg-success' : ($m->tipe === 'keluar' ? 'text-bg-danger' : 'text-bg-warning');
                            @endphp
                            <tr>
                                <td data-order="{{ $m->created_at?->timestamp }}">
                                    <div class="fw-semibold">{{ $m->created_at?->locale('id')->isoFormat('D MMM Y') }}</div>
                                    <div class="text-muted small">{{ $m->created_at?->format('H:i') }} WIB</div>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $m->barang?->nama_barang ?? '-' }}</div>
                                    <div class="text-muted small"><code>{{ $m->barang?->kode_barang ?? '-' }}</code></div>
                                </td>
                                <td class="text-center">
                                    <span class="badge rounded-pill {{ $tipeClass }} text-capitalize">{{ $m->tipe }}</span>
                                </td>
                                <td class="text-center fw-semibold" data-order="{{ $m->jumlah }}">
                                    {{ number_format($m->jumlah, 0, ',', '.') }}
                                </td>
                                <td class="text-center text-muted">{{ number_format($m->stok_sebelum, 0, ',', '.') }}</td>
                                <td class="text-center fw-semibold">{{ number_format($m->stok_sesudah, 0, ',', '.') }}</td>
                                <td class="text-muted">{{ \Illuminate\Support\Str::limit($m->keterangan ?? '-', 60) }}</td>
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
                window.skDataTable('#tableMutasi', {
                    order: [[0, 'desc']],
                    pageLength: 25,
                    title: 'Mutasi Stok - Smart Koperasi',
                });
            });
        </script>
    @endpush
@endsection
