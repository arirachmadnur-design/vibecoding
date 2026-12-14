@extends('layouts.main')

@section('title', 'Riwayat Transaksi - Smart Koperasi')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Riwayat Transaksi</li>
@endsection

@section('content')
    <x-page-header
        icon="bi-receipt"
        title="Riwayat Transaksi"
        subtitle="{{ auth()->user()->role === 'admin' ? 'Seluruh transaksi kasir dan online.' : 'Transaksi milik Anda.' }}"
    >
        <x-slot:actions>
            <a href="{{ route('kasir.index') }}" class="btn btn-primary">
                <i class="bi bi-cart3 me-1"></i> Buka Kasir
            </a>
        </x-slot:actions>
    </x-page-header>

    <form method="GET" class="sk-toolbar">
        <div style="min-width: 160px;">
            <input type="date" name="tanggal_awal" class="form-control" value="{{ request('tanggal_awal') }}">
        </div>
        <div style="min-width: 160px;">
            <input type="date" name="tanggal_akhir" class="form-control" value="{{ request('tanggal_akhir') }}">
        </div>
        <div style="min-width: 160px;">
            <select name="sumber" class="form-select">
                <option value="">Semua Sumber</option>
                <option value="kasir" {{ request('sumber') === 'kasir' ? 'selected' : '' }}>Kasir</option>
                <option value="online" {{ request('sumber') === 'online' ? 'selected' : '' }}>Online</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Filter</button>
        @if (request()->hasAny(['tanggal_awal', 'tanggal_akhir', 'sumber']))
            <a href="{{ route('transaksi.index') }}" class="btn btn-light"><i class="bi bi-x-circle me-1"></i> Reset</a>
        @endif
    </form>

    <div class="card" data-aos="fade-up">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table sk-table align-middle w-100" id="tableTransaksi">
                    <thead>
                        <tr>
                            <th>No. Transaksi</th>
                            <th>Tanggal</th>
                            <th>Kasir</th>
                            <th class="text-center">Sumber</th>
                            <th class="text-end">Total</th>
                            <th class="text-end no-export" style="width: 110px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($transaksis as $t)
                            <tr>
                                <td class="fw-semibold">{{ $t->no_transaksi }}</td>
                                <td data-order="{{ $t->tanggal?->timestamp }}">
                                    <div class="fw-semibold">{{ $t->tanggal?->locale('id')->isoFormat('D MMM Y') }}</div>
                                    <div class="text-muted small">{{ $t->created_at?->format('H:i') }} WIB</div>
                                </td>
                                <td>{{ $t->user?->name ?? 'Online' }}</td>
                                <td class="text-center">
                                    @if ($t->sumber === 'kasir')
                                        <span class="badge rounded-pill badge-kasir">Kasir</span>
                                    @else
                                        <span class="badge rounded-pill badge-online">Online</span>
                                    @endif
                                </td>
                                <td class="text-end fw-semibold" data-order="{{ $t->total }}">
                                    Rp {{ number_format($t->total, 0, ',', '.') }}
                                </td>
                                <td class="text-end">
                                    <span class="sk-actions">
                                        <a href="{{ route('transaksi.show', $t->no_transaksi) }}"
                                           class="sk-action sk-action-view" title="Detail transaksi"
                                           aria-label="Detail transaksi">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="{{ route('transaksi.cetak', $t->no_transaksi) }}" target="_blank"
                                           class="sk-action sk-action-print" title="Cetak struk"
                                           aria-label="Cetak struk">
                                            <i class="bi bi-printer"></i>
                                        </a>
                                    </span>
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
                window.skDataTable('#tableTransaksi', {
                    order: [[1, 'desc']],
                    pageLength: 25,
                    title: 'Riwayat Transaksi - Smart Koperasi',
                });
            });
        </script>
    @endpush
@endsection
