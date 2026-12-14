@extends('layouts.main')

@section('title', 'Edit Barang Masuk - Smart Koperasi')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('barang-masuk.index') }}">Barang Masuk</a></li>
    <li class="breadcrumb-item active" aria-current="page">Edit {{ $noNota }}</li>
@endsection

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
    <style>
        .bm-item-row .ts-wrapper .ts-control {
            min-height: calc(1.5em + 0.75rem + 2px);
        }
        .bm-item-row.border-danger {
            box-shadow: 0 0 0 0.2rem rgba(var(--bs-danger-rgb), 0.12);
        }
    </style>
@endpush

@section('content')
    <x-page-header
        icon="bi-pencil-square"
        title="Edit Nota {{ $noNota }}"
        subtitle="Perubahan jumlah akan mengoreksi stok dan tercatat di mutasi stok."
    >
        <x-slot:actions>
            <a href="{{ route('barang-masuk.index') }}" class="btn btn-light">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="card" data-aos="fade-up">
        <div class="card-body">
            <form action="{{ route('barang-masuk.update', $noNota) }}" method="POST" id="formBarangMasuk" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                @include('barang-masuk._form-fields')

                <div class="d-flex flex-wrap justify-content-end gap-2 border-top pt-3 mt-4">
                    <a href="{{ route('barang-masuk.index') }}" class="btn btn-light">Batal</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <template id="barangRowTemplate">
        @include('barang-masuk._item-row', [
            'index' => '__INDEX__',
            'item' => [],
            'barang' => null,
            'isEdit' => true,
        ])
    </template>

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js" defer></script>
        @include('barang-masuk._form-script')
    @endpush
@endsection
