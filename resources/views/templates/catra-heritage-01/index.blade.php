@extends('layouts.invitation')

@section('title', ($invitation?->title ?? 'Catra Heritage 01') . ' — ' . config('app.name'))
@section('og_title', $invitation?->title ?? 'Catra Heritage 01')
@section('meta_description', $invitation?->settings?->opening_text ?? 'Undangan Pernikahan Digital')

@push('styles')
    @include('templates.catra-heritage-01._styles')
@endpush

@section('content')
@php
    $couple = $invitation?->couple;
    $events = $invitation?->events ?? collect();
    $stories = $invitation?->stories ?? collect();
    $galleries = $invitation?->galleries ?? collect();
    $settings = $invitation?->settings;
    $extra = is_array($settings?->extra_settings) ? $settings->extra_settings : [];
    $music = ($features['music'] ?? false) ? $invitation?->music?->firstWhere('is_active', true) : null;
    $accounts = ($features['digital_gift'] ?? false) ? ($invitation?->accounts ?? collect()) : collect();
    $comments = $invitation?->comments ?? collect();

    $groomLabel = $couple?->groom_nickname ?: ($couple?->groom_name ?: 'Putra');
    $brideLabel = $couple?->bride_nickname ?: ($couple?->bride_name ?: 'Putri');
    $groomInitial = mb_strtoupper(mb_substr(trim($groomLabel), 0, 1)) ?: 'G';
    $brideInitial = mb_strtoupper(mb_substr(trim($brideLabel), 0, 1)) ?: 'B';

    $firstEvent = $events->first();
    $countdownTarget = $firstEvent
        ? $firstEvent->event_date->format('Y-m-d') . 'T' . $firstEvent->start_time
        : now()->addDays(30)->format('Y-m-d\TH:i:s');

    $showCountdown = $settings ? $settings->show_countdown : true;
    $showStory = $settings ? $settings->show_story : true;
    $showGallery = $settings ? $settings->show_gallery : true;
    $showRsvp = ($settings ? $settings->show_rsvp : true) && ($features['rsvp'] ?? false);
    $showComments = ($settings ? $settings->show_comments : true) && ($features['guestbook'] ?? false);
    $showGift = ($settings ? $settings->show_gift : true) && ($features['digital_gift'] ?? false);
    $showGuestName = $settings ? $settings->show_guest_name : true;

    $toStorageUrl = function (?string $path): ?string {
        if (!$path || trim($path) === '') {
            return null;
        }
        $clean = ltrim($path, '/');
        if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
            return $clean;
        }
        return asset('storage/' . $clean);
    };

    $safeExternalUrl = function (?string $url): ?string {
        if (!$url) {
            return null;
        }
        $trimmed = trim($url);
        return (str_starts_with($trimmed, 'https://') || str_starts_with($trimmed, 'http://'))
            ? $trimmed
            : null;
    };

    $safeInstagram = function (?string $raw): ?array {
        if (!$raw) {
            return null;
        }
        $handle = ltrim(trim($raw), '@');
        if ($handle === '' || !preg_match('/^[A-Za-z0-9._]+$/', $handle)) {
            return null;
        }
        return [
            'handle' => $handle,
            'url' => 'https://www.instagram.com/' . $handle . '/',
        ];
    };

    $groomPhotoUrl = $toStorageUrl($couple?->groom_photo);
    $bridePhotoUrl = $toStorageUrl($couple?->bride_photo);
    $coverCustom = $toStorageUrl($extra['cover_photo'] ?? null);

    $slides = collect([$coverCustom])
        ->merge($galleries->map(fn ($g) => $toStorageUrl($g->image_path)))
        ->merge([$groomPhotoUrl, $bridePhotoUrl])
        ->filter()
        ->unique()
        ->take(4)
        ->values();

    $groomIg = $safeInstagram($couple?->groom_instagram);
    $brideIg = $safeInstagram($couple?->bride_instagram);
@endphp

