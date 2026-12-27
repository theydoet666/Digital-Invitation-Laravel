@extends('layouts.invitation')

@section('title', ($invitation?->title ?? 'Editorial Dark 01') . ' — ' . config('app.name'))
@section('og_title', $invitation?->title ?? 'Editorial Dark 01')
@section('meta_description', $invitation?->settings?->opening_text ?? 'Undangan Pernikahan Digital')

@push('styles')
    @include('templates.editorial-dark-01._styles')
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

    $groomShort = $couple?->groom_nickname ?: ($couple?->groom_name ?: 'Jeffry');
    $brideShort = $couple?->bride_nickname ?: ($couple?->bride_name ?: 'Widi');
    $groomInitial = mb_strtoupper(mb_substr(trim($groomShort), 0, 1)) ?: 'G';
    $brideInitial = mb_strtoupper(mb_substr(trim($brideShort), 0, 1)) ?: 'B';

    $firstEvent = $events->first();
    $countdownTarget = $firstEvent
        ? $firstEvent->event_date->format('Y-m-d') . 'T' . $firstEvent->start_time
        : now()->addDays(45)->format('Y-m-d\TH:i:s');

    $displayDateLong = $firstEvent
        ? $firstEvent->event_date->translatedFormat('d F Y')
        : now()->addDays(45)->translatedFormat('d F Y');
    $displayDateShort = $firstEvent
        ? $firstEvent->event_date->format('d – m – y')
        : now()->addDays(45)->format('d – m – y');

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

    $galleryUrls = $galleries->map(fn ($item) => [
        'url' => $toStorageUrl($item->image_path),
        'caption' => $item->caption ?? '',
    ])->filter(fn ($item) => !empty($item['url']))->values();

    $heroSlides = $galleryUrls->pluck('url')->take(4)->values();
    if ($heroSlides->isEmpty()) {
        $heroSlides = collect([$groomPhotoUrl, $bridePhotoUrl])->filter()->values();
    }

    $coverBg = $toStorageUrl($extra['cover_photo'] ?? null)
        ?? $heroSlides->first()
        ?? $groomPhotoUrl
        ?? $bridePhotoUrl;
    $eventBg = $galleryUrls->get(1)['url'] ?? $bridePhotoUrl ?? $coverBg;
    $rsvpBg = $galleryUrls->get(2)['url'] ?? $groomPhotoUrl ?? $coverBg;
    $wishBg = $galleryUrls->get(3)['url'] ?? $bridePhotoUrl ?? $coverBg;
    $closingBg = $galleryUrls->last()['url'] ?? $coverBg;

    $groomIg = $safeInstagram($couple?->groom_instagram);
    $brideIg = $safeInstagram($couple?->bride_instagram);

    $quoteText = $settings?->opening_text
        ?: 'Semoga ikatan suci ini senantiasa dipenuhi kasih sayang, saling menghormati, kedamaian, dan keberkahan sepanjang perjalanan hidup bersama.';
    $quoteSource = trim((string) ($extra['quote_source'] ?? ''));
    $eventGreeting = trim((string) ($extra['event_greeting'] ?? ''));
    $eventIntro = trim((string) ($extra['event_intro'] ?? 'Dengan penuh rasa syukur, kami bermaksud mengundang Bapak/Ibu/Saudara/i untuk berkenan hadir dan memberikan doa restu pada acara pernikahan kami:'));
    $closingText = $settings?->closing_text
        ?: 'Merupakan suatu kehormatan dan kebahagiaan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir untuk memberikan doa restu.';

    $commentsPayload = $comments->map(fn ($comment) => [
        'id' => $comment->id,
        'guest_name' => $comment->guest_name,
        'message' => $comment->message,
        'time_ago' => $comment->approved_at?->diffForHumans()
            ?? $comment->created_at?->diffForHumans()
            ?? '',
    ])->values()->all();

    $hasInteractionFeedback = session('success')
        || $errors->getBag('rsvp')->any()
        || $errors->getBag('guestbook')->any();

    $startOpened = !empty($isPreview) || $hasInteractionFeedback;
    $playerConfig = [
        'countdownTarget' => $countdownTarget,
        'slidesCount' => max(1, $heroSlides->count()),
        'galleryItems' => $galleryUrls->all(),
        'comments' => $commentsPayload,
        'startOpened' => $startOpened,
        'skipPreloader' => $startOpened,
    ];
