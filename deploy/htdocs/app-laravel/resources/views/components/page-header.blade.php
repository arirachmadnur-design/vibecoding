@props([
    'title',
    'subtitle' => null,
    'icon' => 'bi-grid-1x2',
])

<div class="page-head" data-aos="fade-down">
    <div class="page-head-main">
        <span class="page-head-icon" aria-hidden="true">
            <i class="bi {{ $icon }}"></i>
        </span>
        <div>
            <h2 class="page-head-title">{{ $title }}</h2>
            @if ($subtitle)
                <p class="page-head-sub">{{ $subtitle }}</p>
            @endif
        </div>
    </div>

    @if (isset($actions) && trim((string) $actions) !== '')
        <div class="page-head-actions">
            {{ $actions }}
        </div>
    @endif
</div>
