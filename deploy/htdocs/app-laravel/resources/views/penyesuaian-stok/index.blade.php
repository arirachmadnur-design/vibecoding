@extends('layouts.main')

@section('title', 'Penyesuaian Stok - Smart Koperasi')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Penyesuaian Stok</li>
@endsection

@section('content')
    <x-page-header
        icon="bi-arrow-repeat"
        title="Penyesuaian Stok"
        subtitle="Catat hasil stok opname. Selisih stok tersimpan sebagai mutasi penyesuaian."
    />

    <div class="row g-3">
        <div class="col-xl-5">
            <div class="card sk-form-card" data-aos="fade-right">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-clipboard-check me-2"></i>Form Penyesuaian</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('penyesuaian-stok.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Pilih Barang</label>
                            <select name="barang_id" class="form-select" required>
                                <option value="">-- Pilih Barang --</option>
                                @foreach ($barangs as $b)
                                    <option value="{{ $b->id }}">
                                        {{ $b->kode_barang }} - {{ $b->nama_barang }} (Stok: {{ $b->stok }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Stok Baru (Hasil Stock Opname)</label>
                            <input type="number" name="stok_baru" class="form-control" min="0" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Alasan Penyesuaian</label>
                            <textarea name="alasan" class="form-control" rows="3" required
                                      placeholder="Contoh: Stock opname bulanan"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary w-100"
                                data-confirm="Stok barang akan diubah sesuai hasil stock opname dan tercatat di mutasi stok."
                                data-confirm-button="Ya, simpan">
                            <i class="bi bi-check2-circle me-1"></i> Simpan Penyesuaian
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-7">
            <div class="card" data-aos="fade-left">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h5 class="mb-0"><i class="bi bi-boxes me-2"></i>Daftar Stok Saat Ini</h5>
                    <span class="badge rounded-pill text-bg-light">{{ $barangs->count() }} barang aktif</span>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table sk-table align-middle w-100" id="tableStokPenyesuaian">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Nama</th>
                                    <th>Kategori</th>
                                    <th class="text-center">Stok</th>
                                    <th class="text-center">Min.</th>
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
                                            <span class="stock-badge {{ $badge }}">{{ $b->stok }}</span>
                                        </td>
                                        <td class="text-center text-muted">{{ $b->stok_minimum }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('layouts.partials.datatables-assets')
    @include('layouts.partials.datatables-scripts')

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                window.skDataTable('#tableStokPenyesuaian', {
                    order: [[1, 'asc']],
                    pageLength: 10,
                    title: 'Stok Saat Ini - Smart Koperasi',
                });
            });
        </script>
    @endpush
@endsection
