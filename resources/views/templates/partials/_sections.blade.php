@php
    $couple = $invitation?->couple;
    $events = $invitation?->events ?? collect();
    $stories = $invitation?->stories ?? collect();
    $galleries = $invitation?->galleries ?? collect();
    $settings = $invitation?->settings;
    $music = ($features['music'] ?? false) ? $invitation?->music->firstWhere('is_active', true) : null;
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
@endphp

<div x-data="invitationPlayer('{{ $countdownTarget }}')" class="{{ $themeWrapperClass ?? '' }}">
    @if (!empty($isPreview))
        <div class="bg-dark text-warning text-center py-2 px-3 small sticky-top">
            <i class="bi bi-eye me-1"></i> Mode Pratinjau Privat — Undangan ini belum dipublikasikan ke umum.
        </div>
    @endif

    {{-- 1. Cover --}}
    <section class="min-vh-100 d-flex align-items-center justify-content-center text-center px-3 py-5 {{ $themeCoverClass ?? 'bg-forest text-light' }}">
        <div class="container" style="max-width: 680px;">
            <p class="text-uppercase small tracking-wide mb-3 {{ $themeAccentText ?? 'text-gold' }}">The Wedding Of</p>
            <h1 class="display-3 font-serif fw-bold mb-3">{{ $groomLabel }} &amp; {{ $brideLabel }}</h1>
            @if ($firstEvent)
                <p class="mb-4 opacity-75">{{ $firstEvent->event_date->translatedFormat('l, d F Y') }}</p>
            @endif

            @if ($showGuestName && ($guest || !empty($isPreview)))
                <div class="p-3 rounded-3 border border-opacity-25 mb-4 mx-auto" style="max-width: 380px; background: rgba(255,255,255,0.06);">
                    <div class="small opacity-75 mb-1">Kepada Yth. Bapak/Ibu/Saudara/i</div>
                    <div class="fw-semibold fs-5">{{ $guest?->guest_name ?? 'Tamu Undangan' }}</div>
                </div>
            @endif

            <button type="button" class="btn {{ $themeButtonClass ?? 'btn-gold' }} btn-lg px-4" @click="openInvitation()">
                <i class="bi bi-envelope-open me-2"></i>Buka Undangan
            </button>
        </div>
    </section>

    {{-- Konten Undangan --}}
    <div id="invitation-content" x-show="opened" x-transition>
        {{-- 2. Pembukaan & 3. Profil Mempelai --}}
        <section class="py-5 {{ $themeSectionLight ?? 'bg-white' }}">
            <div class="container py-lg-4" style="max-width: 900px;">
                <div class="text-center mb-5">
                    <h2 class="font-serif fw-bold mb-3 {{ $themeHeadingClass ?? 'text-primary' }}">Assalamu'alaikum &amp; Salam Sejahtera</h2>
                    <p class="text-muted mx-auto mb-0" style="max-width: 620px;">
                        {{ $settings?->opening_text ?: 'Dengan memohon rahmat dan ridho Tuhan Yang Maha Esa, kami mengundang Bapak/Ibu/Saudara/i untuk menghadiri acara pernikahan kami.' }}
                    </p>
                </div>

                <div class="row g-4 align-items-center text-center">
                    <div class="col-md-5">
                        <div class="card border-0 shadow-sm h-100 p-4">
                            @if ($couple?->groom_photo)
                                <img src="{{ asset('storage/' . $couple->groom_photo) }}" alt="{{ $couple->groom_name }}" class="rounded-circle mx-auto mb-3 object-fit-cover" style="width: 140px; height: 140px;">
                            @endif
                            <h3 class="h4 font-serif fw-bold mb-1">{{ $couple?->groom_name ?? 'Nama Mempelai Pria' }}</h3>
                            @if ($couple?->groom_child_order || $couple?->groom_father || $couple?->groom_mother)
                                <p class="text-muted small mb-2">
                                    {{ $couple->groom_child_order ? $couple->groom_child_order . ' dari ' : '' }}
                                    {{ $couple->groom_father ? 'Bapak ' . $couple->groom_father : '' }}
                                    {{ ($couple->groom_father && $couple->groom_mother) ? ' & ' : '' }}
                                    {{ $couple->groom_mother ? 'Ibu ' . $couple->groom_mother : '' }}
                                </p>
                            @endif
                            @if ($couple?->groom_instagram)
                                <div class="small text-muted"><i class="bi bi-instagram me-1"></i>{{ $couple->groom_instagram }}</div>
                            @endif
                        </div>
                    </div>

                    <div class="col-md-2">
                        <span class="display-4 font-serif {{ $themeAccentText ?? 'text-gold' }}">&amp;</span>
                    </div>

                    <div class="col-md-5">
                        <div class="card border-0 shadow-sm h-100 p-4">
                            @if ($couple?->bride_photo)
                                <img src="{{ asset('storage/' . $couple->bride_photo) }}" alt="{{ $couple->bride_name }}" class="rounded-circle mx-auto mb-3 object-fit-cover" style="width: 140px; height: 140px;">
                            @endif
                            <h3 class="h4 font-serif fw-bold mb-1">{{ $couple?->bride_name ?? 'Nama Mempelai Wanita' }}</h3>
                            @if ($couple?->bride_child_order || $couple?->bride_father || $couple?->bride_mother)
                                <p class="text-muted small mb-2">
                                    {{ $couple->bride_child_order ? $couple->bride_child_order . ' dari ' : '' }}
                                    {{ $couple->bride_father ? 'Bapak ' . $couple->bride_father : '' }}
                                    {{ ($couple->bride_father && $couple->bride_mother) ? ' & ' : '' }}
                                    {{ $couple->bride_mother ? 'Ibu ' . $couple->bride_mother : '' }}
                                </p>
                            @endif
                            @if ($couple?->bride_instagram)
                                <div class="small text-muted"><i class="bi bi-instagram me-1"></i>{{ $couple->bride_instagram }}</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- 4. Countdown --}}
        @if ($showCountdown)
            <section class="py-5 {{ $themeCoverClass ?? 'bg-forest text-light' }} text-center">
                <div class="container" style="max-width: 720px;">
                    <h2 class="h4 font-serif fw-bold mb-4">Menghitung Hari Bahagia</h2>
                    <div class="row g-3 justify-content-center">
                        <div class="col-3">
                            <div class="p-3 rounded bg-white text-dark shadow-sm">
                                <div class="fs-2 fw-bold font-serif" x-text="days">0</div>
                                <div class="small text-muted">Hari</div>
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="p-3 rounded bg-white text-dark shadow-sm">
                                <div class="fs-2 fw-bold font-serif" x-text="hours">0</div>
                                <div class="small text-muted">Jam</div>
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="p-3 rounded bg-white text-dark shadow-sm">
                                <div class="fs-2 fw-bold font-serif" x-text="minutes">0</div>
                                <div class="small text-muted">Menit</div>
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="p-3 rounded bg-white text-dark shadow-sm">
                                <div class="fs-2 fw-bold font-serif" x-text="seconds">0</div>
                                <div class="small text-muted">Detik</div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- 5. Acara --}}
        <section class="py-5 {{ $themeSectionWarm ?? 'bg-warm' }}">
            <div class="container py-lg-3" style="max-width: 900px;">
                <h2 class="h3 font-serif fw-bold text-center mb-4">Rangkaian Acara</h2>
                @if ($events->isEmpty())
                    <p class="text-center text-muted small mb-0">Detail acara akan ditampilkan di sini.</p>
                @else
                    <div class="row g-4 justify-content-center">
                        @foreach ($events as $event)
                            <div class="col-md-6">
                                <div class="card border-0 shadow-sm h-100 p-4 text-center">
                                    <h3 class="h5 font-serif fw-bold mb-2">{{ $event->event_name }}</h3>
                                    <div class="small fw-semibold mb-1">{{ $event->event_date->translatedFormat('l, d F Y') }}</div>
                                    <div class="small text-muted mb-3">
                                        {{ $event->start_time }}{{ $event->end_time ? ' - ' . $event->end_time : '' }} ({{ $event->timezone }})
                                    </div>
                                    <div class="fw-semibold">{{ $event->venue_name }}</div>
                                    <p class="small text-muted mb-3">{{ $event->address }}</p>
                                    @if ($event->maps_url)
                                        <a href="{{ $event->maps_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary btn-sm mt-auto">
                                            <i class="bi bi-geo-alt me-1"></i> Buka Google Maps
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        {{-- 6. Love Story --}}
        @if ($showStory && $stories->isNotEmpty())
            <section class="py-5 {{ $themeSectionLight ?? 'bg-white' }}">
                <div class="container" style="max-width: 780px;">
                    <h2 class="h3 font-serif fw-bold text-center mb-4">Kisah Cinta Kami</h2>
                    <div class="d-flex flex-column gap-3">
                        @foreach ($stories as $story)
                            <div class="card border-0 shadow-sm p-4">
                                <div class="small fw-semibold {{ $themeAccentText ?? 'text-gold' }} mb-1">{{ $story->story_date }}</div>
                                <h3 class="h6 font-serif fw-bold mb-2">{{ $story->title }}</h3>
                                <p class="small text-muted mb-0">{{ $story->description }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- 7. Galeri --}}
        @if ($showGallery && $galleries->isNotEmpty())
            <section class="py-5 {{ $themeSectionWarm ?? 'bg-warm' }}">
                <div class="container" style="max-width: 960px;">
                    <h2 class="h3 font-serif fw-bold text-center mb-4">Galeri Momen</h2>
                    <div class="row g-3">
                        @foreach ($galleries as $photo)
                            <div class="col-6 col-md-4">
                                <div class="card border-0 shadow-sm overflow-hidden h-100">
                                    <img src="{{ asset('storage/' . $photo->image_path) }}" alt="{{ $photo->caption ?? 'Galeri' }}" class="w-100 object-fit-cover" style="height: 220px;">
                                    @if ($photo->caption)
                                        <div class="p-2 small text-center text-muted">{{ $photo->caption }}</div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- 8. Digital Gift --}}
        @if ($showGift && $accounts->isNotEmpty())
            <section class="py-5 {{ $themeSectionLight ?? 'bg-white' }}">
                <div class="container text-center" style="max-width: 720px;">
                    <h2 class="h3 font-serif fw-bold mb-2">Tanda Kasih (Digital Gift)</h2>
                    <p class="small text-muted mb-4">Doa restu Anda merupakan karunia terindah bagi kami. Namun jika ingin memberi tanda kasih, dapat melalui rekening berikut:</p>
                    <div class="row g-3 justify-content-center">
                        @foreach ($accounts as $account)
                            <div class="col-md-6">
                                <div class="card border shadow-sm p-4">
                                    <div class="fw-bold text-primary mb-1">{{ $account->bank_name }}</div>
                                    <div class="fs-5 font-serif fw-bold mb-1">{{ $account->account_number }}</div>
                                    <div class="small text-muted mb-3">a.n. {{ $account->account_holder }}</div>
                                    <button type="button" class="btn btn-outline-primary btn-sm" @click="copyText('{{ $account->account_number }}')">
                                        <i class="bi bi-clipboard me-1"></i> Salin Rekening
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- 9. RSVP & 10. Ucapan (Guestbook) --}}
        @if ($showRsvp || $showComments)
            <section id="rsvp-guestbook" class="py-5 {{ $themeSectionWarm ?? 'bg-warm' }}">
                <div class="container" style="max-width: 840px;">
                    @if (session('success'))
                        <div class="alert alert-success small mb-4" role="alert">
                            <i class="bi bi-check-circle-fill me-1"></i>{{ session('success') }}
                        </div>
                    @endif
                    <div class="row g-4">
                        @if ($showRsvp)
                            <div class="{{ $showComments ? 'col-md-6' : 'col-12' }}">
                                <div id="rsvp" class="card border-0 shadow-sm p-4 h-100">
                                    <h2 class="h5 font-serif fw-bold mb-3">Konfirmasi Kehadiran (RSVP)</h2>
                                    @include('templates.partials._rsvp_form')
                                </div>
                            </div>
                        @endif

                        @if ($showComments)
                            <div class="{{ $showRsvp ? 'col-md-6' : 'col-12' }}">
                                <div id="guestbook" class="card border-0 shadow-sm p-4 h-100">
                                    <h2 class="h5 font-serif fw-bold mb-3">Ucapan &amp; Doa</h2>
                                    @include('templates.partials._guestbook_form')
                                    @if ($comments->isEmpty())
                                        <p class="small text-muted mb-0 mt-3">Belum ada ucapan yang ditampilkan.</p>
                                    @else
                                        <div class="d-flex flex-column gap-2 mt-3" style="max-height: 280px; overflow-y: auto;">
                                            @foreach ($comments as $comment)
                                                <div class="p-3 rounded bg-warm border small">
                                                    <div class="fw-bold">{{ $comment->guest_name }}</div>
                                                    <div class="text-muted mt-1" style="white-space: pre-line;">{{ $comment->message }}</div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        {{-- 11. Footer / Penutup --}}
        <footer class="py-5 text-center {{ $themeCoverClass ?? 'bg-forest text-light' }}">
            <div class="container" style="max-width: 620px;">
                <p class="small opacity-75 mb-3">
                    {{ $settings?->closing_text ?: 'Merupakan suatu kehormatan dan kebahagiaan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir dan memberikan doa restu.' }}
                </p>
                <div class="font-serif fs-4 fw-bold mb-2">{{ $groomLabel }} &amp; {{ $brideLabel }}</div>
                <div class="small opacity-50">{{ config('app.name') }}</div>
            </div>
        </footer>
    </div>

    {{-- Audio Player (dimulai hanya setelah klik Buka Undangan) --}}
    @if ($music)
        <audio x-ref="bgMusic" loop preload="none">
            <source src="{{ asset('storage/' . $music->file_path) }}">
        </audio>
        <button type="button"
                x-show="opened"
                @click="toggleMusic()"
                class="btn btn-dark rounded-circle shadow position-fixed bottom-0 end-0 m-3"
                style="width: 46px; height: 46px; z-index: 1050;"
                aria-label="Putar/Jeda Musik">
            <i class="bi" :class="playing ? 'bi-pause-fill' : 'bi-music-note-beamed'"></i>
        </button>
    @endif
</div>
