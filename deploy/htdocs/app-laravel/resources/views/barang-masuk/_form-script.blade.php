<script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('formBarangMasuk');

        if (!form || !window.TomSelect) {
            return;
        }

        const container = document.getElementById('itemsContainer');
        const template = document.getElementById('barangRowTemplate');
        const urlBarang = @json(route('admin.saran.barang', [], false));
        const urlSupplier = @json(route('admin.saran.supplier', [], false));
        const barangAwal = @json($barangAwalData);
        const barangCache = {};
        let fotoLightbox = null;

        barangAwal.forEach(function (item) {
            barangCache[String(item.id)] = item;
        });

        function formatRupiah(value) {
            return new Intl.NumberFormat('id-ID').format(Number(value) || 0);
        }

        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, function (char) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char];
            });
        }

        function setFotoError(row, message) {
            const errorEl = row.querySelector('[data-photo-error]');

            if (!errorEl) {
                return;
            }

            errorEl.textContent = message || '';
            errorEl.classList.toggle('d-none', !message);
        }

        function setFotoPreview(row, url, options) {
            options = options || {};

            const link = row.querySelector('[data-photo-link]');
            const img = row.querySelector('[data-photo-preview]');
            const placeholder = row.querySelector('[data-photo-placeholder]');
            const label = row.querySelector('[data-photo-label]');
            const removeWrap = row.querySelector('[data-photo-remove-wrap]');

            if (url) {
                if (link) {
                    link.setAttribute('href', url);
                    link.classList.remove('d-none');
                    if (options.nama) {
                        link.setAttribute('data-title', 'Foto ' + options.nama);
                    }
                }

                if (img) {
                    img.src = url;
                    if (options.nama) {
                        img.alt = 'Foto ' + options.nama;
                    }
                }

                if (placeholder) {
                    placeholder.classList.add('d-none');
                }

                if (label) {
                    label.textContent = 'Ganti Foto';
                }
            } else {
                if (link) {
                    link.setAttribute('href', '#');
                    link.classList.add('d-none');
                }

                if (img) {
                    img.removeAttribute('src');
                }

                if (placeholder) {
                    placeholder.classList.remove('d-none');
                    const icon = placeholder.querySelector('i');
                    if (icon) {
                        icon.className = 'bi ' + (options.ikon || 'bi-box');
                    }
                }

                if (label) {
                    label.textContent = 'Pilih Foto';
                }
            }

            if (removeWrap) {
                const showRemove = options.showRemove !== undefined ? options.showRemove : !!url;
                removeWrap.classList.toggle('d-none', !showRemove);
            }
        }

        function bukaFotoLightbox(url) {
            if (!url || url === '#') {
                return;
            }

            if (!window.GLightbox) {
                window.open(url, '_blank');
                return;
            }

            if (fotoLightbox && fotoLightbox.destroy) {
                fotoLightbox.destroy();
            }

            fotoLightbox = window.GLightbox({
                href: url,
                type: 'image',
                touchNavigation: true,
                loop: false,
            });
            fotoLightbox.open();
        }

        function pasangFoto(row) {
            const photo = row.querySelector('[data-photo-row]');

            if (!photo) {
                return;
            }

            const input = photo.querySelector('[data-photo-input]');
            const link = photo.querySelector('[data-photo-link]');
            const remove = photo.querySelector('.item-hapus-foto');

            row._fotoTersimpan = photo.dataset.currentFoto || '';
            row._fotoBaruDipilih = false;

            if (link) {
                link.addEventListener('click', function (event) {
                    event.preventDefault();
                    event.stopPropagation();
                    bukaFotoLightbox(link.getAttribute('href'));
                });
            }

            if (input) {
                input.addEventListener('change', function () {
                    const file = input.files && input.files[0];
                    setFotoError(row, '');

                    if (!file) {
                        row._fotoBaruDipilih = false;
                        setFotoPreview(row, row._fotoTersimpan, {
                            showRemove: !!row._fotoTersimpan,
                        });
                        return;
                    }

                    if (!/^image\/(jpeg|png|webp)$/.test(file.type)) {
                        setFotoError(row, 'Format foto harus JPG, JPEG, PNG, atau WEBP.');
                        input.value = '';
                        row._fotoBaruDipilih = false;
                        setFotoPreview(row, row._fotoTersimpan, { showRemove: !!row._fotoTersimpan });
                        return;
                    }

                    if (file.size > 2 * 1024 * 1024) {
                        setFotoError(row, 'Ukuran foto maksimal 2 MB.');
                        input.value = '';
                        row._fotoBaruDipilih = false;
                        setFotoPreview(row, row._fotoTersimpan, { showRemove: !!row._fotoTersimpan });
                        return;
                    }

                    const reader = new FileReader();

                    reader.onload = function (event) {
                        row._fotoBaruDipilih = true;
                        setFotoPreview(row, event.target.result, { showRemove: false });

                        if (remove) {
                            remove.checked = false;
                        }
                    };

                    reader.readAsDataURL(file);
                });
            }

            if (remove) {
                remove.addEventListener('change', function () {
                    if (remove.checked) {
                        setFotoPreview(row, '', {
                            ikon: photo.dataset.currentIkon || 'bi-box',
                            showRemove: true,
                        });
                    } else {
                        setFotoPreview(row, row._fotoTersimpan, {
                            showRemove: !!row._fotoTersimpan,
                        });
                    }
                });
            }
        }

        function ambilJson(url, query) {
            const pemisah = url.indexOf('?') === -1 ? '?' : '&';

            return fetch(url + pemisah + 'q=' + encodeURIComponent(query), {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            }).then(function (response) {
                if (!response.ok) {
                    throw new Error('Gagal memuat saran.');
                }

                return response.json();
            });
        }

        function barisAktif() {
            return Array.prototype.slice.call(container.querySelectorAll('.bm-item-row'));
        }

        function updateTotal() {
            let totalItem = 0;
            let totalNilai = 0;

            barisAktif().forEach(function (row) {
                const jumlah = Number(row.querySelector('.item-jumlah').value) || 0;
                const harga = Number(row.querySelector('.item-harga').value) || 0;
                totalItem += jumlah;
                totalNilai += jumlah * harga;
            });

            const totalItemEl = document.getElementById('bmTotalItem');
            const totalNilaiEl = document.getElementById('bmTotalNilai');

            if (totalItemEl) {
                totalItemEl.textContent = formatRupiah(totalItem);
            }

            if (totalNilaiEl) {
                totalNilaiEl.textContent = 'Rp ' + formatRupiah(totalNilai);
            }
        }

        function updateSubtotal(row) {
            const jumlah = Number(row.querySelector('.item-jumlah').value) || 0;
            const harga = Number(row.querySelector('.item-harga').value) || 0;
            row.querySelector('.item-subtotal').value = 'Rp ' + formatRupiah(jumlah * harga);
            updateTotal();
        }

        function updateBaris(row, isiHarga) {
            const select = row.querySelector('.barang-select');
            const item = barangCache[String(select.value)] || null;
            const satuanEl = row.querySelector('.item-satuan');
            const infoEl = row.querySelector('.item-info');
            const hargaInput = row.querySelector('.item-harga');

            if (item) {
                satuanEl.textContent = item.satuan || '-';
                infoEl.innerHTML = 'Stok saat ini: <strong>' + formatRupiah(item.stok) + '</strong> ' +
                    escapeHtml(item.satuan || '') +
                    (item.kategori ? ' &middot; ' + escapeHtml(item.kategori) : '');

                // Hanya isi harga otomatis saat barang benar-benar dipilih.
                // Baris yang sudah tersimpan (edit / old input) mempertahankan harga nota.
                if (isiHarga && item.harga_beli !== undefined && item.harga_beli !== null) {
                    hargaInput.value = item.harga_beli;
                }
            } else {
                satuanEl.textContent = '-';
                infoEl.textContent = 'Pilih barang untuk melihat stok saat ini.';
            }

            row._fotoTersimpan = item?.foto_url || '';

            const hapusDicento = row.querySelector('.item-hapus-foto')?.checked;

            if (!row._fotoBaruDipilih) {
                setFotoPreview(row, hapusDicento ? '' : row._fotoTersimpan, {
                    nama: item?.nama_barang || '',
                    ikon: item?.ikon || 'bi-box',
                    showRemove: !!row._fotoTersimpan,
                });
            }

            setFotoError(row, '');
            row.classList.remove('border-danger');
            updateSubtotal(row);
        }

        function pasangBaris(row) {
            pasangFoto(row);

            row.querySelector('.item-jumlah').addEventListener('input', function () {
                updateSubtotal(row);
            });

            row.querySelector('.item-harga').addEventListener('input', function () {
                updateSubtotal(row);
            });

            row.querySelector('.btn-hapus-baris').addEventListener('click', function () {
                hapusBaris(row);
            });
        }

        function initBarangSelect(row) {
            const select = row.querySelector('.barang-select');

            const tom = new window.TomSelect(select, {
                valueField: 'id',
                labelField: 'nama_barang',
                searchField: ['nama_barang', 'kode_barang', 'barcode'],
                placeholder: 'Cari nama atau kode barang...',
                maxItems: 1,
                create: false,
                loadThrottle: 300,
                load: function (query, callback) {
                    if (!query.length) {
                        callback();
                        return;
                    }

                    ambilJson(urlBarang, query)
                        .then(function (json) {
                            (json.data || []).forEach(function (item) {
                                barangCache[String(item.id)] = item;
                            });
                            callback(json.data || []);
                        })
                        .catch(function () {
                            callback();
                        });
                },
                render: {
                    option: function (item, escape) {
                        return '<div class="py-1">' +
                            '<div class="fw-semibold">' + escape(item.nama_barang) + '</div>' +
                            '<div class="small text-muted">' + escape(item.kode_barang) +
                            ' &middot; Stok ' + escape(item.stok) + ' ' + escape(item.satuan) +
                            ' &middot; Beli Rp ' + formatRupiah(item.harga_beli) + '</div>' +
                            '</div>';
                    },
                    item: function (item, escape) {
                        return '<div>' + escape(item.nama_barang) + '</div>';
                    },
                    no_results: function () {
                        return '<div class="p-2 text-muted">Barang tidak ditemukan.</div>';
                    },
                },
                onChange: function () {
                    const remove = row.querySelector('.item-hapus-foto');
                    if (remove) {
                        remove.checked = false;
                    }
                    updateBaris(row, true);
                },
            });

            row._tomSelect = tom;

            if (select.value) {
                updateBaris(row, false);
            } else {
                updateSubtotal(row);
            }
        }

        function tambahBaris() {
            const index = barisAktif().length;
            const html = template.innerHTML.replace(/__INDEX__/g, String(index));
            container.insertAdjacentHTML('beforeend', html);

            const row = container.lastElementChild;
            pasangBaris(row);
            initBarangSelect(row);
            updateTotal();

            const pencarian = row.querySelector('.ts-control input');
            if (pencarian) {
                pencarian.focus();
            }
        }

        function hapusBaris(row) {
            if (barisAktif().length <= 1) {
                if (row._tomSelect) {
                    row._tomSelect.clear(true);
                }

                row.querySelector('.item-jumlah').value = 1;
                row.querySelector('.item-harga').value = 0;

                const fotoInput = row.querySelector('[data-photo-input]');
                if (fotoInput) {
                    fotoInput.value = '';
                }

                const hapusFoto = row.querySelector('.item-hapus-foto');
                if (hapusFoto) {
                    hapusFoto.checked = false;
                }

                row._fotoBaruDipilih = false;
                updateBaris(row, false);
                return;
            }

            if (row._tomSelect) {
                row._tomSelect.destroy();
            }

            row.remove();
            reindexBaris();
            updateTotal();
        }

        function reindexBaris() {
            barisAktif().forEach(function (row, index) {
                row.querySelectorAll('[name^="items["]').forEach(function (input) {
                    input.name = input.name.replace(/items\[\d+\]/, 'items[' + index + ']');
                });
            });
        }

        // Supplier: pencarian dinamis lewat endpoint saran supplier.
        const supplierSelect = document.getElementById('supplierSelect');

        if (supplierSelect) {
            new window.TomSelect(supplierSelect, {
                valueField: 'id',
                labelField: 'nama_supplier',
                searchField: ['nama_supplier', 'telepon'],
                placeholder: 'Cari supplier...',
                maxItems: 1,
                create: false,
                preload: true,
                loadThrottle: 300,
                load: function (query, callback) {
                    ambilJson(urlSupplier, query)
                        .then(function (json) {
                            callback(json.data || []);
                        })
                        .catch(function () {
                            callback();
                        });
                },
                render: {
                    option: function (item, escape) {
                        return '<div class="py-1">' +
                            '<div class="fw-semibold">' + escape(item.nama_supplier) + '</div>' +
                            (item.telepon
                                ? '<div class="small text-muted">' + escape(item.telepon) + '</div>'
                                : '') +
                            '</div>';
                    },
                },
            });
        }

        // Pasang baris yang sudah dirender server (termasuk old input / data edit).
        barisAktif().forEach(function (row) {
            pasangBaris(row);
            initBarangSelect(row);
        });

        updateTotal();

        const btnTambah = document.getElementById('btnTambahBaris');
        if (btnTambah) {
            btnTambah.addEventListener('click', tambahBaris);
        }

        form.addEventListener('submit', function (event) {
            const rows = barisAktif();
            const dipilih = [];
            let pesan = '';

            if (supplierSelect && !supplierSelect.value) {
                pesan = 'Pilih supplier terlebih dahulu.';
            }

            rows.forEach(function (row) {
                const select = row.querySelector('.barang-select');
                const jumlah = Number(row.querySelector('.item-jumlah').value);
                const harga = Number(row.querySelector('.item-harga').value);

                if (!select.value) {
                    pesan = pesan || 'Pilih barang pada setiap baris.';
                    row.classList.add('border-danger');
                } else {
                    dipilih.push(select.value);
                }

                if (!jumlah || jumlah < 1) {
                    pesan = pesan || 'Jumlah barang minimal 1.';
                    row.classList.add('border-danger');
                }

                if (Number.isNaN(harga) || harga < 0) {
                    pesan = pesan || 'Harga beli tidak boleh negatif.';
                    row.classList.add('border-danger');
                }
            });

            if (new Set(dipilih).size !== dipilih.length) {
                pesan = pesan || 'Barang yang sama tidak boleh dipilih lebih dari sekali.';
            }

            if (pesan) {
                event.preventDefault();

                if (window.Swal) {
                    window.Swal.fire({
                        icon: 'warning',
                        title: 'Periksa kembali',
                        text: pesan,
                    });
                } else {
                    window.alert(pesan);
                }
            }
        });

        @if ($errors->any())
            const modalEl = document.getElementById('tambahModal');
            if (modalEl && window.bootstrap) {
                window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
            }
        @endif
    });
</script>
