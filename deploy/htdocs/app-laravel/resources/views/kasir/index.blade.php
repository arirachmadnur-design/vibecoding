@extends('layouts.main')

@section('title', 'Kasir - Smart Koperasi')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Kasir</li>
@endsection

@section('content')
    <div class="pos-page">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h2 class="page-head-title mb-0"><i class="bi bi-cart3 me-2 text-primary"></i>Kasir</h2>
                <p class="page-head-sub mb-0">Pilih barang, atur jumlah, lalu proses pembayaran.</p>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="text-muted small">
                    <i class="bi bi-clock me-1"></i>{{ \Carbon\Carbon::now()->locale('id')->format('H:i') }} WIB
                </span>
                <span class="pos-refresh" id="refresh-timer">
                    <i class="bi bi-arrow-clockwise"></i> Refresh 15s
                </span>
            </div>
        </div>

        <div class="pos-shell">
            <section class="pos-products" aria-label="Daftar barang">
                <div class="pos-search">
                    <i class="bi bi-search"></i>
                    <input type="text" class="form-control" id="search-product"
                           placeholder="Cari barang (nama, kode, atau barcode)..."
                           autocomplete="off" aria-label="Cari barang">
                </div>

                <div class="pos-filter">
                    <select class="form-select" id="filter-kategori" aria-label="Filter kategori">
                        <option value="">Semua Kategori</option>
                        @foreach (\App\Models\Kategori::orderBy('nama_kategori')->get() as $kategori)
                            <option value="{{ $kategori->id }}">{{ $kategori->nama_kategori }}</option>
                        @endforeach
                    </select>
                    <span class="text-muted small ms-auto" id="product-count">Memuat barang...</span>
                </div>

                <div class="pos-grid" id="product-grid">
                    <div class="pos-cart-empty" style="grid-column: 1 / -1;">
                        <i class="bi bi-hourglass-split"></i>
                        <span>Memuat barang...</span>
                    </div>
                </div>
            </section>

            <aside class="pos-cart" id="cart-panel" aria-label="Keranjang belanja">
                <button type="button" class="pos-drawer-handle" id="cart-toggle" aria-expanded="false"
                        aria-controls="cart-panel">
                    <span class="pos-drawer-handle-main">
                        <span class="pos-drawer-handle-title">
                            <i class="bi bi-cart4"></i> Keranjang
                            <span class="pos-cart-count" id="cart-count-mobile">0</span>
                        </span>
                        <span class="pos-drawer-handle-sub" id="cart-total-mobile">Rp 0</span>
                    </span>
                    <i class="bi bi-chevron-up"></i>
                </button>

                <div class="pos-cart-head">
                    <h5>
                        <i class="bi bi-cart4"></i> Keranjang
                        <span class="pos-cart-count" id="cart-count">0</span>
                    </h5>
                    <button type="button" class="pos-cart-close" id="cart-close" aria-label="Tutup keranjang">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="pos-cart-items" id="cart-items">
                    <div class="pos-cart-empty">
                        <i class="bi bi-cart"></i>
                        <span>Keranjang kosong</span>
                    </div>
                </div>

                <div class="pos-cart-foot">
                    <div class="pos-total-row">
                        <span>Total</span>
                        <strong id="cart-total">Rp 0</strong>
                    </div>

                    <div class="pos-payment-method">
                        <button type="button" class="btn btn-outline-primary pos-payment-toggle tunai-active" data-method="tunai" aria-pressed="true" title="Pembayaran Tunai">
                            <i class="bi bi-cash me-1"></i>Tunai
                        </button>
                        <button type="button" class="btn btn-outline-secondary pos-payment-toggle" data-method="qr" aria-pressed="false" title="Pembayaran QR" disabled>
                            <i class="bi bi-qr-code me-1"></i>QR
                            <span class="pos-qr-badge" style="display:none;">Belum diatur</span>
                        </button>
                    </div>

                    <label class="pos-pay-label" for="uang-bayar">Uang Bayar</label>
                    <div class="input-group mb-1">
                        <span class="input-group-text">Rp</span>
                        <input type="number" class="form-control" id="uang-bayar" placeholder="0" min="0"
                               inputmode="numeric">
                    </div>

                    <div class="pos-change">
                        <span>Kembalian</span>
                        <strong id="kembalian">Rp 0</strong>
                    </div>

                    <button class="pos-btn-pay" id="btn-bayar" disabled>
                        <i class="bi bi-check-circle me-2"></i>Bayar
                    </button>
                    <button class="btn btn-outline-secondary pos-btn-clear" id="btn-kosongkan">
                        <i class="bi bi-trash me-1"></i>Kosongkan Keranjang
                    </button>
                </div>
            </aside>
        </div>
    </div>

    {{-- Modal checkout QR --}}
    <div class="modal fade" id="qrModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-qr-code me-2"></i>Konfirmasi Pembayaran QR
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="qr-modal-body">
                        <div class="qr-preview-section">
                            <div class="qr-modal-link">
                                <img id="qrModalPreview" class="qr-modal-img" src="" alt="QR pembayaran" loading="lazy">
                            </div>
                        </div>
                        <div class="qr-info-section">
                            <p class="qr-merchant" id="qrModalMerchant"></p>
                            <p class="qr-total-label">Total Bayar</p>
                            <p class="qr-amount" id="qrModalAmount">Rp 0</p>
                            <p class="qr-kembalian-label">Kembalian</p>
                            <p class="qr-amount qr-kembalian" id="qrModalKembalian">Rp 0</p>
                            <p class="qr-petunjuk-label" id="qrModalPetunjukLabel" style="display:none;">Petunjuk</p>
                            <p class="qr-petunjuk-text" id="qrModalPetunjukText" style="display:none;"></p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-success" id="btnBayarDiterima" disabled>
                        <i class="bi bi-check-circle me-1"></i>Pembayaran Diterima
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal struk berhasil --}}
    <div class="modal fade" id="successModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-check-circle me-2"></i>Transaksi Berhasil!
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body" id="struk-content">
                    {{-- Struk dirender oleh JavaScript --}}
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" onclick="window.print()">
                        <i class="bi bi-printer me-2"></i>Cetak
                    </button>
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal checkout gagal --}}
    <div class="modal fade" id="errorModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-exclamation-triangle me-2"></i>Transaksi Gagal!
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p id="error-message"></p>
                    <div id="failed-items"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const API_TOKEN = @json($token);
        const API_HEADERS = {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${API_TOKEN}`
        };

        let cart = [];
        let products = [];
        let refreshInterval;
        let hitungTimer;
        let selectedMethod = 'tunai';
        let qrInfo = null;

        document.addEventListener('DOMContentLoaded', function () {
            loadProducts();
            startAutoRefresh();
            setupCartDrawer();

            document.getElementById('search-product').addEventListener('input', debounce(loadProducts, 300));
            document.getElementById('filter-kategori').addEventListener('change', loadProducts);

            document.getElementById('uang-bayar').addEventListener('input', hitungKembalian);
            document.getElementById('btn-bayar').addEventListener('click', checkout);
            document.getElementById('btn-kosongkan').addEventListener('click', kosongkanKeranjang);

            setupPaymentMethods();
            document.getElementById('btnBayarDiterima').addEventListener('click', function () {
                prosesCheckout('qr');
            });
        });

        function debounce(func, wait) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func(...args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        }

        function esc(value) {
            return String(value ?? '').replace(/[&<>"']/g, function (char) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char];
            });
        }

        function notify(icon, title, text) {
            if (window.Swal) {
                window.Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: icon,
                    title: title,
                    text: text,
                    showConfirmButton: false,
                    timer: 2600,
                    timerProgressBar: true,
                });
                return;
            }
            if (text) {
                window.alert(title + ': ' + text);
            }
        }

        function loadProducts() {
            const cari = document.getElementById('search-product').value;
            const kategoriId = document.getElementById('filter-kategori').value;
            const counter = document.getElementById('product-count');

            if (counter) {
                counter.textContent = 'Memuat barang...';
            }

            fetch(`/api/barang?cari=${encodeURIComponent(cari)}&kategori_id=${encodeURIComponent(kategoriId)}`, {
                headers: API_HEADERS
            })
                .then(response => {
                    if (!response.ok) throw new Error('Gagal memuat barang (' + response.status + ')');
                    return response.json();
                })
                .then(data => {
                    products = data.data || [];
                    renderProducts();
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('product-grid').innerHTML = `
                        <div class="pos-cart-empty" style="grid-column: 1 / -1;">
                            <i class="bi bi-exclamation-triangle text-danger"></i>
                            <span>Gagal memuat barang. Silakan muat ulang halaman.</span>
                        </div>
                    `;
                    if (counter) {
                        counter.textContent = 'Gagal memuat';
                    }
                });
        }

        function renderProducts() {
            const grid = document.getElementById('product-grid');
            const counter = document.getElementById('product-count');

            if (counter) {
                counter.textContent = products.length + ' barang tersedia';
            }

            if (products.length === 0) {
                grid.innerHTML = `
                    <div class="pos-cart-empty" style="grid-column: 1 / -1;">
                        <i class="bi bi-inbox"></i>
                        <span>Tidak ada barang yang cocok.</span>
                    </div>
                `;
                return;
            }

            grid.innerHTML = products.map(product => {
                const isJasa = Number(product.is_jasa || 0) === 1;
                const stok = Number(product.stok || 0);
                const minimum = Number(product.stok_minimum || 0);
                const badge = isJasa ? 'ok' : (stok <= 0 ? 'out' : (stok <= minimum ? 'low' : 'ok'));
                const badgeLabel = isJasa ? 'Jasa' : (stok <= 0 ? 'Habis' : (stok <= minimum ? 'Tinggal ' + stok : 'Stok ' + stok));

                return `
                    <article class="pos-card ${!isJasa && stok === 0 ? 'is-out' : ''}"
                             onclick="tambahKeKeranjang(${product.id})"
                             title="${esc(product.nama_barang)}">
                        <div class="pos-card-media">
                            ${product.foto
                                ? `<img src="/storage/${esc(product.foto)}" alt="${esc(product.nama_barang)}" loading="lazy">`
                                : `<div class="pos-card-placeholder"><i class="bi ${esc(product.ikon || 'bi-box')}"></i></div>`
                            }
                            <span class="pos-stock-badge ${badge}">${badgeLabel}</span>
                        </div>
                        <div class="pos-card-body">
                            <h6 class="pos-card-name">${esc(product.nama_barang)}</h6>
                            <p class="pos-card-code">${esc(product.kode_barang)}</p>
                            <p class="pos-card-price">Rp ${formatRupiah(product.harga_jual)}</p>
                            <span class="pos-card-stock">${isJasa ? 'Tanpa batas stok' : 'Stok: ' + stok + ' ' + esc(product.satuan)}</span>
                        </div>
                    </article>
                `;
            }).join('');
        }

        function tambahKeKeranjang(productId) {
            const product = products.find(p => p.id === productId);
            const isJasa = Number(product?.is_jasa || 0) === 1;

            if (!product || (!isJasa && product.stok === 0)) return;

            const existingItem = cart.find(item => item.barang_id === productId);

            if (existingItem) {
                if (isJasa || existingItem.jumlah < product.stok) {
                    existingItem.jumlah++;
                } else {
                    notify('warning', 'Stok tidak mencukupi', 'Jumlah melebihi stok yang tersedia.');
                    return;
                }
            } else {
                cart.push({
                    barang_id: product.id,
                    nama_barang: product.nama_barang,
                    harga_jual: product.harga_jual,
                    jumlah: 1,
                    stok: product.stok,
                    satuan: product.satuan,
                    is_jasa: isJasa
                });
            }

            renderCart();

            if (window.innerWidth < 992) {
                openCart();
            }
        }

        function renderCart() {
            const container = document.getElementById('cart-items');
            const countEl = document.getElementById('cart-count');
            const countMobileEl = document.getElementById('cart-count-mobile');
            const totalEl = document.getElementById('cart-total');
            const totalMobileEl = document.getElementById('cart-total-mobile');

            const total = cart.reduce((sum, item) => sum + (item.harga_jual * item.jumlah), 0);

            if (countEl) countEl.textContent = cart.length;
            if (countMobileEl) countMobileEl.textContent = cart.length;

            if (cart.length === 0) {
                container.innerHTML = `
                    <div class="pos-cart-empty">
                        <i class="bi bi-cart"></i>
                        <span>Keranjang kosong</span>
                    </div>
                `;
                totalEl.textContent = 'Rp 0';
                if (totalMobileEl) totalMobileEl.textContent = 'Rp 0';
                updatePayButton();
                return;
            }

            container.innerHTML = cart.map((item, index) => `
                <div class="pos-cart-item">
                    <div class="flex-grow-1 min-w-0">
                        <div class="pos-cart-item-name">${esc(item.nama_barang)}</div>
                        <div class="pos-cart-item-meta">Rp ${formatRupiah(item.harga_jual)} × ${item.jumlah}</div>
                    </div>
                    <div class="pos-qty">
                        <button type="button" onclick="ubahJumlah(${index}, -1)" aria-label="Kurangi jumlah">−</button>
                        <span>${item.jumlah}</span>
                        <button type="button" onclick="ubahJumlah(${index}, 1)" aria-label="Tambah jumlah">+</button>
                    </div>
                    <div class="pos-cart-item-total">Rp ${formatRupiah(item.harga_jual * item.jumlah)}</div>
                    <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="hapusItem(${index})"
                            aria-label="Hapus item">
                        <i class="bi bi-x-circle"></i>
                    </button>
                </div>
            `).join('');

            totalEl.textContent = 'Rp ' + formatRupiah(total);
            if (totalMobileEl) totalMobileEl.textContent = 'Rp ' + formatRupiah(total);

            updatePayButton();

            hitungTotalApi();
        }

        function hitungTotalApi() {
            clearTimeout(hitungTimer);

            if (cart.length === 0) return;

            hitungTimer = setTimeout(async () => {
                try {
                    const response = await fetch('/api/keranjang/hitung', {
                        method: 'POST',
                        headers: API_HEADERS,
                        body: JSON.stringify({
                            items: cart.map(item => ({ barang_id: item.barang_id, jumlah: item.jumlah })),
                            bayar: parseInt(document.getElementById('uang-bayar').value) || 0,
                            metode_pembayaran: selectedMethod
                        })
                    });

                    const result = await response.json();
                    if (!response.ok || result.status !== 'berhasil') return;

                    document.getElementById('cart-total').textContent = 'Rp ' + formatRupiah(result.data.total);
                    document.getElementById('kembalian').textContent = 'Rp ' + formatRupiah(result.data.kembalian);

                    const totalMobileEl = document.getElementById('cart-total-mobile');
                    if (totalMobileEl) totalMobileEl.textContent = 'Rp ' + formatRupiah(result.data.total);
                } catch (error) {
                    console.warn('Gagal menghitung total via API:', error);
                }
            }, 250);
        }

        function ubahJumlah(index, delta) {
            const item = cart[index];
            const newJumlah = item.jumlah + delta;

            if (newJumlah < 1) {
                hapusItem(index);
            } else if (!item.is_jasa && newJumlah > item.stok) {
                notify('warning', 'Stok tidak mencukupi', 'Jumlah melebihi stok yang tersedia.');
            } else {
                item.jumlah = newJumlah;
                renderCart();
            }
        }

        function hapusItem(index) {
            cart.splice(index, 1);
            renderCart();
        }

        function kosongkanKeranjang() {
            if (cart.length === 0) return;

            const reset = function () {
                cart = [];
                document.getElementById('uang-bayar').value = '';
                document.getElementById('kembalian').textContent = 'Rp 0';
                renderCart();
            };

            if (!window.Swal) {
                if (window.confirm('Yakin ingin mengosongkan keranjang?')) reset();
                return;
            }

            window.Swal.fire({
                icon: 'warning',
                title: 'Kosongkan keranjang?',
                text: 'Semua barang di keranjang akan dihapus.',
                showCancelButton: true,
                confirmButtonText: 'Ya, kosongkan',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#F04438',
                cancelButtonColor: '#7A869A',
                reverseButtons: true,
            }).then(function (result) {
                if (result.isConfirmed) reset();
            });
        }

        function hitungKembalian() {
            const total = cart.reduce((sum, item) => sum + (item.harga_jual * item.jumlah), 0);
            const uangBayar = parseInt(document.getElementById('uang-bayar').value) || 0;
            const kembalian = selectedMethod === 'qr' ? 0 : uangBayar - total;

            document.getElementById('kembalian').textContent = 'Rp ' + formatRupiah(Math.max(0, kembalian));

            updatePayButton();
        }

        function cartTotal() {
            return cart.reduce((sum, item) => sum + (item.harga_jual * item.jumlah), 0);
        }

        function updatePayButton() {
            const btnBayar = document.getElementById('btn-bayar');
            if (!btnBayar) return;

            // Bayar aktif setelah keranjang berisi dan metode pembayaran terpilih.
            btnBayar.disabled = cart.length === 0 || !selectedMethod;
        }

        function selectPaymentMethod(method) {
            const tunaiBtn = document.querySelector('.pos-payment-toggle[data-method="tunai"]');
            const qrBtn = document.querySelector('.pos-payment-toggle[data-method="qr"]');

            if (!tunaiBtn || !qrBtn) return;
            if (method === 'qr' && qrBtn.disabled) return;

            selectedMethod = method;
            const tunaiActive = method === 'tunai';

            tunaiBtn.classList.toggle('tunai-active', tunaiActive);
            tunaiBtn.classList.toggle('active', tunaiActive);
            tunaiBtn.setAttribute('aria-pressed', tunaiActive ? 'true' : 'false');

            qrBtn.classList.toggle('qr-active', !tunaiActive);
            qrBtn.classList.toggle('active', !tunaiActive);
            qrBtn.setAttribute('aria-pressed', !tunaiActive ? 'true' : 'false');

            const uangBayar = parseInt(document.getElementById('uang-bayar').value) || 0;
            const kembalian = tunaiActive ? Math.max(0, uangBayar - cartTotal()) : 0;
            document.getElementById('kembalian').textContent = 'Rp ' + formatRupiah(kembalian);

            updatePayButton();
        }

        function setupPaymentMethods() {
            const tunaiBtn = document.querySelector('.pos-payment-toggle[data-method="tunai"]');
            const qrBtn = document.querySelector('.pos-payment-toggle[data-method="qr"]');

            if (!tunaiBtn || !qrBtn) return;

            // Tunai selalu bisa diklik, terlepas dari hasil pengecekan QR.
            tunaiBtn.disabled = false;
            tunaiBtn.classList.remove('disabled');

            [tunaiBtn, qrBtn].forEach(function (btn) {
                btn.addEventListener('click', function (event) {
                    event.preventDefault();
                    if (btn.disabled) return;
                    selectPaymentMethod(btn.dataset.method);
                });
            });

            selectPaymentMethod('tunai');
            loadPaymentMethods();
        }

        async function loadPaymentMethods() {
            const qrBtn = document.querySelector('.pos-payment-toggle[data-method="qr"]');
            const badge = qrBtn ? qrBtn.querySelector('.pos-qr-badge') : null;

            try {
                const response = await fetch('/api/pembayaran/metode', { headers: API_HEADERS });
                if (!response.ok) throw new Error('HTTP ' + response.status);

                const data = await response.json();
                qrInfo = data.qr || null;

                if (qrInfo && qrInfo.aktif) {
                    qrBtn.disabled = false;
                    qrBtn.classList.remove('disabled');
                    if (badge) badge.style.display = 'none';
                } else {
                    qrBtn.disabled = true;
                    if (badge) {
                        badge.textContent = 'Belum diatur';
                        badge.style.display = 'inline-block';
                    }
                    if (selectedMethod === 'qr') selectPaymentMethod('tunai');
                }
            } catch (error) {
                console.error('Gagal memuat metode pembayaran:', error);
                qrInfo = null;
                if (qrBtn) qrBtn.disabled = true;
                if (badge) {
                    badge.textContent = 'Tidak tersedia';
                    badge.style.display = 'inline-block';
                }
                if (selectedMethod === 'qr') selectPaymentMethod('tunai');
                notify('error', 'Gagal memuat metode pembayaran', 'Pembayaran Tunai tetap dapat digunakan.');
            }
        }

        function openQrModal() {
            if (!qrInfo || !qrInfo.aktif) {
                notify('warning', 'QR belum tersedia', 'Admin belum mengunggah QR pembayaran. Gunakan pembayaran Tunai.');
                return;
            }

            const preview = document.getElementById('qrModalPreview');

            if (preview && qrInfo.foto_url) preview.src = qrInfo.foto_url;

            const merchant = document.getElementById('qrModalMerchant');
            if (merchant) {
                merchant.textContent = qrInfo.nama_merchant || '';
                merchant.style.display = qrInfo.nama_merchant ? 'block' : 'none';
            }

            document.getElementById('qrModalAmount').textContent = 'Rp ' + formatRupiah(cartTotal());
            document.getElementById('qrModalKembalian').textContent = 'Rp 0';

            const petunjukLabel = document.getElementById('qrModalPetunjukLabel');
            const petunjukText = document.getElementById('qrModalPetunjukText');

            if (qrInfo.petunjuk) {
                if (petunjukLabel) petunjukLabel.style.display = 'block';
                if (petunjukText) {
                    petunjukText.textContent = qrInfo.petunjuk;
                    petunjukText.style.display = 'block';
                }
            } else {
                if (petunjukLabel) petunjukLabel.style.display = 'none';
                if (petunjukText) {
                    petunjukText.textContent = '';
                    petunjukText.style.display = 'none';
                }
            }

            const btnDiterima = document.getElementById('btnBayarDiterima');
            btnDiterima.disabled = false;
            btnDiterima.innerHTML = '<i class="bi bi-check-circle me-1"></i>Pembayaran Diterima';

            if (window.bootstrap) {
                window.bootstrap.Modal.getOrCreateInstance(document.getElementById('qrModal')).show();
            }
        }

        function hideQrModalThen(callback) {
            if (!window.bootstrap) {
                callback();
                return;
            }

            const el = document.getElementById('qrModal');
            if (!el || !el.classList.contains('show')) {
                callback();
                return;
            }

            const modal = window.bootstrap.Modal.getOrCreateInstance(el);
            el.addEventListener('hidden.bs.modal', callback, { once: true });
            modal.hide();
        }

        function checkout() {
            if (cart.length === 0) {
                notify('warning', 'Keranjang kosong', 'Tambahkan barang terlebih dahulu.');
                return;
            }

            if (!selectedMethod) {
                notify('warning', 'Pilih metode pembayaran', 'Pilih Tunai atau QR terlebih dahulu.');
                return;
            }

            if (selectedMethod === 'qr') {
                openQrModal();
                return;
            }

            prosesCheckout('tunai');
        }

        async function prosesCheckout(metode) {
            if (cart.length === 0) return;

            const total = cartTotal();
            const uangBayar = parseInt(document.getElementById('uang-bayar').value) || 0;

            if (metode === 'tunai' && uangBayar < total) {
                notify('warning', 'Uang bayar kurang', 'Uang bayar harus minimal Rp ' + formatRupiah(total) + '.');
                return;
            }

            if (metode === 'qr' && (!qrInfo || !qrInfo.aktif)) {
                notify('warning', 'QR belum tersedia', 'Admin belum mengunggah QR pembayaran. Gunakan pembayaran Tunai.');
                return;
            }

            const btnBayar = document.getElementById('btn-bayar');
            const btnDiterima = document.getElementById('btnBayarDiterima');

            btnBayar.disabled = true;
            btnBayar.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memproses...';

            if (metode === 'qr') {
                btnDiterima.disabled = true;
                btnDiterima.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Memproses...';
            }

            const idempotencyKey = (crypto.randomUUID ? crypto.randomUUID() : Date.now() + '-' + Math.random());

            // QR: nominal tidak dikirim karena server menghitung total sendiri.
            const payload = {
                idempotency_key: idempotencyKey,
                metode_pembayaran: metode,
                items: cart.map(item => ({
                    barang_id: item.barang_id,
                    jumlah: item.jumlah
                })),
            };

            if (metode === 'tunai') {
                payload.bayar = uangBayar;
            }

            try {
                const response = await fetch('/api/checkout', {
                    method: 'POST',
                    headers: API_HEADERS,
                    body: JSON.stringify(payload)
                });

                let result = {};
                try {
                    result = await response.json();
                } catch (parseError) {
                    result = {};
                }

                if (response.ok && result.status === 'berhasil') {
                    if (metode === 'qr') {
                        hideQrModalThen(function () {
                            showSuccessModal(result.data);
                        });
                    } else {
                        showSuccessModal(result.data);
                    }

                    cart = [];
                    document.getElementById('uang-bayar').value = '';
                    document.getElementById('kembalian').textContent = 'Rp 0';
                    closeCart();
                    loadProducts();
                } else {
                    const gagal = {
                        pesan: pesanDariRespons(result, response.status),
                        barang_gagal: result.barang_gagal || [],
                        errors: result.errors || null,
                    };

                    if (metode === 'qr') {
                        hideQrModalThen(function () {
                            showErrorModal(gagal, response.status);
                        });
                    } else {
                        showErrorModal(gagal, response.status);
                    }
                }
            } catch (error) {
                const gagal = { pesan: 'Terjadi kesalahan: ' + error.message };

                if (metode === 'qr') {
                    hideQrModalThen(function () {
                        showErrorModal(gagal);
                    });
                } else {
                    showErrorModal(gagal);
                }
            } finally {
                btnBayar.disabled = false;
                btnBayar.innerHTML = '<i class="bi bi-check-circle me-2"></i>Bayar';
                if (metode === 'qr') {
                    btnDiterima.disabled = false;
                    btnDiterima.innerHTML = '<i class="bi bi-check-circle me-1"></i>Pembayaran Diterima';
                }
                renderCart();
            }
        }

        function showSuccessModal(data) {
            const content = document.getElementById('struk-content');
            content.innerHTML = `
                <div class="receipt-head">
                    <h5>SMART KOPERASI</h5>
                    <small>Koperasi Kampus</small>
                </div>
                <div class="border-bottom pb-2 mb-3">
                    <div class="receipt-line">
                        <span>No. Transaksi</span>
                        <span class="fw-bold">${esc(data.no_transaksi)}</span>
                    </div>
                    <div class="receipt-line">
                        <span>Tanggal</span>
                        <span>${new Date().toLocaleString('id-ID')}</span>
                    </div>
                </div>
                <table class="table table-sm">
                    ${data.items.map(item => `
                        <tr>
                            <td>${esc(item.nama_barang)}</td>
                            <td class="text-center">${item.jumlah}</td>
                            <td class="text-end">${formatRupiah(item.subtotal)}</td>
                        </tr>
                    `).join('')}
                </table>
                <div class="receipt-total">
                    <div class="receipt-line fw-bold">
                        <span>TOTAL</span>
                        <span>${formatRupiah(data.total)}</span>
                    </div>
                    <div class="receipt-line">
                        <span>Bayar</span>
                        <span>${formatRupiah(data.bayar)}</span>
                    </div>
                    <div class="receipt-line text-success">
                        <span>Kembalian</span>
                        <span>${formatRupiah(data.kembalian)}</span>
                    </div>
                </div>
                <div class="text-center mt-4">
                    <small class="text-muted">Terima kasih atas kunjungan Anda!</small>
                </div>
            `;

            new bootstrap.Modal(document.getElementById('successModal')).show();
        }

        function pesanDariRespons(result, status) {
            if (result && result.pesan) {
                return result.pesan;
            }

            if (result && result.message) {
                return result.message;
            }

            if (result && result.errors) {
                const daftar = Object.values(result.errors).flat();
                if (daftar.length > 0) {
                    return daftar[0];
                }
            }

            if (status === 419) {
                return 'Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.';
            }

            if (status === 401) {
                return 'Sesi kasir tidak valid. Muat ulang halaman lalu coba lagi.';
            }

            if (status === 422) {
                return 'Data transaksi tidak valid.';
            }

            return 'Transaksi gagal diproses.';
        }

        function showErrorModal(result, status) {
            document.getElementById('error-message').textContent = pesanDariRespons(result, status);

            const failedItems = document.getElementById('failed-items');
            let html = '';

            if (result.barang_gagal && result.barang_gagal.length > 0) {
                html += `
                    <div class="alert alert-warning mt-2">
                        <h6 class="alert-heading">Barang yang gagal:</h6>
                        <ul class="mb-0">
                            ${result.barang_gagal.map(item => `
                                <li>
                                    <strong>${esc(item.nama_barang)}</strong> —
                                    Diminta: ${item.diminta}, Tersedia: ${item.tersedia}
                                </li>
                            `).join('')}
                        </ul>
                    </div>
                `;
            }

            if (result.errors) {
                html += '<div class="alert alert-danger mt-2"><ul class="mb-0">';
                Object.values(result.errors).flat().forEach(pesan => {
                    html += `<li>${esc(pesan)}</li>`;
                });
                html += '</ul></div>';
            }

            failedItems.innerHTML = html;

            new bootstrap.Modal(document.getElementById('errorModal')).show();
        }

        function setupCartDrawer() {
            const panel = document.getElementById('cart-panel');
            const toggle = document.getElementById('cart-toggle');
            const close = document.getElementById('cart-close');

            if (!panel || !toggle) return;

            toggle.addEventListener('click', function () {
                panel.classList.toggle('is-open');
                toggle.setAttribute('aria-expanded', panel.classList.contains('is-open') ? 'true' : 'false');
                document.body.classList.toggle('pos-cart-open', panel.classList.contains('is-open'));
            });

            if (close) {
                close.addEventListener('click', closeCart);
            }
        }

        function openCart() {
            const panel = document.getElementById('cart-panel');
            const toggle = document.getElementById('cart-toggle');
            if (!panel) return;

            panel.classList.add('is-open');
            if (toggle) toggle.setAttribute('aria-expanded', 'true');
            document.body.classList.add('pos-cart-open');
        }

        function closeCart() {
            const panel = document.getElementById('cart-panel');
            const toggle = document.getElementById('cart-toggle');
            if (!panel) return;

            panel.classList.remove('is-open');
            if (toggle) toggle.setAttribute('aria-expanded', 'false');
            document.body.classList.remove('pos-cart-open');
        }

        function startAutoRefresh() {
            let secondsLeft = 15;

            refreshInterval = setInterval(() => {
                secondsLeft--;
                document.getElementById('refresh-timer').innerHTML =
                    `<i class="bi bi-arrow-clockwise"></i> Refresh ${secondsLeft}s`;

                if (secondsLeft <= 0) {
                    loadProducts();
                    secondsLeft = 15;
                }
            }, 1000);
        }

        function formatRupiah(angka) {
            return new Intl.NumberFormat('id-ID').format(angka);
        }
    </script>
@endpush
