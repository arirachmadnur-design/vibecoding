@php
    $tanggalNilai = old('tanggal', $tanggalDefault ?? now()->toDateString());
    $noFakturNilai = old('no_faktur_supplier', $noFakturDefault ?? null);
    $keteranganNilai = old('keterangan', $keteranganDefault ?? null);
    $isEdit = isset($noNota);
@endphp

@if ($errors->any())
    <div class="alert alert-danger">
        <div class="fw-semibold mb-1">
            <i class="bi bi-exclamation-triangle me-1"></i>Periksa kembali data berikut:
        </div>
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label">Tanggal</label>
        <input type="date" name="tanggal" class="form-control" value="{{ $tanggalNilai }}" required>
    </div>
    <div class="col-md-8">
        <label class="form-label">Supplier</label>
        <select name="supplier_id" id="supplierSelect" class="form-select">
            <option value="">Cari supplier...</option>
            @if ($supplierAwal)
                <option value="{{ $supplierAwal->id }}" selected>
                    {{ $supplierAwal->nama_supplier }}
                </option>
            @endif
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">No. Faktur Supplier</label>
        <input type="text" name="no_faktur_supplier" class="form-control"
               value="{{ $noFakturNilai }}" placeholder="Opsional" maxlength="255">
    </div>
    <div class="col-md-8">
        <label class="form-label">Keterangan</label>
        <input type="text" name="keterangan" class="form-control"
               value="{{ $keteranganNilai }}"
               placeholder="Opsional, misal: restock mingguan" maxlength="1000">
    </div>
</div>

<hr class="my-4">

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
    <div>
        <div class="fw-semibold"><i class="bi bi-boxes me-1"></i>Daftar Barang</div>
        <div class="small text-muted">Satu nota dapat berisi banyak barang.</div>
    </div>
    <button type="button" class="btn btn-sm btn-outline-primary" id="btnTambahBaris">
        <i class="bi bi-plus-circle me-1"></i> Tambah Baris
    </button>
</div>

<div id="itemsContainer">
    @forelse ($itemLama as $i => $item)
        @include('barang-masuk._item-row', [
            'index' => $i,
            'item' => $item,
            'barang' => $barangAwal->get((int) ($item['barang_id'] ?? 0)),
            'isEdit' => $isEdit,
        ])
    @empty
        @include('barang-masuk._item-row', [
            'index' => 0,
            'item' => [],
            'barang' => null,
            'isEdit' => $isEdit,
        ])
    @endforelse
</div>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 border-top pt-3 mt-3">
    <div class="text-muted small">
        Total jumlah: <strong id="bmTotalItem">0</strong> unit
    </div>
    <div class="fs-6">
        Total nilai: <strong id="bmTotalNilai" class="text-primary">Rp 0</strong>
    </div>
</div>