@endphp

<div class="template-editorial-dark-01"
     x-data="editorialDarkInvitation(@js($playerConfig))"
     x-cloak>

    {{-- Preloader ringan --}}
    <div class="ed-preloader" :class="{ 'is-hidden': !loading }" aria-hidden="true">
        <div class="ed-preloader-percent" x-text="loadPercent + '%'">12%</div>
        <div class="ed-preloader-title">Wedding {{ $groomShort }} &amp; {{ $brideShort }}</div>
        <div class="ed-preloader-bar">
            <span :style="'width: ' + loadPercent + '%'"></span>
        </div>
    </div>

    <div class="ed-shell">
        {{-- Desktop Left Static Showcase Panel (solves desktop black/broken layout) --}}
        <aside class="ed-desktop-showcase" aria-hidden="true">
            @if ($coverBg)
                <div class="ed-desktop-showcase-bg" style="background-image: url('{{ $coverBg }}');"></div>
            @else
                <div class="ed-desktop-showcase-bg ed-bg-fallback"></div>
            @endif
            <div class="ed-desktop-showcase-overlay"></div>

            <div class="ed-desktop-showcase-content">
                <div class="ed-monogram">
                    <svg viewBox="0 0 82 112" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M5 107V41C5 21.1177 21.1177 5 41 5C60.8823 5 77 21.1177 77 41V107H5Z" stroke="rgba(255,255,255,0.75)" stroke-width="1"/>
                        <path d="M10 102V41C10 23.8792 23.8792 10 41 10C58.1208 10 72 23.8792 72 41V102H10Z" stroke="rgba(200,173,127,0.55)" stroke-width="0.75"/>
                    </svg>
                    <div class="ed-monogram-initials">
                        <span>{{ $groomInitial }}</span>
                        <span class="ed-monogram-line"></span>
                        <span>{{ $brideInitial }}</span>
                    </div>
                </div>
                <div class="ed-cover-date mb-2">The Wedding Celebration</div>
                <div class="ed-cover-title" style="font-size: 2.5rem;">{{ $groomShort }} &amp; {{ $brideShort }}</div>
                <div class="ed-cover-date">{{ $displayDateLong }}</div>
            </div>
        </aside>

        {{-- Main Mobile-Editorial Column (centered on tablet, anchored right on desktop split-screen) --}}
        <main class="ed-mobile-frame mx-auto mx-lg-0">
            @if (!empty($isPreview))
                <div class="ed-preview-bar">
                    <i class="bi bi-eye me-1"></i> Mode Pratinjau Privat — Undangan belum dipublikasikan ke umum.
                </div>
            @endif

            {{-- 1. Full-Screen Cover Overlay --}}
            <section class="ed-cover" :class="{ 'is-opened': opened }" aria-label="Sampul Undangan">
                @if ($coverBg)
                    <div class="ed-cover-bg" style="background-image: url('{{ $coverBg }}');"></div>
                @else
                    <div class="ed-cover-bg ed-bg-fallback"></div>
                @endif
                <div class="ed-bg-overlay"></div>

                <div class="ed-layer pt-3">
                    <div class="ed-monogram">
                        <svg viewBox="0 0 82 112" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <path d="M5 107V41C5 21.1177 21.1177 5 41 5C60.8823 5 77 21.1177 77 41V107H5Z" stroke="rgba(255,255,255,0.85)" stroke-width="1.1"/>
                            <path d="M10 102V41C10 23.8792 23.8792 10 41 10C58.1208 10 72 23.8792 72 41V102H10Z" stroke="rgba(200,173,127,0.65)" stroke-width="0.8"/>
                        </svg>
                        <div class="ed-monogram-initials">
                            <span>{{ $groomInitial }}</span>
                            <span class="ed-monogram-line"></span>
                            <span>{{ $brideInitial }}</span>
                        </div>
                    </div>
                    <h1 class="ed-cover-title">{{ $groomShort }} &amp; {{ $brideShort }}</h1>
                    <div class="ed-cover-date">{{ $displayDateLong }}</div>
                </div>

                <div class="ed-layer pb-2">
                    @if ($showGuestName && ($guest || !empty($isPreview)))
                        <div class="ed-guest-label">Kepada Bpk/Ibu/Saudara/i</div>
                        <div class="ed-guest-name">{{ $guest?->guest_name ?? 'Tamu Undangan' }}</div>
                    @endif
                    <button type="button" class="ed-btn-outline" @click="openInvitation()">
                        <i class="bi bi-envelope-open"></i> Open Invitation
                    </button>
                </div>
            </section>

            {{-- 2. Hero Slideshow --}}
            <section class="ed-hero">
                @if ($heroSlides->isNotEmpty())
                    @foreach ($heroSlides as $idx => $slideUrl)
                        <div class="ed-hero-slide"
                             :class="{ 'is-active': activeSlide === {{ $idx }} }"
                             style="background-image: url('{{ $slideUrl }}');"></div>
                    @endforeach
                @else
                    <div class="ed-hero-slide is-active ed-bg-fallback"></div>
                @endif
                <div class="ed-bg-overlay"></div>

                <div class="ed-layer ed-reveal">
                    <div class="ed-cover-date mb-2">The Wedding Of</div>
                    <h2 class="ed-hero-name">{{ $groomShort }} &amp; {{ $brideShort }}</h2>
                    <div class="ed-hero-date">{{ $displayDateShort }}</div>
                </div>
            </section>

            {{-- 3. Quote / Verse Section --}}
            <section class="ed-section">
                <div class="ed-reveal">
                    <span class="ed-quote-mark" aria-hidden="true">
                        <svg width="28" height="22" viewBox="0 0 28 22" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                            <path d="M11.6 0L6.8 11.4H11.4V22H0V12.2L5.6 0H11.6ZM27.6 0L22.8 11.4H27.4V22H16V12.2L21.6 0H27.6Z"/>
                        </svg>
                    </span>
                    <p class="ed-quote-text">&ldquo;{{ $quoteText }}&rdquo;</p>
                    @if ($quoteSource !== '')
                        <div class="ed-quote-source">{{ $quoteSource }}</div>
                    @endif
                </div>
            </section>

            {{-- 4. Bride & Groom Full-Bleed Portrait Cards --}}
            <section aria-label="Profil Mempelai">
                {{-- Mempelai Pria --}}
                <div class="ed-couple-card">
                    @if ($groomPhotoUrl)
                        <div class="ed-section-bg" style="background-image: url('{{ $groomPhotoUrl }}');"></div>
                    @else
                        <div class="ed-section-bg ed-bg-fallback"></div>
                    @endif
                    <div class="ed-bg-overlay-deep"></div>

                    <div class="ed-layer ed-reveal">
                        <div class="ed-couple-role">The Groom</div>
                        <h3 class="ed-couple-name">{{ $couple?->groom_name ?? 'Nama Mempelai Pria' }}</h3>
                        @if ($couple?->groom_child_order || $couple?->groom_father || $couple?->groom_mother)
                            <p class="ed-couple-meta">
                                @if ($couple->groom_child_order)
                                    {{ $couple->groom_child_order }} dari pasangan<br>
                                @endif
                                @if ($couple->groom_father || $couple->groom_mother)
                                    {{ $couple->groom_father ? 'Bapak ' . $couple->groom_father : '' }}
                                    {{ ($couple->groom_father && $couple->groom_mother) ? ' & ' : '' }}
                                    {{ $couple->groom_mother ? 'Ibu ' . $couple->groom_mother : '' }}
                                @endif
                            </p>
                        @endif
                        @if (!empty($extra['groom_address']))
                            <p class="ed-couple-meta mb-3" style="font-size: 0.72rem; opacity: 0.78;">{{ $extra['groom_address'] }}</p>
                        @endif
                        @if ($groomIg)
                            <a href="{{ $groomIg['url'] }}" target="_blank" rel="noopener noreferrer" class="ed-ig-link">
                                <i class="bi bi-instagram"></i> {{ $groomIg['handle'] }}
                            </a>
                        @endif
                    </div>
                </div>

                {{-- Mempelai Wanita --}}
                <div class="ed-couple-card">
                    @if ($bridePhotoUrl)
                        <div class="ed-section-bg" style="background-image: url('{{ $bridePhotoUrl }}');"></div>
                    @else
                        <div class="ed-section-bg ed-bg-fallback"></div>
                    @endif
                    <div class="ed-bg-overlay-deep"></div>

                    <div class="ed-layer ed-reveal">
                        <div class="ed-couple-role">The Bride</div>
                        <h3 class="ed-couple-name">{{ $couple?->bride_name ?? 'Nama Mempelai Wanita' }}</h3>
                        @if ($couple?->bride_child_order || $couple?->bride_father || $couple?->bride_mother)
                            <p class="ed-couple-meta">
                                @if ($couple->bride_child_order)
                                    {{ $couple->bride_child_order }} dari pasangan<br>
                                @endif
                                @if ($couple->bride_father || $couple->bride_mother)
                                    {{ $couple->bride_father ? 'Bapak ' . $couple->bride_father : '' }}
                                    {{ ($couple->bride_father && $couple->bride_mother) ? ' & ' : '' }}
                                    {{ $couple->bride_mother ? 'Ibu ' . $couple->bride_mother : '' }}
                                @endif
                            </p>
                        @endif
                        @if (!empty($extra['bride_address']))
                            <p class="ed-couple-meta mb-3" style="font-size: 0.72rem; opacity: 0.78;">{{ $extra['bride_address'] }}</p>
                        @endif
                        @if ($brideIg)
                            <a href="{{ $brideIg['url'] }}" target="_blank" rel="noopener noreferrer" class="ed-ig-link">
                                <i class="bi bi-instagram"></i> {{ $brideIg['handle'] }}
                            </a>
                        @endif
                    </div>
                </div>
            </section>

            {{-- 5. Event Details & Countdown --}}
            <section class="ed-section-photo">
                @if ($eventBg)
                    <div class="ed-section-bg" style="background-image: url('{{ $eventBg }}');"></div>
                @else
                    <div class="ed-section-bg ed-bg-fallback"></div>
                @endif
                <div class="ed-bg-overlay-deep"></div>

                <div class="ed-layer ed-reveal">
                    <svg width="56" height="14" viewBox="0 0 56 14" fill="none" class="mb-3" aria-hidden="true">
                        <path d="M1 7H20M36 7H55M28 1L34 7L28 13L22 7L28 1Z" stroke="rgba(200,173,127,0.85)" stroke-width="1"/>
                    </svg>

                    @if ($eventGreeting !== '')
                        <h2 class="ed-font-serif mb-3" style="font-size: 1.55rem; font-style: italic; color: #ffffff;">{{ $eventGreeting }}</h2>
                    @else
                        <h2 class="ed-section-title mb-3">Save The Date</h2>
                    @endif

                    <p class="mb-0" style="color: rgba(255,255,255,0.86); font-size: 0.78rem; line-height: 1.7;">
                        {{ $eventIntro }}
                    </p>

                    <div class="ed-divider"></div>

                    @if ($events->isEmpty())
                        <p style="color: rgba(255,255,255,0.68); font-size: 0.8rem;">Detail acara pernikahan akan ditampilkan di sini.</p>
                    @else
                        @foreach ($events as $event)
                            @php $mapsUrl = $safeExternalUrl($event->maps_url); @endphp
                            <div class="{{ !$loop->last ? 'mb-4 pb-3 border-bottom border-secondary border-opacity-25' : '' }}">
                                <div class="ed-font-display mb-2" style="color: var(--ed-gold); font-size: 0.95rem; letter-spacing: 0.16em;">
                                    {{ $event->event_name }}
                                </div>
                                <div class="ed-font-serif fw-semibold mb-1" style="font-size: 1.3rem;">
                                    {{ $event->event_date->translatedFormat('l, d F Y') }}
                                </div>
                                <div class="mb-2" style="color: rgba(255,255,255,0.86); font-size: 0.78rem; letter-spacing: 0.06em;">
                                    Waktu: {{ $event->start_time }}{{ $event->end_time ? ' – ' . $event->end_time : ' – Selesai' }} ({{ $event->timezone }})
                                </div>
                                <div class="fw-semibold mb-1" style="font-size: 0.84rem;">{{ $event->venue_name }}</div>
                                <p class="mb-3" style="color: rgba(255,255,255,0.76); font-size: 0.75rem; line-height: 1.6;">
                                    {{ $event->address }}
                                </p>
                                @if ($mapsUrl)
                                    <a href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer" class="ed-btn-outline ed-btn-outline-sm">
                                        <i class="bi bi-geo-alt"></i> Maps Lokasi
                                    </a>
                                @endif
                            </div>
                        @endforeach
                    @endif

                    @if ($showCountdown)
                        <div class="ed-countdown" aria-label="Hitung Mundur Acara">
                            <div class="ed-countdown-item">
                                <div class="ed-countdown-value" x-text="days">00</div>
                                <div class="ed-countdown-label">Days</div>
                            </div>
                            <div class="ed-countdown-item">
                                <div class="ed-countdown-value" x-text="hours">00</div>
                                <div class="ed-countdown-label">Hours</div>
                            </div>
                            <div class="ed-countdown-item">
                                <div class="ed-countdown-value" x-text="minutes">00</div>
                                <div class="ed-countdown-label">Minutes</div>
                            </div>
                            <div class="ed-countdown-item">
                                <div class="ed-countdown-value" x-text="seconds">00</div>
                                <div class="ed-countdown-label">Seconds</div>
                            </div>
                        </div>
                    @endif

                    <div class="ed-divider"></div>
                    <p class="mb-0" style="color: rgba(255,255,255,0.78); font-size: 0.74rem; line-height: 1.7;">
                        Atas kehadiran dan doa restu Bapak/Ibu/Saudara/i kami ucapkan terima kasih.
                    </p>
                </div>
            </section>

            {{-- 6. Love Story (ditampilkan jika fitur aktif & ada data) --}}
            @if ($showStory && $stories->isNotEmpty())
                <section class="ed-section">
                    <div class="ed-reveal">
                        <div class="ed-cover-date mb-1" style="color: var(--ed-gold);">Our Journey</div>
                        <h2 class="ed-section-title mb-4">Love Story</h2>

                        <div class="mt-4">
                            @foreach ($stories as $story)
                                <div class="ed-story-item">
                                    <div style="color: var(--ed-gold); font-size: 0.66rem; letter-spacing: 0.18em; text-transform: uppercase;">
                                        {{ $story->story_date }}
                                    </div>
                                    <h3 class="ed-font-serif mt-1 mb-1" style="font-size: 1.25rem; color: #ffffff;">{{ $story->title }}</h3>
                                    <p class="mb-0" style="color: rgba(255,255,255,0.75); font-size: 0.76rem; line-height: 1.65;">
                                        {{ $story->description }}
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif

            {{-- 7. Photo Gallery + Lightbox --}}
            @if ($showGallery && $galleryUrls->isNotEmpty())
                <section class="ed-section">
                    <div class="ed-reveal-zoom">
                        <div class="ed-cover-date mb-1" style="color: var(--ed-gold);">Our Pre-Wedding</div>
                        <h2 class="ed-section-title mb-4">Celebration</h2>

                        <div class="ed-gallery-grid">
                            @foreach ($galleryUrls as $index => $photo)
                                <button type="button"
                                        class="ed-gallery-item {{ $index % 3 === 0 ? 'is-wide' : '' }}"
                                        @click="openLightbox({{ $index }})"
                                        aria-label="Lihat foto {{ $index + 1 }}">
                                    <img src="{{ $photo['url'] }}"
                                         alt="{{ $photo['caption'] !== '' ? $photo['caption'] : 'Foto galeri ' . ($index + 1) }}"
                                         loading="lazy">
                                </button>
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif

            {{-- 8. RSVP Form --}}
            @if ($showRsvp)
                <section id="rsvp" class="ed-section-photo">
                    @if ($rsvpBg)
                        <div class="ed-section-bg" style="background-image: url('{{ $rsvpBg }}');"></div>
                    @else
                        <div class="ed-section-bg ed-bg-fallback"></div>
                    @endif
                    <div class="ed-bg-overlay-deep"></div>

                    <div class="ed-layer ed-reveal">
                        <h2 class="ed-section-title">RSVP</h2>
                        <p class="mb-4" style="color: rgba(255,255,255,0.74); font-size: 0.74rem; line-height: 1.6;">
                            *Diharapkan para tamu undangan agar mengisi daftar kehadiran di bawah ini.
                        </p>

                        @if (session('success'))
                            <div class="ed-alert-success" role="alert">
                                <i class="bi bi-check-circle me-1"></i>{{ session('success') }}
                            </div>
                        @endif

                        @include('templates.editorial-dark-01._rsvp_form')
                    </div>
                </section>
            @endif

            {{-- 9. Wedding Gift / Digital Envelope --}}
            @if ($showGift && $accounts->isNotEmpty())
                <section class="ed-section">
                    <div class="ed-reveal">
                        <h2 class="ed-section-title">Wedding Gift</h2>
                        <p class="mb-4" style="color: rgba(255,255,255,0.72); font-size: 0.74rem; line-height: 1.65;">
                            *Tanpa mengurangi rasa hormat, bagi Anda yang ingin memberikan tanda kasih dan hadiah, dapat melalui rekening berikut:
                        </p>

                        @foreach ($accounts as $idx => $account)
                            <div class="ed-atm-card">
                                <div class="d-flex justify-content-between align-items-center mb-4">
                                    <span class="ed-atm-bank">{{ $account->bank_name }}</span>
                                    <svg width="32" height="24" viewBox="0 0 32 24" fill="none" aria-hidden="true">
                                        <rect x="0.75" y="0.75" width="30.5" height="22.5" rx="4" stroke="rgba(200,173,127,0.7)" stroke-width="1"/>
                                        <path d="M10 1V23M22 1V23M1 9H31M1 15H31" stroke="rgba(200,173,127,0.35)" stroke-width="0.75"/>
                                    </svg>
                                </div>
                                <div class="ed-atm-label">Nomor Rekening</div>
                                <div class="ed-atm-number">{{ $account->account_number }}</div>
                                <div class="ed-atm-label">Atas Nama</div>
                                <div class="ed-atm-holder mb-3">{{ $account->account_holder }}</div>
                                <button type="button"
                                        class="ed-btn-outline ed-btn-outline-sm"
                                        @click="copyAccount(@js($account->account_number), {{ $idx }})">
                                    <i class="bi" :class="copiedIndex === {{ $idx }} ? 'bi-check2' : 'bi-clipboard'"></i>
                                    <span x-text="copiedIndex === {{ $idx }} ? 'Tersalin!' : 'Copy No Rekening'">Copy No Rekening</span>
                                </button>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- 10. Wedding Wish / Guestbook (paginated 5 per page, XSS-safe via x-text) --}}
            @if ($showComments)
                <section id="guestbook" class="ed-section-photo">
                    @if ($wishBg)
                        <div class="ed-section-bg" style="background-image: url('{{ $wishBg }}');"></div>
                    @else
                        <div class="ed-section-bg ed-bg-fallback"></div>
                    @endif
                    <div class="ed-bg-overlay-deep"></div>

                    <div class="ed-layer ed-reveal">
                        <h2 class="ed-section-title">Wedding Wish</h2>
                        <p class="mb-4" style="color: rgba(255,255,255,0.78); font-size: 0.76rem;">
                            Berikan Doa dan Ucapan Kepada Mempelai
                        </p>

                        <div class="ed-wish-box">
                            <div class="ed-wish-count">
                                <span x-text="comments.length">{{ count($commentsPayload) }}</span> Ucapan
                            </div>

                            @if (session('success') && !$showRsvp)
                                <div class="ed-alert-success" role="alert">
                                    <i class="bi bi-check-circle me-1"></i>{{ session('success') }}
                                </div>
                            @endif

                            @include('templates.editorial-dark-01._guestbook_form')

                            <template x-if="comments.length === 0">
                                <p class="mb-0 mt-3 text-center" style="color: rgba(255,255,255,0.52); font-size: 0.75rem;">
                                    Belum ada ucapan yang ditampilkan.
                                </p>
                            </template>

                            <template x-for="item in pagedComments" :key="item.id">
                                <div class="ed-comment-item">
                                    <div class="ed-comment-author" x-text="item.guest_name"></div>
                                    <div class="ed-comment-body" x-text="item.message"></div>
                                    <div class="ed-comment-time" x-show="item.time_ago">
                                        <i class="bi bi-clock me-1"></i><span x-text="item.time_ago"></span>
                                    </div>
                                </div>
                            </template>

                            <div class="ed-pagination" x-show="totalCommentPages > 1">
                                <button type="button"
                                        class="ed-page-btn"
                                        @click="goToCommentPage(commentPage - 1)"
                                        :disabled="commentPage <= 1">
                                    &larr; Prev
                                </button>
                                <template x-for="page in totalCommentPages" :key="page">
                                    <button type="button"
                                            class="ed-page-btn"
                                            :class="{ 'is-active': commentPage === page }"
                                            @click="goToCommentPage(page)"
                                            x-text="page"></button>
                                </template>
                                <button type="button"
                                        class="ed-page-btn"
                                        @click="goToCommentPage(commentPage + 1)"
                                        :disabled="commentPage >= totalCommentPages">
                                    Next &rarr;
                                </button>
                            </div>
                        </div>
                    </div>
                </section>
            @endif

            {{-- 11. Closing / Thank You & Footer --}}
            <footer class="ed-closing">
                @if ($closingBg)
                    <div class="ed-section-bg" style="background-image: url('{{ $closingBg }}');"></div>
                @else
                    <div class="ed-section-bg ed-bg-fallback"></div>
                @endif
                <div class="ed-bg-overlay"></div>

                <div class="ed-layer ed-reveal">
                    <div class="ed-closing-script">Terima Kasih</div>
                    <p class="mb-3" style="color: rgba(255,255,255,0.82); font-size: 0.76rem; line-height: 1.7;">
                        {{ $closingText }}
                    </p>
                    <div class="ed-font-display mb-3" style="font-size: 1.05rem; letter-spacing: 0.2em;">
                        {{ $groomShort }} &amp; {{ $brideShort }}
                    </div>
                    <div class="ed-divider-short"></div>
                    <div style="color: rgba(255,255,255,0.52); font-size: 0.65rem; letter-spacing: 0.14em; text-transform: uppercase;">
                        Digital Invitation by {{ config('app.name') }}
                    </div>
                </div>
            </footer>
        </main>
    </div>

    {{-- Gallery Lightbox --}}
    <div class="ed-lightbox"
         x-show="lightboxOpen"
         x-transition.opacity
         @click.self="closeLightbox()"
         role="dialog"
         aria-modal="true"
         aria-label="Pratinjau Foto Galeri">
        <div class="ed-lightbox-top">
            <span x-text="(lightboxIndex + 1) + ' / ' + galleryItems.length"></span>
            <button type="button" class="ed-lightbox-btn" @click="closeLightbox()" aria-label="Tutup">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <template x-if="currentPhoto">
            <div class="text-center">
                <img :src="currentPhoto.url" :alt="currentPhoto.caption || 'Foto Galeri'">
                <div class="ed-lightbox-caption" x-show="currentPhoto.caption" x-text="currentPhoto.caption"></div>
            </div>
        </template>

        <div class="d-flex gap-3 mt-4" x-show="galleryItems.length > 1">
            <button type="button" class="ed-lightbox-btn" @click="prevPhoto()" aria-label="Foto sebelumnya">
                <i class="bi bi-chevron-left"></i>
            </button>
            <button type="button" class="ed-lightbox-btn" @click="nextPhoto()" aria-label="Foto berikutnya">
                <i class="bi bi-chevron-right"></i>
            </button>
        </div>
    </div>

    {{-- Floating Music Player --}}
    @if ($music)
        <audio x-ref="bgMusic" loop preload="none">
            <source src="{{ $toStorageUrl($music->file_path) }}">
        </audio>
        <button type="button"
                class="ed-music-btn"
                :class="{ 'is-playing': playing }"
                x-show="opened"
                @click="toggleMusic()"
                aria-label="Putar atau Jeda Musik">
            <i class="bi" :class="playing ? 'bi-music-note-beamed' : 'bi-volume-mute-fill'"></i>
        </button>
    @endif
</div>
@endsection

@push('scripts')
    @include('templates.editorial-dark-01._scripts')
@endpush
