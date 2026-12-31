@extends('layouts.invitation')

@section('title', ($invitation?->title ?? 'Romantic Reveal 01') . ' — ' . config('app.name'))
@section('og_title', $invitation?->title ?? 'Romantic Reveal 01')
@section('meta_description', $invitation?->settings?->opening_text ?? 'Undangan Pernikahan Digital')

@push('styles')
    @include('templates.romantic-reveal-01._styles')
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

    $groomLabel = $couple?->groom_nickname ?: ($couple?->groom_name ?: 'Andi');
    $brideLabel = $couple?->bride_nickname ?: ($couple?->bride_name ?: 'Sari');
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
    $firstGalleryUrl = $galleries->first() ? $toStorageUrl($galleries->first()->image_path) : null;
    $coverBg = $toStorageUrl($extra['cover_photo'] ?? null)
        ?? $firstGalleryUrl
        ?? $groomPhotoUrl
        ?? $bridePhotoUrl;
    $closingBg = ($galleries->last() ? $toStorageUrl($galleries->last()->image_path) : null) ?? $coverBg;

    $groomIg = $safeInstagram($couple?->groom_instagram);
    $brideIg = $safeInstagram($couple?->bride_instagram);
@endphp

<div x-data="romanticRevealPlayer('{{ $countdownTarget }}', @json(!empty($isPreview)))" class="template-romantic-reveal-01">
    @if (!empty($isPreview))
        <div class="bg-dark text-warning text-center py-2 px-3 small sticky-top" style="z-index: 1050;">
            <i class="bi bi-eye me-1"></i> Mode Pratinjau Privat — Undangan ini belum dipublikasikan ke umum.
        </div>
    @endif

    {{-- 1. Cover dengan Foto Background & Animasi Nama Muncul Perlahan --}}
    <section class="rr-cover">
        @if ($coverBg)
            <div class="rr-cover-bg" style="background-image: url('{{ e($coverBg) }}');"></div>
        @endif
        <div class="rr-cover-overlay"></div>

        <div class="rr-cover-inner">
            <p class="text-uppercase small rr-tracking rr-accent mb-3 rr-cover-el" style="--rr-delay: 0.25s;">
                The Wedding Of
            </p>

            <h1 class="display-2 rr-serif fw-semibold mb-3 rr-cover-el" style="--rr-delay: 0.6s;">
                {{ $groomLabel }} &amp; {{ $brideLabel }}
            </h1>

            @if ($firstEvent)
                <p class="mb-4 opacity-75 rr-cover-el" style="--rr-delay: 0.95s;">
                    {{ $firstEvent->event_date->translatedFormat('l, d F Y') }}
                </p>
            @endif

            @if ($showGuestName && ($guest || !empty($isPreview)))
                <div class="rr-guest-box rr-cover-el" style="--rr-delay: 1.3s;">
                    <div class="small opacity-75 mb-1">Kepada Yth. Bapak/Ibu/Saudara/i</div>
                    <div class="fw-semibold fs-5">{{ $guest?->guest_name ?? 'Tamu Undangan' }}</div>
                </div>
            @endif

            <div class="rr-cover-el" style="--rr-delay: 1.65s;">
                <button type="button" class="btn rr-btn-open" @click="openInvitation()">
                    <i class="bi bi-envelope-open me-2"></i>Buka Undangan
                </button>
            </div>
        </div>
    </section>

    {{-- Konten Undangan dengan Staggered Reveal --}}
    <div id="invitation-content" x-show="opened" x-transition.opacity.duration.700ms>
        {{-- 2. Pembukaan & Profil Mempelai --}}
        <section class="rr-section">
            <div class="container" style="max-width: 920px;">
                <div class="text-center mb-5 rr-reveal" style="--rr-delay: 0.1s;">
                    <p class="text-uppercase small rr-tracking rr-accent mb-2">Undangan Pernikahan</p>
                    <h2 class="h1 rr-serif fw-semibold mb-2">Assalamu'alaikum &amp; Salam Sejahtera</h2>
                    <div class="rr-divider"></div>
                    <p class="text-muted mx-auto mb-0" style="max-width: 620px; line-height: 1.8;">
                        {{ $settings?->opening_text ?: 'Dengan memohon rahmat dan ridho Tuhan Yang Maha Esa, kami mengundang Bapak/Ibu/Saudara/i untuk menghadiri acara pernikahan kami.' }}
                    </p>
                </div>

                <div class="row g-4 align-items-stretch text-center">
                    <div class="col-md-5 rr-reveal" style="--rr-delay: 0.2s;">
                        <div class="rr-card h-100 p-4">
                            @if ($groomPhotoUrl)
                                <img src="{{ $groomPhotoUrl }}" alt="{{ $couple?->groom_name ?? 'Mempelai Pria' }}" class="rr-avatar mb-3">
                            @endif
                            <h3 class="h3 rr-serif fw-semibold mb-1">{{ $couple?->groom_name ?? 'Nama Mempelai Pria' }}</h3>
                            @if ($couple?->groom_child_order || $couple?->groom_father || $couple?->groom_mother)
                                <p class="text-muted small mb-2">
                                    {{ $couple->groom_child_order ? $couple->groom_child_order . ' dari ' : '' }}
                                    {{ $couple->groom_father ? 'Bapak ' . $couple->groom_father : '' }}
                                    {{ ($couple->groom_father && $couple->groom_mother) ? ' & ' : '' }}
                                    {{ $couple->groom_mother ? 'Ibu ' . $couple->groom_mother : '' }}
                                </p>
                            @endif
                            @if ($groomIg)
                                <a href="{{ $groomIg['url'] }}" target="_blank" rel="noopener noreferrer" class="small text-decoration-none rr-accent">
                                    <i class="bi bi-instagram me-1"></i>{{ '@' . $groomIg['handle'] }}
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="col-md-2 d-flex align-items-center justify-content-center rr-reveal" style="--rr-delay: 0.35s;">
                        <span class="display-4 rr-serif rr-accent">&amp;</span>
                    </div>

                    <div class="col-md-5 rr-reveal" style="--rr-delay: 0.45s;">
                        <div class="rr-card h-100 p-4">
                            @if ($bridePhotoUrl)
                                <img src="{{ $bridePhotoUrl }}" alt="{{ $couple?->bride_name ?? 'Mempelai Wanita' }}" class="rr-avatar mb-3">
                            @endif
                            <h3 class="h3 rr-serif fw-semibold mb-1">{{ $couple?->bride_name ?? 'Nama Mempelai Wanita' }}</h3>
                            @if ($couple?->bride_child_order || $couple?->bride_father || $couple?->bride_mother)
                                <p class="text-muted small mb-2">
                                    {{ $couple->bride_child_order ? $couple->bride_child_order . ' dari ' : '' }}
                                    {{ $couple->bride_father ? 'Bapak ' . $couple->bride_father : '' }}
                                    {{ ($couple->bride_father && $couple->bride_mother) ? ' & ' : '' }}
                                    {{ $couple->bride_mother ? 'Ibu ' . $couple->bride_mother : '' }}
                                </p>
                            @endif
                            @if ($brideIg)
                                <a href="{{ $brideIg['url'] }}" target="_blank" rel="noopener noreferrer" class="small text-decoration-none rr-accent">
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
            <section class="rr-section rr-section-warm">
                <div class="container text-center" style="max-width: 720px;">
                    <div class="rr-reveal">
                        <p class="text-uppercase small rr-tracking rr-accent mb-2">Save The Date</p>
                        <h2 class="h2 rr-serif fw-semibold mb-4">Menuju Hari Bahagia</h2>
                    </div>

                    <div class="row g-3">
                        <div class="col-3 rr-reveal" style="--rr-delay: 0.1s;">
                            <div class="rr-countdown-box">
                                <div class="h2 rr-serif fw-bold mb-0 rr-accent" x-text="days">0</div>
                                <div class="small text-muted">Hari</div>
                            </div>
                        </div>
                        <div class="col-3 rr-reveal" style="--rr-delay: 0.2s;">
                            <div class="rr-countdown-box">
                                <div class="h2 rr-serif fw-bold mb-0 rr-accent" x-text="hours">0</div>
                                <div class="small text-muted">Jam</div>
                            </div>
                        </div>
                        <div class="col-3 rr-reveal" style="--rr-delay: 0.3s;">
                            <div class="rr-countdown-box">
                                <div class="h2 rr-serif fw-bold mb-0 rr-accent" x-text="minutes">0</div>
                                <div class="small text-muted">Menit</div>
                            </div>
                        </div>
                        <div class="col-3 rr-reveal" style="--rr-delay: 0.4s;">
                            <div class="rr-countdown-box">
                                <div class="h2 rr-serif fw-bold mb-0 rr-accent" x-text="seconds">0</div>
                                <div class="small text-muted">Detik</div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- 4. Rangkaian Acara --}}
        @if ($events->isNotEmpty())
            <section class="rr-section">
                <div class="container" style="max-width: 920px;">
                    <div class="text-center mb-5 rr-reveal">
                        <p class="text-uppercase small rr-tracking rr-accent mb-2">Wedding Events</p>
                        <h2 class="h1 rr-serif fw-semibold mb-2">Rangkaian Acara</h2>
                        <div class="rr-divider"></div>
                    </div>

                    <div class="row g-4 justify-content-center">
                        @foreach ($events as $index => $event)
                            @php $mapsUrl = $safeExternalUrl($event->maps_url); @endphp
                            <div class="col-md-6 rr-reveal" style="--rr-delay: {{ number_format(($index % 4) * 0.15, 2) }}s;">
                                <div class="rr-card h-100 p-4 text-center">
                                    <h3 class="h3 rr-serif fw-semibold mb-3">{{ $event->event_name }}</h3>
                                    <p class="mb-2 fw-medium">
                                        <i class="bi bi-calendar3 me-2 rr-accent"></i>{{ $event->event_date->translatedFormat('l, d F Y') }}
                                    </p>
                                    <p class="mb-2 text-muted small">
                                        <i class="bi bi-clock me-2 rr-accent"></i>{{ $event->start_time }}{{ $event->end_time ? ' – ' . $event->end_time : '' }} {{ $event->timezone }}
                                    </p>
                                    <p class="fw-semibold mb-1 mt-3">{{ $event->venue_name }}</p>
                                    <p class="text-muted small mb-3">{{ $event->address }}</p>
                                    @if ($mapsUrl)
                                        <a href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-dark btn-sm rounded-pill px-3">
                                            <i class="bi bi-geo-alt me-1"></i>Buka Google Maps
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
            <section class="rr-section rr-section-warm">
                <div class="container" style="max-width: 780px;">
                    <div class="text-center mb-5 rr-reveal">
                        <p class="text-uppercase small rr-tracking rr-accent mb-2">Our Journey</p>
                        <h2 class="h1 rr-serif fw-semibold mb-2">Kisah Cinta Kami</h2>
                        <div class="rr-divider"></div>
                    </div>

                    <div class="d-flex flex-column gap-3">
                        @foreach ($stories as $index => $story)
                            <div class="rr-card p-4 rr-reveal" style="--rr-delay: {{ number_format(($index % 4) * 0.14, 2) }}s;">
                                @if ($story->story_date)
                                    <div class="small fw-semibold rr-accent mb-1">{{ $story->story_date }}</div>
                                @endif
                                <h3 class="h4 rr-serif fw-semibold mb-2">{{ $story->title }}</h3>
                                <p class="text-muted small mb-0" style="line-height: 1.75;">{{ $story->description }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- 6. Galeri Foto --}}
        @if ($showGallery && $galleries->isNotEmpty())
            <section class="rr-section">
                <div class="container" style="max-width: 960px;">
                    <div class="text-center mb-5 rr-reveal">
                        <p class="text-uppercase small rr-tracking rr-accent mb-2">Moments</p>
                        <h2 class="h1 rr-serif fw-semibold mb-2">Galeri Momen</h2>
                        <div class="rr-divider"></div>
                    </div>

                    <div class="row g-3">
                        @foreach ($galleries as $index => $photo)
                            @php $photoUrl = $toStorageUrl($photo->image_path); @endphp
                            @if ($photoUrl)
                                <div class="col-6 col-md-4 rr-reveal" style="--rr-delay: {{ number_format(($index % 3) * 0.15, 2) }}s;">
                                    <img src="{{ $photoUrl }}" alt="{{ $photo->caption ?? 'Galeri Pernikahan' }}" class="rr-gallery-img shadow-sm">
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- 7. RSVP --}}
        @if ($showRsvp)
            <section class="rr-section rr-section-warm">
                <div class="container" style="max-width: 680px;">
                    <div class="text-center mb-4 rr-reveal">
                        <p class="text-uppercase small rr-tracking rr-accent mb-2">Attendance</p>
                        <h2 class="h1 rr-serif fw-semibold mb-2">Konfirmasi Kehadiran (RSVP)</h2>
                        <div class="rr-divider"></div>
                    </div>

                    <div class="rr-card p-4 rr-reveal" style="--rr-delay: 0.15s;">
                        @include('templates.partials._rsvp_form')
                    </div>
                </div>
            </section>
        @endif

        {{-- 8. Digital Gift --}}
        @if ($showGift && $accounts->isNotEmpty())
            <section class="rr-section">
                <div class="container" style="max-width: 780px;">
                    <div class="text-center mb-4 rr-reveal">
                        <p class="text-uppercase small rr-tracking rr-accent mb-2">Wedding Gift</p>
                        <h2 class="h1 rr-serif fw-semibold mb-2">Tanda Kasih</h2>
                        <div class="rr-divider"></div>
                    </div>

                    <div class="row g-3 justify-content-center">
                        @foreach ($accounts as $index => $account)
                            <div class="col-md-6 rr-reveal" style="--rr-delay: {{ number_format(($index % 2) * 0.15, 2) }}s;">
                                <div class="rr-card p-4 text-center h-100">
                                    <div class="small text-uppercase rr-tracking rr-accent fw-semibold mb-2">{{ $account->bank_name }}</div>
                                    <div class="h4 fw-bold mb-1">{{ $account->account_number }}</div>
                                    <div class="small text-muted mb-3">a.n. {{ $account->account_holder }}</div>
                                    <button type="button" class="btn btn-outline-dark btn-sm rounded-pill px-3" @click="copyText('{{ e($account->account_number) }}')">
                                        <i class="bi bi-clipboard me-1"></i>Salin Nomor
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- 9. Ucapan & Doa --}}
        @if ($showComments)
            <section class="rr-section rr-section-warm">
                <div class="container" style="max-width: 720px;">
                    <div class="text-center mb-4 rr-reveal">
                        <p class="text-uppercase small rr-tracking rr-accent mb-2">Wishes</p>
                        <h2 class="h1 rr-serif fw-semibold mb-2">Ucapan &amp; Doa</h2>
                        <div class="rr-divider"></div>
                    </div>

                    <div class="rr-card p-4 mb-4 rr-reveal" style="--rr-delay: 0.15s;">
                        @include('templates.partials._guestbook_form')
                    </div>

                    <div class="d-flex flex-column gap-3">
                        @forelse ($comments as $index => $comment)
                            <div class="rr-card p-3 p-md-4 rr-reveal" style="--rr-delay: {{ number_format(($index % 4) * 0.1, 2) }}s;">
                                <div class="fw-semibold mb-1">{{ $comment->guest_name }}</div>
                                <p class="text-muted small mb-0">{{ $comment->message }}</p>
                            </div>
                        @empty
                            <p class="text-center text-muted small rr-reveal">Belum ada ucapan yang ditampilkan.</p>
                        @endforelse
                    </div>
                </div>
            </section>
        @endif

        {{-- 10. Penutup --}}
        <footer class="rr-section rr-closing text-center">
            @if ($closingBg)
                <div class="rr-closing-bg" style="background-image: url('{{ e($closingBg) }}');"></div>
            @endif
            <div class="container position-relative" style="max-width: 680px; z-index: 2;">
                <div class="rr-reveal">
                    <p class="opacity-75 mb-4" style="line-height: 1.85;">
                        {{ $settings?->closing_text ?: 'Merupakan suatu kehormatan dan kebahagiaan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir untuk memberikan doa restu.' }}
                    </p>
                    <h2 class="display-5 rr-serif fw-semibold rr-accent mb-2">{{ $groomLabel }} &amp; {{ $brideLabel }}</h2>
                    <div class="small opacity-50">{{ config('app.name') }}</div>
                </div>
            </div>
        </footer>
    </div>

    {{-- Floating Music Player (diputar setelah klik Buka Undangan) --}}
    @if ($music)
        <audio x-ref="bgMusic" loop preload="none">
            <source src="{{ $toStorageUrl($music->file_path) }}">
        </audio>
        <button type="button"
                class="rr-music-btn"
                @click="toggleMusic()"
                :aria-label="playing ? 'Jeda musik latar' : 'Putar musik latar'">
            <i class="bi" :class="playing ? 'bi-pause-fill' : 'bi-music-note-beamed'"></i>
        </button>
    @endif
</div>
@endsection

@push('scripts')
    @include('templates.romantic-reveal-01._scripts')
@endpush
