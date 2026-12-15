@props([
    'icon' => 'bi-inbox',
    'title' => 'Belum ada data',
    'message' => 'Data akan muncul di sini setelah tersedia.',
])

<div {{ $attributes->merge(['class' => 'text-center py-5 px-3']) }}>
    <div class="mb-3 text-muted">
        <i class="bi {{ $icon }} fs-1"></i>
    </div>
    <h3 class="h6 font-serif fw-bold mb-1">{{ $title }}</h3>
    <p class="text-muted small mb-3">{{ $message }}</p>
    @if ($slot->isNotEmpty())
        <div>{{ $slot }}</div>
    @endif
</div>
