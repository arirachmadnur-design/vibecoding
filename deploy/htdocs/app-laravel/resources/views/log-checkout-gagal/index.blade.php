@extends('layouts.main')

@section('title', 'Log Checkout Gagal - Smart Koperasi')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Log Checkout Gagal</li>
@endsection

@section('content')
    @php
        $totalLog = $logs->count();
        $kasirLog = $logs->where('sumber', 'kasir')->count();
        $onlineLog = $logs->where('sumber', 'online')->count();
    @endphp

    <x-page-header
        icon="bi-exclamation-triangle"
        title="Log Checkout Gagal"
        subtitle="Bukti bahwa checkout all-or-nothing berhasil di-rollback penuh."
    />

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="sk-stat sk-stat-red" data-aos="fade-up">
                <span class="sk-stat-icon"><i class="bi bi-shield-exclamation"></i></span>
                <div>
                    <div class="sk-stat-label">Total Checkout Gagal</div>
                    <div class="sk-stat-value">{{ number_format($totalLog, 0, ',', '.') }} percobaan</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="sk-stat sk-stat-blue" data-aos="fade-up" data-aos-delay="70">
                <span class="sk-stat-icon"><i class="bi bi-shop"></i></span>
                <div>
                    <div class="sk-stat-label">Dari Kasir</div>
                    <div class="sk-stat-value">{{ number_format($kasirLog, 0, ',', '.') }} percobaan</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="sk-stat sk-stat-violet" data-aos="fade-up" data-aos-delay="140">
                <span class="sk-stat-icon"><i class="bi bi-globe2"></i></span>
                <div>
                    <div class="sk-stat-label">Dari Online</div>
                    <div class="sk-stat-value">{{ number_format($onlineLog, 0, ',', '.') }} percobaan</div>
                </div>
            </div>
        </div>
    </div>

    <form method="GET" class="sk-toolbar">
        <div style="min-width: 180px;">
            <select name="sumber" class="form-select">
                <option value="">Semua Sumber</option>
                <option value="kasir" {{ request('sumber') === 'kasir' ? 'selected' : '' }}>Kasir</option>
                <option value="online" {{ request('sumber') === 'online' ? 'selected' : '' }}>Online</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Filter</button>
        @if (request()->filled('sumber'))
            <a href="{{ route('log-checkout-gagal.index') }}" class="btn btn-light"><i class="bi bi-x-circle me-1"></i> Reset</a>
        @endif
    </form>

    <div class="card" data-aos="fade-up">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table sk-table align-middle w-100" id="tableLogGagal">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>User</th>
                            <th class="text-center">Sumber</th>
                            <th>Alasan Gagal</th>
                            <th class="text-center no-export" style="width: 100px;">Payload</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td data-order="{{ $log->created_at?->timestamp }}">
                                    <div class="fw-semibold">{{ $log->created_at?->locale('id')->isoFormat('D MMM Y') }}</div>
                                    <div class="text-muted small">{{ $log->created_at?->format('H:i:s') }} WIB</div>
                                </td>
                                <td>{{ $log->user?->name ?? 'Tidak diketahui' }}</td>
                                <td class="text-center">
                                    @if ($log->sumber === 'kasir')
                                        <span class="badge rounded-pill badge-kasir">Kasir</span>
                                    @else
                                        <span class="badge rounded-pill badge-online">Online</span>
                                    @endif
                                </td>
                                <td class="text-muted">{{ \Illuminate\Support\Str::limit($log->alasan, 120) }}</td>
                                <td class="text-center">
                                    <button type="button" class="sk-action sk-action-view"
                                            data-bs-toggle="modal" data-bs-target="#payloadModal{{ $log->id }}"
                                            title="Lihat payload" aria-label="Lihat payload">
                                        <i class="bi bi-code-square"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @foreach ($logs as $log)
        <div class="modal fade" id="payloadModal{{ $log->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="bi bi-code-square me-2"></i>Payload Checkout Gagal
                            <span class="text-muted small ms-1">#{{ $log->id }}</span>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <div class="text-muted small mb-1">Alasan</div>
                            <div class="fw-semibold">{{ $log->alasan }}</div>
                        </div>
                        <div class="text-muted small mb-1">Isi Keranjang (payload)</div>
                        <pre class="sk-pre">{{ json_encode($log->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach

    @include('layouts.partials.datatables-assets')
    @include('layouts.partials.datatables-scripts')

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                window.skDataTable('#tableLogGagal', {
                    order: [[0, 'desc']],
                    pageLength: 25,
                    title: 'Log Checkout Gagal - Smart Koperasi',
                });
            });
        </script>
    @endpush
@endsection
