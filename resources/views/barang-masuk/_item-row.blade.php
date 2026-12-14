@php
    $index = $index ?? '__INDEX__';
    $item = $item ?? [];
    $barang = $barang ?? null;
    $isEdit = $isEdit ?? false;
    $jumlah = max(1, (int) ($item['jumlah'] ?? 1));
    $hargaBeli = array_key_exists('harga_beli', $item)
        ? max(0, (int) $item['harga_beli'])
        : (int) ($barang?->harga_beli ?? 0);
    $subtotal = $jumlah * $hargaBeli;
    $fotoUrl = $barang?->foto_url;
    $fotoError = $errors->first('items.'.$index.'.foto');
    $hapusFoto = ! empty($item['hapus_foto']);
    $previewUrl = $hapusFoto ? null : $fotoUrl;
@endphp

<div class="bm-item-row border rounded-3 p-2 p-lg-3 mb-2">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-lg-4">
            <label class="form-label small text-muted mb-1">Barang</label>
            <select class="form-select barang-select" name="items[{{ $index }}][barang_id]">
                <option value="">Cari nama atau kode barang...</option>
                @if ($barang)
                    <option value="{{ $barang->id }}" selected>
                        {{ $barang->kode_barang }} - {{ $barang->nama_barang }}
                    </option>
                @endif
            </select>
            <div class="small text-muted mt-1 item-info">
                @if ($barang)
                    Stok saat ini: <strong>{{ number_format($barang->stok, 0, ',', '.') }}</strong>
                    {{ $barang->satuan }}
                @else
                    Pilih barang untuk melihat stok saat ini.
                @endif
            </div>
        </div>

        <div class="col-12 col-lg-2">
            <label class="form-label small text-muted mb-1">Foto Barang</label>
            <div class="bm-photo" data-photo-row
                 data-current-foto="{{ $fotoUrl }}"
                 data-current-ikon="{{ $barang?->ikon_kategori ?? 'bi-box' }}">
                <div class="bm-photo-frame">
                    <a href="{{ $previewUrl ?: '#' }}" class="bm-photo-link {{ $previewUrl ? '' : 'd-none' }}"
                       data-photo-link data-title="Foto {{ $barang?->nama_barang ?? 'barang' }}">
                        <img src="{{ $previewUrl ?: '' }}" alt="Foto {{ $barang?->nama_barang ?? 'barang' }}"
                             class="bm-photo-img" data-photo-preview>
                    </a>
                    <span class="bm-photo-placeholder {{ $previewUrl ? 'd-none' : '' }}" data-photo-placeholder>
                        <i class="bi {{ $barang?->ikon_kategori ?? 'bi-box' }}"></i>
                    </span>
                </div>

                <label class="btn btn-sm btn-outline-secondary w-100 mb-0">
                    <i class="bi bi-camera"></i>
                    <span data-photo-label>{{ $previewUrl ? 'Ganti Foto' : 'Pilih Foto' }}</span>
                    <input type="file" name="items[{{ $index }}][foto]"
                           class="d-none item-foto" accept="image/jpeg,image/png,image/webp"
                           data-photo-input>
                </label>

                @if ($isEdit)
                    <label class="form-check form-check-sm mb-0 {{ $fotoUrl ? '' : 'd-none' }}" data-photo-remove-wrap>
                        <input class="form-check-input item-hapus-foto" type="checkbox"
                               name="items[{{ $index }}][hapus_foto]" value="1" @checked($hapusFoto)>
                        <span class="form-check-label small">Hapus foto</span>
                    </label>
                @endif

                <div class="small text-danger {{ $fotoError ? '' : 'd-none' }}" data-photo-error>
                    {{ $fotoError }}
                </div>
            </div>
        </div>

        <div class="col-4 col-lg-1">
            <label class="form-label small text-muted mb-1">Jumlah</label>
            <div class="input-group">
                <input type="number" name="items[{{ $index }}][jumlah]"
                       class="form-control item-jumlah" min="1" step="1"
                       value="{{ $jumlah }}" required>
                <span class="input-group-text item-satuan">{{ $barang?->satuan ?? '-' }}</span>
            </div>
        </div>

        <div class="col-4 col-lg-2">
            <label class="form-label small text-muted mb-1">Harga Beli</label>
            <input type="number" name="items[{{ $index }}][harga_beli]"
                   class="form-control item-harga" min="0" step="1"
                   value="{{ $hargaBeli }}" required>
        </div>

        <div class="col-4 col-lg-2">
            <label class="form-label small text-muted mb-1">Subtotal</label>
            <input type="text" class="form-control item-subtotal"
                   value="Rp {{ number_format($subtotal, 0, ',', '.') }}" readonly tabindex="-1">
        </div>

        <div class="col-12 col-lg-1 d-grid">
            <button type="button" class="btn btn-outline-danger btn-hapus-baris"
                    title="Hapus baris" aria-label="Hapus baris">
                <i class="bi bi-trash"></i>
            </button>
        </div>
    </div>
</div>
