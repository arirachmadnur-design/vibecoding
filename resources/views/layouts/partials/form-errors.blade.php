@if ($errors->any())
    <div class="alert alert-danger d-flex align-items-start gap-2" role="alert" data-aos="fade-up">
        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
        <div>
            <div class="fw-semibold mb-1">Periksa kembali data berikut:</div>
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
