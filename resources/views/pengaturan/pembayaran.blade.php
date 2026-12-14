@extends('layouts.main')

@section('title', 'Metode Pembayaran - Smart Koperasi')

@section('breadcrumb')
    <li class="breadcrumb-item">Pengaturan</li>
    <li class="breadcrumb-item active" aria-current="page">Metode Pembayaran</li>
@endsection

@section('content')
    <x-page-header
        icon="bi-qr-code"
        title="Metode Pembayaran"
        subtitle="Kelola QR statis untuk pembayaran non-tunai di kasir."
    />

    @if ($errors->any())
        <div class="alert alert-danger d-flex align-items-start gap-2" role="alert" data-aos="fade-up">
            <i class="bi bi-exclamation-triangle-fill mt-1"></i>
            <div>
                <strong>Periksa kembali data Anda.</strong>
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <div class="alert alert-info d-flex align-items-start gap-2" role="alert" data-aos="fade-up">
        <i class="bi bi-info-circle-fill mt-1"></i>
        <div>
            QR ini adalah <strong>foto QR statis</strong> (bukan QR dinamis dan tanpa payment gateway).
            Kasir wajib memastikan uang sudah masuk ke rekening/e-wallet penerima sebelum menekan
            <strong>Pembayaran Diterima</strong>. Jika QR dihapus, metode QR otomatis nonaktif di kasir.
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-5">
            <div class="card sk-form-card h-100" data-aos="fade-up">
                <div class="card-header d-flex align-items-center justify-content-between gap-2">
                    <h5 class="mb-0"><i class="bi bi-qr-code-scan me-2"></i>QR Aktif</h5>
                    @if ($qrFoto)
                        <span class="badge rounded-pill text-bg-success">Aktif</span>
                    @else
                        <span class="badge rounded-pill text-bg-secondary">Nonaktif</span>
                    @endif
                </div>
                <div class="card-body">
                    @if ($qrFoto)
                        <a href="{{ asset('storage/'.$qrFoto) }}" class="glightbox qr-preview-link"
                           data-gallery="qr-pembayaran" data-title="QR Pembayaran Smart Koperasi">
                            <img src="{{ asset('storage/'.$qrFoto) }}" alt="Foto QR pembayaran" class="qr-preview">
                            <span class="qr-preview-hint"><i class="bi bi-zoom-in me-1"></i>Klik untuk memperbesar</span>
                        </a>

                        @if ($qrNamaMerchant)
                            <p class="qr-merchant">
                                <i class="bi bi-shop me-1"></i>{{ $qrNamaMerchant }}
                            </p>
                        @endif
                    @else
                        <div class="qr-empty">
                            <i class="bi bi-qr-code"></i>
                            <p class="mb-0">Belum ada QR pembayaran.<br>Unggah foto QR agar metode QR aktif di kasir.</p>
                        </div>
                    @endif

                    @if ($terakhirDiubah)
                        <p class="qr-audit">
                            <i class="bi bi-clock-history me-1"></i>
                            Terakhir diubah oleh
                            <strong>{{ $diubahOleh?->name ?? 'Admin' }}</strong>
                            pada {{ $terakhirDiubah->locale('id')->isoFormat('D MMMM Y, HH:mm') }}.
                        </p>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-xl-7">
            <div class="card sk-form-card" data-aos="fade-up" data-aos-delay="80">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-upload me-2"></i>Unggah / Perbarui QR</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('pengaturan.pembayaran.update') }}" method="POST"
                          enctype="multipart/form-data">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label" for="qrFile">
                                Foto QR {{ $qrFoto ? '(kosongkan jika tidak diganti)' : '' }}
                                @unless ($qrFoto)
                                    <span class="text-danger">*</span>
                                @endunless
                            </label>
                            <input type="file" name="foto" id="qrFile"
                                   class="form-control @error('foto') is-invalid @enderror"
                                   accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                            @error('foto')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB, lebar minimal 200 px.</div>

                            <div class="qr-upload-preview" id="qrPreviewWrap" hidden>
                                <span class="qr-upload-preview-label">Pratinjau sebelum disimpan</span>
                                <img id="qrPreview" alt="Pratinjau foto QR">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="namaMerchant">
                                Nama Merchant / Penerima <span class="text-muted">(opsional)</span>
                            </label>
                            <div class="sk-field-icon">
                                <i class="bi bi-shop"></i>
                                <input type="text" name="nama_merchant" id="namaMerchant" class="form-control"
                                       maxlength="255" placeholder="Contoh: Koperasi Kampus"
                                       value="{{ old('nama_merchant', $qrNamaMerchant) }}">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="petunjuk">
                                Petunjuk Singkat <span class="text-muted">(opsional)</span>
                            </label>
                            <textarea name="petunjuk" id="petunjuk" class="form-control" rows="2" maxlength="500"
                                      placeholder="Contoh: Scan lalu masukkan nominal sesuai total">{{ old('petunjuk', $qrPetunjuk) }}</textarea>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check2-circle me-1"></i> Simpan Pengaturan
                        </button>
                    </form>

                    @if ($qrFoto)
                        <hr>

                        <form action="{{ route('pengaturan.pembayaran.hapus-qr') }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger"
                                    data-confirm="Hapus QR pembayaran? Metode QR akan nonaktif di kasir."
                                    data-confirm-button="Ya, hapus">
                                <i class="bi bi-trash3 me-1"></i> Hapus QR
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // Pratinjau foto QR sebelum disimpan (FileReader).
        (function () {
            const input = document.getElementById('qrFile');
            const wrap = document.getElementById('qrPreviewWrap');
            const preview = document.getElementById('qrPreview');

            if (!input || !wrap || !preview) {
                return;
            }

            input.addEventListener('change', function () {
                const file = this.files && this.files[0];

                if (!file || !file.type.startsWith('image/')) {
                    wrap.hidden = true;
                    preview.removeAttribute('src');
                    return;
                }

                const reader = new FileReader();
                reader.onload = function (event) {
                    preview.src = event.target.result;
                    wrap.hidden = false;
                };
                reader.readAsDataURL(file);
            });
        })();
    </script>
@endpush
