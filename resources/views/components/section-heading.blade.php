@props([
    'eyebrow' => null,
    'title',
    'subtitle' => null,
])

<div {{ $attributes->merge(['class' => 'text-center mb-5']) }}>
    @if ($eyebrow)
        <span class="text-uppercase small fw-semibold tracking-wide text-gold d-block mb-2">{{ $eyebrow }}</span>
    @endif
    <h2 class="font-serif fw-bold display-6 mb-2">{{ $title }}</h2>
    @if ($subtitle)
        <p class="text-muted mx-auto mb-0" style="max-width: 620px;">{{ $subtitle }}</p>
    @endif
</div>
