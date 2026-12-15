@props([
    'label',
    'value',
    'icon' => 'bi-bar-chart',
    'hint' => null,
])

<div {{ $attributes->merge(['class' => 'card di-card h-100']) }}>
    <div class="card-body p-3 p-md-4 d-flex align-items-center justify-content-between gap-3">
        <div>
            <div class="text-muted small mb-1">{{ $label }}</div>
            <div class="fs-3 fw-bold font-serif text-primary mb-0">{{ $value }}</div>
            @if ($hint)
                <div class="text-muted small mt-1">{{ $hint }}</div>
            @endif
        </div>
        <div class="rounded-3 bg-forest text-gold d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px;">
            <i class="bi {{ $icon }} fs-4"></i>
        </div>
    </div>
</div>