<div x-data="catraHeritagePlayer('{{ $countdownTarget }}', @json(!empty($isPreview)), {{ $slides->count() }})"
     class="template-catra-heritage-01">

    @if (!empty($isPreview))
        <div class="bg-dark text-warning text-center py-2 px-3 small sticky-top" style="z-index: 1050;">
            <i class="bi bi-eye me-1"></i> Mode Pratinjau Privat — Undangan ini belum dipublikasikan ke umum.
        </div>
    @endif

    {{-- 1. Cover dengan Background Slideshow Ken Burns --}}
    <section class="ch-cover">
        @foreach ($slides as $idx => $slideUrl)
            <div class="ch-slide"
                 :class="{ 'is-active': activeSlide === {{ $idx }} }"
                 style="background-image: url('{{ e($slideUrl) }}');"></div>
        @endforeach
        <div class="ch-cover-overlay"></div>

        <div class="ch-cover-inner">
            <div class="ch-arch-badge ch-serif ch-gold ch-cover-el" style="--ch-delay: 0.15s;">
                {{ $groomInitial }}&thinsp;&amp;&thinsp;{{ $brideInitial }}
            </div>

            <p class="text-uppercase small ch-tracking ch-gold mb-2 ch-cover-el" style="--ch-delay: 0.35s;">
                The Wedding Celebration
            </p>

            <h1 class="display-2 ch-serif fw-semibold mb-3 ch-cover-el" style="--ch-delay: 0.6s;">
                {{ $groomLabel }} &amp; {{ $brideLabel }}
            </h1>

            @if ($firstEvent)
                <p class="mb-4 small text-uppercase ch-tracking opacity-75 ch-cover-el" style="--ch-delay: 0.85s;">
                    {{ $firstEvent->event_date->translatedFormat('d . m . Y') }}
                </p>
            @endif

            @if ($showGuestName && ($guest || !empty($isPreview)))
                <div class="ch-guest-box ch-cover-el" style="--ch-delay: 1.1s;">
                    <div class="small opacity-75 mb-1">Kepada Yth. Bapak/Ibu/Saudara/i</div>
                    <div class="fw-semibold fs-5 ch-gold">{{ $guest?->guest_name ?? 'Tamu Undangan' }}</div>
                </div>
            @endif

            <div class="ch-cover-el" style="--ch-delay: 1.35s;">
                <button type="button" class="btn ch-btn-gold" @click="openInvitation()">
                    <i class="bi bi-envelope-open me-2"></i>Buka Undangan
                </button>
            </div>
        </div>
    </section>

    {{-- Konten Undangan --}}
    <div id="invitation-content" x-show="opened" x-transition.opacity.duration.700ms>
        {{-- 2. Pembukaan & Profil Mempelai --}}
        <section class="ch-section">
            <div class="container" style="max-width: 920px;">
                <div class="text-center mb-5 ch-reveal">
                    <p class="text-uppercase small ch-tracking ch-gold mb-2">Om Swastiastu / Salam Sejahtera</p>
                    <h2 class="h1 ch-serif fw-semibold mb-1">Mempelai Berbahagia</h2>
                    <div class="ch-divider"><i class="bi bi-diamond-fill small"></i></div>
                    <p class="mx-auto mb-0" style="max-width: 640px; color: var(--ch-muted); line-height: 1.8;">
                        {{ $settings?->opening_text ?: 'Dengan memohon rahmat dan restu Tuhan Yang Maha Esa, kami bermaksud mengundang Bapak/Ibu/Saudara/i pada upacara pernikahan kami.' }}
                    </p>
                </div>

                <div class="row g-4 align-items-stretch text-center">
                    <div class="col-md-5 ch-reveal" style="--ch-delay: 0.15s;">
                        <div class="ch-card h-100 p-4">
                            @if ($groomPhotoUrl)
                                <img src="{{ $groomPhotoUrl }}" alt="{{ $couple?->groom_name ?? 'Mempelai Pria' }}" class="ch-portrait mb-3">
                            @endif
                            <h3 class="h3 ch-serif fw-semibold ch-gold mb-1">{{ $couple?->groom_name ?? 'Nama Mempelai Pria' }}</h3>
                            @if ($couple?->groom_child_order || $couple?->groom_father || $couple?->groom_mother)
                                <p class="small mb-2" style="color: var(--ch-muted);">
                                    {{ $couple->groom_child_order ? $couple->groom_child_order . ' dari ' : '' }}
                                    {{ $couple->groom_father ? 'Bapak ' . $couple->groom_father : '' }}
                                    {{ ($couple->groom_father && $couple->groom_mother) ? ' & ' : '' }}
                                    {{ $couple->groom_mother ? 'Ibu ' . $couple->groom_mother : '' }}
                                </p>
                            @endif
                            @if ($groomIg)
                                <a href="{{ $groomIg['url'] }}" target="_blank" rel="noopener noreferrer" class="small text-decoration-none ch-gold">
                                    <i class="bi bi-instagram me-1"></i>{{ '@' . $groomIg['handle'] }}
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="col-md-2 d-flex align-items-center justify-content-center ch-reveal" style="--ch-delay: 0.3s;">
                        <span class="display-4 ch-serif ch-gold">&amp;</span>
                    </div>

                    <div class="col-md-5 ch-reveal" style="--ch-delay: 0.4s;">
                        <div class="ch-card h-100 p-4">
                            @if ($bridePhotoUrl)
                                <img src="{{ $bridePhotoUrl }}" alt="{{ $couple?->bride_name ?? 'Mempelai Wanita' }}" class="ch-portrait mb-3">
                            @endif
                            <h3 class="h3 ch-serif fw-semibold ch-gold mb-1">{{ $couple?->bride_name ?? 'Nama Mempelai Wanita' }}</h3>
                            @if ($couple?->bride_child_order || $couple?->bride_father || $couple?->bride_mother)
                                <p class="small mb-2" style="color: var(--ch-muted);">
                                    {{ $couple->bride_child_order ? $couple->bride_child_order . ' dari ' : '' }}
                                    {{ $couple->bride_father ? 'Bapak ' . $couple->bride_father : '' }}
                                    {{ ($couple->bride_father && $couple->bride_mother) ? ' & ' : '' }}
                                    {{ $couple->bride_mother ? 'Ibu ' . $couple->bride_mother : '' }}
                                </p>
                            @endif
                            @if ($brideIg)
                                <a href="{{ $brideIg['url'] }}" target="_blank" rel="noopener noreferrer" class="small text-decoration-none ch-gold">
                                    <i class="bi bi-instagram me-1"></i>{{ '@' . $brideIg['handle'] }}
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- 3. Countdown --}}
        @if ($showCountdown)
            <section class="ch-section ch-section-alt">
                <div class="container text-center" style="max-width: 720px;">
                    <div class="ch-reveal">
                        <p class="text-uppercase small ch-tracking ch-gold mb-2">Counting Down</p>
                        <h2 class="h2 ch-serif fw-semibold mb-4">Menuju Hari Bahagia</h2>
                    </div>
                    <div class="row g-3">
                        <div class="col-3 ch-reveal" style="--ch-delay: 0.1s;">
                            <div class="ch-countdown-box">
                                <div class="h2 ch-serif fw-bold ch-gold mb-0" x-text="days">0</div>
                                <div class="small" style="color: var(--ch-muted);">Hari</div>
                            </div>
                        </div>
                        <div class="col-3 ch-reveal" style="--ch-delay: 0.2s;">
                            <div class="ch-countdown-box">
                                <div class="h2 ch-serif fw-bold ch-gold mb-0" x-text="hours">0</div>
                                <div class="small" style="color: var(--ch-muted);">Jam</div>
                            </div>
                        </div>
                        <div class="col-3 ch-reveal" style="--ch-delay: 0.3s;">
                            <div class="ch-countdown-box">
                                <div class="h2 ch-serif fw-bold ch-gold mb-0" x-text="minutes">0</div>
                                <div class="small" style="color: var(--ch-muted);">Menit</div>
                            </div>
                        </div>
                        <div class="col-3 ch-reveal" style="--ch-delay: 0.4s;">
                            <div class="ch-countdown-box">
                                <div class="h2 ch-serif fw-bold ch-gold mb-0" x-text="seconds">0</div>
                                <div class="small" style="color: var(--ch-muted);">Detik</div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- 4. Rangkaian Acara --}}
        @if ($events->isNotEmpty())
            <section class="ch-section">
                <div class="container" style="max-width: 920px;">
                    <div class="text-center mb-5 ch-reveal">
                        <p class="text-uppercase small ch-tracking ch-gold mb-2">Save The Date</p>
                        <h2 class="h1 ch-serif fw-semibold mb-1">Rangkaian Acara</h2>
                        <div class="ch-divider"><i class="bi bi-diamond-fill small"></i></div>
                    </div>

                    <div class="row g-4 justify-content-center">
                        @foreach ($events as $index => $event)
                            @php $mapsUrl = $safeExternalUrl($event->maps_url); @endphp
                            <div class="col-md-6 ch-reveal" style="--ch-delay: {{ number_format(($index % 4) * 0.15, 2) }}s;">
                                <div class="ch-card h-100 p-4 text-center">
                                    <h3 class="h3 ch-serif fw-semibold ch-gold mb-3">{{ $event->event_name }}</h3>
                                    <p class="mb-2 fw-medium">
                                        <i class="bi bi-calendar3 me-2 ch-gold"></i>{{ $event->event_date->translatedFormat('l, d F Y') }}
                                    </p>
                                    <p class="small mb-3" style="color: var(--ch-muted);">
                                        <i class="bi bi-clock me-2 ch-gold"></i>{{ $event->start_time }}{{ $event->end_time ? ' – ' . $event->end_time : '' }} {{ $event->timezone }}
                                    </p>
                                    <p class="fw-semibold mb-1">{{ $event->venue_name }}</p>
                                    <p class="small mb-3" style="color: var(--ch-muted);">{{ $event->address }}</p>
                                    @if ($mapsUrl)
                                        <a href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-warning btn-sm rounded-pill px-3">
                                            <i class="bi bi-geo-alt me-1"></i>Petunjuk Lokasi
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- 5. Love Story --}}
        @if ($showStory && $stories->isNotEmpty())
            <section class="ch-section ch-section-alt">
                <div class="container" style="max-width: 780px;">
                    <div class="text-center mb-5 ch-reveal">
                        <p class="text-uppercase small ch-tracking ch-gold mb-2">Our Story</p>
                        <h2 class="h1 ch-serif fw-semibold mb-1">Perjalanan Cinta</h2>
                        <div class="ch-divider"><i class="bi bi-diamond-fill small"></i></div>
                    </div>

                    <div class="d-flex flex-column gap-3">
                        @foreach ($stories as $index => $story)
                            <div class="ch-card p-4 ch-reveal" style="--ch-delay: {{ number_format(($index % 4) * 0.14, 2) }}s;">
                                @if ($story->story_date)
                                    <div class="small ch-gold fw-semibold mb-1">{{ $story->story_date }}</div>
                                @endif
                                <h3 class="h4 ch-serif fw-semibold mb-2">{{ $story->title }}</h3>
                                <p class="small mb-0" style="color: var(--ch-muted); line-height: 1.75;">{{ $story->description }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- 6. Galeri Lightbox --}}
        @if ($showGallery && $galleries->isNotEmpty())
            <section class="ch-section">
                <div class="container" style="max-width: 960px;">
                    <div class="text-center mb-5 ch-reveal">
                        <p class="text-uppercase small ch-tracking ch-gold mb-2">Gallery</p>
                        <h2 class="h1 ch-serif fw-semibold mb-1">Momen Indah</h2>
                        <div class="ch-divider"><i class="bi bi-diamond-fill small"></i></div>
                    </div>

                    <div class="ch-gallery-grid">
                        @foreach ($galleries as $index => $photo)
                            @php $photoUrl = $toStorageUrl($photo->image_path); @endphp
                            @if ($photoUrl)
                                <div class="ch-gallery-item ch-reveal"
                                     style="--ch-delay: {{ number_format(($index % 4) * 0.12, 2) }}s;"
                                     @click="lightboxUrl = '{{ e($photoUrl) }}'">
                                    <img src="{{ $photoUrl }}" alt="{{ $photo->caption ?? 'Galeri Pernikahan' }}">
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- 7. Digital Gift (Kartu ATM Gelap) --}}
        @if ($showGift && $accounts->isNotEmpty())
            <section class="ch-section ch-section-alt">
                <div class="container" style="max-width: 780px;">
                    <div class="text-center mb-4 ch-reveal">
                        <p class="text-uppercase small ch-tracking ch-gold mb-2">Wedding Gift</p>
                        <h2 class="h1 ch-serif fw-semibold mb-1">Tanda Kasih</h2>
                        <div class="ch-divider"><i class="bi bi-diamond-fill small"></i></div>
                    </div>

                    <div class="row g-3 justify-content-center">
                        @foreach ($accounts as $index => $account)
                            <div class="col-md-6 ch-reveal" style="--ch-delay: {{ number_format(($index % 2) * 0.15, 2) }}s;">
                                <div class="ch-atm-card h-100 d-flex flex-column justify-content-between">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="small text-uppercase ch-tracking ch-gold fw-semibold">{{ $account->bank_name }}</span>
                                        <i class="bi bi-credit-card-2-front fs-4 ch-gold opacity-75"></i>
                                    </div>
                                    <div class="h4 fw-bold mb-1">{{ $account->account_number }}</div>
                                    <div class="small mb-3" style="color: var(--ch-muted);">a.n. {{ $account->account_holder }}</div>
                                    <div>
                                        <button type="button" class="btn btn-outline-warning btn-sm rounded-pill px-3" @click="copyText('{{ e($account->account_number) }}')">
                                            <i class="bi bi-clipboard me-1"></i>Salin Rekening
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- 8. RSVP --}}
        @if ($showRsvp)
            <section class="ch-section">
                <div class="container" style="max-width: 680px;">
                    <div class="text-center mb-4 ch-reveal">
                        <p class="text-uppercase small ch-tracking ch-gold mb-2">Attendance</p>
                        <h2 class="h1 ch-serif fw-semibold mb-1">Konfirmasi Kehadiran</h2>
                        <div class="ch-divider"><i class="bi bi-diamond-fill small"></i></div>
                    </div>
                    <div class="ch-card p-4 ch-reveal">
                        @include('templates.partials._rsvp_form')
                    </div>
                </div>
            </section>
        @endif

        {{-- 9. Ucapan & Doa --}}
        @if ($showComments)
            <section class="ch-section ch-section-alt">
                <div class="container" style="max-width: 720px;">
                    <div class="text-center mb-4 ch-reveal">
                        <p class="text-uppercase small ch-tracking ch-gold mb-2">Wishes</p>
                        <h2 class="h1 ch-serif fw-semibold mb-1">Doa &amp; Ucapan</h2>
                        <div class="ch-divider"><i class="bi bi-diamond-fill small"></i></div>
                    </div>

                    <div class="ch-card p-4 mb-4 ch-reveal">
                        @include('templates.partials._guestbook_form')
                    </div>

                    <div class="d-flex flex-column gap-3">
                        @forelse ($comments as $index => $comment)
                            <div class="ch-card p-3 p-md-4 ch-reveal" style="--ch-delay: {{ number_format(($index % 4) * 0.1, 2) }}s;">
                                <div class="fw-semibold ch-gold mb-1">{{ $comment->guest_name }}</div>
                                <p class="small mb-0" style="color: var(--ch-muted);">{{ $comment->message }}</p>
                            </div>
                        @empty
                            <p class="text-center small ch-reveal" style="color: var(--ch-muted);">Belum ada ucapan yang ditampilkan.</p>
                        @endforelse
                    </div>
                </div>
            </section>
        @endif

        {{-- 10. Penutup --}}
        <footer class="ch-section text-center">
            <div class="container ch-reveal" style="max-width: 680px;">
                <p class="mb-4" style="color: var(--ch-muted); line-height: 1.85;">
                    {{ $settings?->closing_text ?: 'Merupakan suatu kehormatan dan kebahagiaan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir untuk memberikan doa restu.' }}
                </p>
                <h2 class="display-5 ch-serif fw-semibold ch-gold mb-2">{{ $groomLabel }} &amp; {{ $brideLabel }}</h2>
                <div class="small opacity-50">{{ config('app.name') }}</div>
            </div>
        </footer>
    </div>

    {{-- Lightbox Modal --}}
    <div class="ch-lightbox" x-show="lightboxUrl" x-transition.opacity @click="lightboxUrl = null" style="display: none;">
        <img :src="lightboxUrl" alt="Pratinjau Galeri">
    </div>

    {{-- Floating Music Player --}}
    @if ($music)
        <audio x-ref="bgMusic" loop preload="none">
            <source src="{{ $toStorageUrl($music->file_path) }}">
        </audio>
        <button type="button"
                class="ch-music-btn"
                @click="toggleMusic()"
                :aria-label="playing ? 'Jeda musik latar' : 'Putar musik latar'">
            <i class="bi" :class="playing ? 'bi-pause-fill' : 'bi-music-note-beamed'"></i>
        </button>
    @endif
</div>
@endsection

@push('scripts')
    @include('templates.catra-heritage-01._scripts')
@endpush
