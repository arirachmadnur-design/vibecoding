@extends('layouts.main')

@section('title', 'Simulasi Online - Smart Koperasi')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Simulasi Online</li>
@endsection

@section('content')
    <x-page-header
        icon="bi-globe2"
        title="Simulasi Pembelian Online"
        subtitle="Uji skenario checkout online dan rollback stok saat kasir sedang bertransaksi."
    />

    <div class="alert alert-info border-0 d-flex gap-2" data-aos="fade-up">
        <i class="bi bi-info-circle-fill mt-1"></i>
        <div>
            <strong>Untuk demo presentasi.</strong>
            Pilih barang dan jumlah, lalu klik <em>Beli via Online</em>. Gunakan halaman ini di tab lain
            untuk menghabiskan stok saat kasir sedang checkout, lalu lihat log checkout gagal.
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-8">
            <div class="card sk-form-card" data-aos="fade-up">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h5 class="mb-0"><i class="bi bi-cart-plus me-2"></i>Keranjang Online</h5>
                    <span class="badge rounded-pill text-bg-light" id="onlineItemCount">1 item</span>
                </div>
                <div class="card-body">
                    <form id="onlineForm">
                        @csrf
                        <div id="items-container"></div>

                        <div class="d-flex flex-wrap gap-2 mt-2">
                            <button type="button" class="btn btn-outline-primary" id="btnAddItem">
                                <i class="bi bi-plus-lg me-1"></i> Tambah Item
                            </button>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-bag-check me-1"></i> Beli via Online
                            </button>
                        </div>

                        <div class="d-flex align-items-center justify-content-between mt-3 pt-3 border-top">
                            <span class="text-muted small">Estimasi total (dihitung ulang di server)</span>
                            <strong id="onlinePreviewTotal" class="fs-5">Rp 0</strong>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card" data-aos="fade-up" data-aos-delay="80">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-activity me-2"></i>Hasil</h5>
                </div>
                <div class="card-body">
                    <div id="result">
                        <div class="dash-empty">
                            <i class="bi bi-hourglass-split"></i>
                            <span>Hasil pembelian online akan tampil di sini.</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <template id="itemTemplate">
        <div class="row g-2 align-items-end item-row mb-2">
            <div class="col-md-7">
                <label class="form-label small text-muted">Barang</label>
                <select class="form-select item-barang" required>
                    <option value="">-- Pilih Barang --</option>
                    @foreach ($barangs as $b)
                        <option value="{{ $b->id }}" data-harga="{{ $b->harga_jual }}" data-stok="{{ $b->stok }}">
                            {{ $b->kode_barang }} - {{ $b->nama_barang }} (Stok: {{ $b->stok }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-5 col-md-3">
                <label class="form-label small text-muted">Jumlah</label>
                <input type="number" class="form-control item-jumlah" min="1" placeholder="0" required>
            </div>
            <div class="col-2 col-md-2">
                <button type="button" class="btn btn-outline-danger w-100 btn-remove" aria-label="Hapus item">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
        </div>
    </template>

    @push('scripts')
        <script>
            (function () {
                const form = document.getElementById('onlineForm');
                const container = document.getElementById('items-container');
                const template = document.getElementById('itemTemplate');
                const preview = document.getElementById('onlinePreviewTotal');
                const countBadge = document.getElementById('onlineItemCount');
                const result = document.getElementById('result');
                let itemCount = 0;

                const rupiah = (value) => 'Rp ' + Number(value || 0).toLocaleString('id-ID');

                function addItem() {
                    const fragment = template.content.cloneNode(true);
                    const row = fragment.querySelector('.item-row');
                    const select = fragment.querySelector('.item-barang');
                    const jumlah = fragment.querySelector('.item-jumlah');

                    select.name = 'items[' + itemCount + '][barang_id]';
                    jumlah.name = 'items[' + itemCount + '][jumlah]';
                    itemCount++;

                    container.appendChild(fragment);
                    updatePreview();
                }

                function removeItem(button) {
                    if (container.querySelectorAll('.item-row').length <= 1) {
                        return;
                    }
                    button.closest('.item-row').remove();
                    updatePreview();
                }

                function collectItems() {
                    const items = [];
                    container.querySelectorAll('.item-row').forEach(function (row) {
                        const select = row.querySelector('.item-barang');
                        const jumlah = parseInt(row.querySelector('.item-jumlah').value, 10) || 0;
                        if (select.value && jumlah > 0) {
                            items.push({
                                barang_id: parseInt(select.value, 10),
                                jumlah: jumlah,
                            });
                        }
                    });
                    return items;
                }

                function updatePreview() {
                    let total = 0;
                    let count = 0;

                    container.querySelectorAll('.item-row').forEach(function (row) {
                        const select = row.querySelector('.item-barang');
                        const jumlah = parseInt(row.querySelector('.item-jumlah').value, 10) || 0;
                        const harga = parseInt(select.selectedOptions[0]?.dataset.harga || 0, 10);

                        if (select.value && jumlah > 0) {
                            total += harga * jumlah;
                            count += 1;
                        }
                    });

                    preview.textContent = rupiah(total);
                    countBadge.textContent = count + ' item';
                }

                container.addEventListener('click', function (event) {
                    const remove = event.target.closest('.btn-remove');
                    if (remove) {
                        removeItem(remove);
                    }
                });

                container.addEventListener('change', updatePreview);
                container.addEventListener('input', updatePreview);

                document.getElementById('btnAddItem').addEventListener('click', addItem);

                form.addEventListener('submit', async function (event) {
                    event.preventDefault();

                    const items = collectItems();

                    if (items.length === 0) {
                        if (window.Swal) {
                            window.Swal.fire({
                                icon: 'warning',
                                title: 'Keranjang kosong',
                                text: 'Pilih minimal satu barang dan isi jumlahnya.',
                                confirmButtonColor: '#1E88E5',
                            });
                        }
                        return;
                    }

                    const submitBtn = form.querySelector('button[type="submit"]');
                    const original = submitBtn.innerHTML;
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memproses...';

                    try {
                        const response = await fetch('{{ route('simulasi-online.checkout') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            },
                            body: JSON.stringify({ items: items, metode_pembayaran: 'qr' }),
                        });

                        const data = await response.json();

                        if (response.ok && data.status === 'berhasil') {
                            const trx = data.data.no_transaksi;
                            result.innerHTML = '<div class="alert alert-success mb-0">'
                                + '<div class="fw-semibold mb-1"><i class="bi bi-check-circle me-1"></i>Pembelian online berhasil</div>'
                                + '<div class="small">No. Transaksi: <strong>' + trx + '</strong></div>'
                                + '</div>';

                            if (window.Swal) {
                                window.Swal.fire({
                                    icon: 'success',
                                    title: 'Pembelian berhasil',
                                    text: 'No. Transaksi: ' + trx,
                                    confirmButtonColor: '#1E88E5',
                                });
                            }

                            container.innerHTML = '';
                            itemCount = 0;
                            addItem();
                            updatePreview();
                        } else {
                            let detail = '<div class="alert alert-danger mb-0">'
                                + '<div class="fw-semibold mb-1"><i class="bi bi-x-circle me-1"></i>Pembelian gagal</div>'
                                + '<div class="small">' + (data.pesan || 'Terjadi kesalahan.') + '</div>';

                            if (data.barang_gagal && data.barang_gagal.length) {
                                detail += '<ul class="small mt-2 mb-0">';
                                data.barang_gagal.forEach(function (item) {
                                    detail += '<li><strong>' + item.nama_barang + '</strong> — diminta '
                                        + item.diminta + ', tersedia ' + item.tersedia + '</li>';
                                });
                                detail += '</ul>';
                            }

                            detail += '</div>';
                            result.innerHTML = detail;

                            if (window.Swal) {
                                window.Swal.fire({
                                    icon: 'error',
                                    title: 'Pembelian gagal',
                                    text: data.pesan || 'Terjadi kesalahan saat memproses pembelian online.',
                                    confirmButtonColor: '#1E88E5',
                                });
                            }
                        }
                    } catch (error) {
                        result.innerHTML = '<div class="alert alert-danger mb-0">Error: ' + error.message + '</div>';

                        if (window.Swal) {
                            window.Swal.fire({
                                icon: 'error',
                                title: 'Kesalahan jaringan',
                                text: error.message,
                                confirmButtonColor: '#1E88E5',
                            });
                        }
                    } finally {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = original;
                    }
                });

                addItem();
            })();
        </script>
    @endpush
@endsection
