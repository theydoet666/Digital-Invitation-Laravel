@extends('layouts.customer')

@section('title', 'Editor Undangan — ' . $invitation->title)
@section('page-title', 'Form Editor: ' . $invitation->title)

@section('content')
<div class="mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <a href="{{ route('customer.invitations.show', $invitation) }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Detail Undangan
    </a>
    <div class="d-flex align-items-center gap-2 small">
        <span class="badge {{ $completeness['couple'] ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
            <i class="bi {{ $completeness['couple'] ? 'bi-check-circle' : 'bi-circle' }} me-1"></i>Mempelai
        </span>
        <span class="badge {{ $completeness['events'] ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
            <i class="bi {{ $completeness['events'] ? 'bi-check-circle' : 'bi-circle' }} me-1"></i>Acara
        </span>
        <a href="{{ route('customer.invitations.preview', $invitation) }}" target="_blank" class="btn btn-primary btn-sm ms-2">
            <i class="bi bi-eye me-1"></i> Preview
        </a>
    </div>
</div>

{{-- Tab Navigation --}}
<ul class="nav nav-pills flex-wrap gap-1 mb-4">
    @php
        $tabs = [
            'couple' => ['label' => 'Mempelai', 'icon' => 'bi-hearts'],
            'events' => ['label' => 'Acara', 'icon' => 'bi-calendar-event'],
            'stories' => ['label' => 'Love Story', 'icon' => 'bi-book-half'],
            'gallery' => ['label' => 'Galeri', 'icon' => 'bi-images'],
            'music' => ['label' => 'Musik', 'icon' => 'bi-music-note-beamed'],
            'gift' => ['label' => 'Digital Gift', 'icon' => 'bi-gift'],
            'settings' => ['label' => 'Pengaturan Section', 'icon' => 'bi-sliders'],
        ];
    @endphp
    @foreach ($tabs as $key => $tab)
        <li class="nav-item">
            <a class="nav-link {{ $activeTab === $key ? 'active bg-forest' : 'bg-white text-dark border' }}"
               href="{{ route('customer.invitations.editor', ['invitation' => $invitation, 'tab' => $key]) }}">
                <i class="bi {{ $tab['icon'] }} me-1"></i> {{ $tab['label'] }}
            </a>
        </li>
    @endforeach
</ul>

{{-- Tab 1: Data Mempelai --}}
@if ($activeTab === 'couple')
    <div class="card di-card">
        <div class="card-body p-4">
            <h2 class="h6 font-serif fw-bold mb-3">Data Mempelai Pria &amp; Wanita</h2>
            <form method="POST" action="{{ route('customer.invitations.editor.couple', $invitation) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                @php $couple = $invitation->couple; @endphp

                <div class="row g-4">
                    <div class="col-lg-6">
                        <h3 class="h6 fw-bold text-primary border-bottom pb-2 mb-3">Mempelai Pria</h3>
                        <div class="mb-3">
                            <label class="form-label small">Nama Lengkap *</label>
                            <input type="text" name="groom_name" value="{{ old('groom_name', $couple?->groom_name) }}" class="form-control" required>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small">Nama Panggilan</label>
                                <input type="text" name="groom_nickname" value="{{ old('groom_nickname', $couple?->groom_nickname) }}" class="form-control">
                            </div>
                            <div class="col-6">
                                <label class="form-label small">Anak Ke-</label>
                                <input type="text" name="groom_child_order" value="{{ old('groom_child_order', $couple?->groom_child_order) }}" class="form-control" placeholder="Putra pertama">
                            </div>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small">Nama Ayah</label>
                                <input type="text" name="groom_father" value="{{ old('groom_father', $couple?->groom_father) }}" class="form-control">
                            </div>
                            <div class="col-6">
                                <label class="form-label small">Nama Ibu</label>
                                <input type="text" name="groom_mother" value="{{ old('groom_mother', $couple?->groom_mother) }}" class="form-control">
                            </div>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small">Instagram</label>
                                <input type="text" name="groom_instagram" value="{{ old('groom_instagram', $couple?->groom_instagram) }}" class="form-control" placeholder="@username">
                            </div>
                            <div class="col-6">
                                <label class="form-label small">Foto (JPG/PNG/WEBP)</label>
                                <input type="file" name="groom_photo" accept="image/jpeg,image/png,image/webp" class="form-control">
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <h3 class="h6 fw-bold text-primary border-bottom pb-2 mb-3">Mempelai Wanita</h3>
                        <div class="mb-3">
                            <label class="form-label small">Nama Lengkap *</label>
                            <input type="text" name="bride_name" value="{{ old('bride_name', $couple?->bride_name) }}" class="form-control" required>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small">Nama Panggilan</label>
                                <input type="text" name="bride_nickname" value="{{ old('bride_nickname', $couple?->bride_nickname) }}" class="form-control">
                            </div>
                            <div class="col-6">
                                <label class="form-label small">Anak Ke-</label>
                                <input type="text" name="bride_child_order" value="{{ old('bride_child_order', $couple?->bride_child_order) }}" class="form-control" placeholder="Putri kedua">
                            </div>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small">Nama Ayah</label>
                                <input type="text" name="bride_father" value="{{ old('bride_father', $couple?->bride_father) }}" class="form-control">
                            </div>
                            <div class="col-6">
                                <label class="form-label small">Nama Ibu</label>
                                <input type="text" name="bride_mother" value="{{ old('bride_mother', $couple?->bride_mother) }}" class="form-control">
                            </div>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small">Instagram</label>
                                <input type="text" name="bride_instagram" value="{{ old('bride_instagram', $couple?->bride_instagram) }}" class="form-control" placeholder="@username">
                            </div>
                            <div class="col-6">
                                <label class="form-label small">Foto (JPG/PNG/WEBP)</label>
                                <input type="file" name="bride_photo" accept="image/jpeg,image/png,image/webp" class="form-control">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-3">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i> Simpan Data Mempelai
                    </button>
                </div>
            </form>
        </div>
    </div>

{{-- Tab 2: Acara --}}
@elseif ($activeTab === 'events')
    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card di-card">
                <div class="card-body p-4">
                    <h2 class="h6 font-serif fw-bold mb-3">Tambah Acara</h2>
                    <form method="POST" action="{{ route('customer.invitations.editor.events.store', $invitation) }}">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small">Nama Acara *</label>
                            <input type="text" name="event_name" class="form-control form-control-sm" placeholder="Akad Nikah / Resepsi" required>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small">Tanggal *</label>
                                <input type="date" name="event_date" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small">Timezone</label>
                                <select name="timezone" class="form-select form-select-sm">
                                    <option value="Asia/Jakarta">WIB (Asia/Jakarta)</option>
                                    <option value="Asia/Makassar">WITA (Asia/Makassar)</option>
                                    <option value="Asia/Jayapura">WIT (Asia/Jayapura)</option>
                                </select>
                            </div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small">Jam Mulai *</label>
                                <input type="time" name="start_time" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small">Jam Selesai</label>
                                <input type="time" name="end_time" class="form-control form-control-sm">
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small">Nama Tempat *</label>
                            <input type="text" name="venue_name" class="form-control form-control-sm" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small">Alamat Lengkap *</label>
                            <textarea name="address" rows="2" class="form-control form-control-sm" required></textarea>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small">URL Google Maps</label>
                            <input type="url" name="maps_url" class="form-control form-control-sm" placeholder="https://maps.google.com/...">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small">Deskripsi / Catatan</label>
                            <textarea name="description" rows="2" class="form-control form-control-sm"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Tambah Acara</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card di-card">
                <div class="card-body p-4">
                    <h2 class="h6 font-serif fw-bold mb-3">Daftar Acara</h2>
                    @if ($invitation->events->isEmpty())
                        <x-empty-state icon="bi-calendar-x" title="Belum ada acara" message="Tambahkan minimal satu acara pernikahan." />
                    @else
                        <div class="d-flex flex-column gap-3">
                            @foreach ($invitation->events as $event)
                                <div class="p-3 border rounded bg-warm d-flex justify-content-between align-items-start gap-2 small">
                                    <div>
                                        <div class="fw-bold">{{ $event->event_name }}</div>
                                        <div class="text-muted">{{ $event->event_date->format('d M Y') }} &bull; {{ $event->start_time }} ({{ $event->timezone }})</div>
                                        <div>{{ $event->venue_name }} — {{ $event->address }}</div>
                                    </div>
                                    <form method="POST" action="{{ route('customer.invitations.editor.events.destroy', [$invitation, $event]) }}" onsubmit="return confirm('Hapus acara ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

{{-- Tab 3: Love Story --}}
@elseif ($activeTab === 'stories')
    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card di-card">
                <div class="card-body p-4">
                    <h2 class="h6 font-serif fw-bold mb-3">Tambah Momen Cerita</h2>
                    <form method="POST" action="{{ route('customer.invitations.editor.stories.store', $invitation) }}">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small">Judul Momen *</label>
                            <input type="text" name="title" class="form-control form-control-sm" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small">Tanggal / Tahun</label>
                            <input type="text" name="story_date" class="form-control form-control-sm" placeholder="Mei 2022">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small">Cerita *</label>
                            <textarea name="description" rows="3" class="form-control form-control-sm" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Tambah Cerita</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card di-card">
                <div class="card-body p-4">
                    <h2 class="h6 font-serif fw-bold mb-3">Timeline Love Story</h2>
                    @if ($invitation->stories->isEmpty())
                        <x-empty-state icon="bi-book" title="Belum ada cerita" message="Tambahkan kisah perjalanan Anda berdua." />
                    @else
                        <div class="d-flex flex-column gap-3">
                            @foreach ($invitation->stories as $story)
                                <div class="p-3 border rounded bg-warm d-flex justify-content-between align-items-start gap-2 small">
                                    <div>
                                        <div class="fw-bold">{{ $story->title }} <span class="text-muted fw-normal">({{ $story->story_date ?? '-' }})</span></div>
                                        <p class="mb-0 mt-1">{{ $story->description }}</p>
                                    </div>
                                    <form method="POST" action="{{ route('customer.invitations.editor.stories.destroy', [$invitation, $story]) }}" onsubmit="return confirm('Hapus cerita ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

{{-- Tab 4: Galeri --}}
@elseif ($activeTab === 'gallery')
    <div class="card di-card mb-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 font-serif fw-bold mb-0">Unggah Foto Galeri</h2>
                <span class="badge bg-light text-primary border">
                    {{ $invitation->galleries->count() }} / {{ $features['max_gallery'] ?? 3 }} foto
                </span>
            </div>
            <form method="POST" action="{{ route('customer.invitations.editor.gallery.store', $invitation) }}" enctype="multipart/form-data" class="row g-2 align-items-end">
                @csrf
                <div class="col-md-5">
                    <label class="form-label small">File Foto (JPG/PNG/WEBP, maks 3MB) *</label>
                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-5">
                    <label class="form-label small">Caption</label>
                    <input type="text" name="caption" class="form-control form-control-sm">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100">Unggah</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card di-card">
        <div class="card-body p-4">
            @if ($invitation->galleries->isEmpty())
                <x-empty-state icon="bi-images" title="Galeri kosong" message="Belum ada foto yang diunggah." />
            @else
                <div class="row g-3">
                    @foreach ($invitation->galleries as $photo)
                        <div class="col-6 col-md-4 col-lg-3">
                            <div class="card border h-100">
                                <img src="{{ asset('storage/' . $photo->image_path) }}" alt="{{ $photo->caption }}" class="card-img-top object-fit-cover" style="height: 160px;">
                                <div class="card-body p-2 d-flex justify-content-between align-items-center small">
                                    <span class="text-truncate">{{ $photo->caption ?? 'Foto' }}</span>
                                    <form method="POST" action="{{ route('customer.invitations.editor.gallery.destroy', [$invitation, $photo]) }}" onsubmit="return confirm('Hapus foto ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

{{-- Tab 5: Musik --}}
@elseif ($activeTab === 'music')
    <div class="card di-card">
        <div class="card-body p-4">
            <h2 class="h6 font-serif fw-bold mb-3">Musik Latar Undangan</h2>
            @if (! ($features['music'] ?? false))
                <div class="alert alert-warning small mb-0">
                    Paket Anda saat ini belum mendukung fitur musik latar. Silakan upgrade paket untuk mengaktifkan fitur ini.
                </div>
            @else
                @php $music = $invitation->music->first(); @endphp
                <form method="POST" action="{{ route('customer.invitations.editor.music.save', $invitation) }}" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small">Judul Lagu *</label>
                        <input type="text" name="title" value="{{ old('title', $music?->title) }}" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">File Audio (MP3/WAV/OGG, maks 10MB)</label>
                        <input type="file" name="file" accept="audio/mpeg,audio/wav,audio/ogg" class="form-control">
                        @if ($music)
                            <div class="form-text">File saat ini: <code>{{ basename($music->file_path) }}</code></div>
                        @endif
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="music_active" name="is_active" value="1" {{ old('is_active', $music?->is_active ?? true) ? 'checked' : '' }}>
                        <label class="form-check-label small" for="music_active">Aktifkan musik (diputar setelah tamu menekan tombol buka undangan)</label>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">Simpan Musik</button>
                </form>
            @endif
        </div>
    </div>

{{-- Tab 6: Digital Gift --}}
@elseif ($activeTab === 'gift')
    @if (! ($features['digital_gift'] ?? false))
        <div class="card di-card">
            <div class="card-body p-4">
                <div class="alert alert-warning small mb-0">
                    Paket Anda saat ini belum mendukung fitur Digital Gift. Silakan upgrade paket untuk menambahkan rekening tujuan.
                </div>
            </div>
        </div>
    @else
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card di-card">
                    <div class="card-body p-4">
                        <h2 class="h6 font-serif fw-bold mb-3">Tambah Rekening Digital Gift</h2>
                        <form method="POST" action="{{ route('customer.invitations.editor.accounts.store', $invitation) }}">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label small">Nama Bank / E-Wallet *</label>
                                <input type="text" name="bank_name" class="form-control form-control-sm" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small">Nomor Rekening *</label>
                                <input type="text" name="account_number" class="form-control form-control-sm" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small">Atas Nama *</label>
                                <input type="text" name="account_holder" class="form-control form-control-sm" required>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">Tambah Rekening</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="card di-card">
                    <div class="card-body p-4">
                        <h2 class="h6 font-serif fw-bold mb-3">Daftar Rekening</h2>
                        @if ($invitation->accounts->isEmpty())
                            <x-empty-state icon="bi-wallet2" title="Belum ada rekening" message="Tambahkan rekening bank atau e-wallet." />
                        @else
                            <div class="d-flex flex-column gap-2">
                                @foreach ($invitation->accounts as $account)
                                    <div class="p-3 border rounded bg-warm d-flex justify-content-between align-items-center small">
                                        <div>
                                            <div class="fw-bold">{{ $account->bank_name }} — {{ $account->account_number }}</div>
                                            <div class="text-muted">a.n. {{ $account->account_holder }}</div>
                                        </div>
                                        <form method="POST" action="{{ route('customer.invitations.editor.accounts.destroy', [$invitation, $account]) }}" onsubmit="return confirm('Hapus rekening ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

{{-- Tab 7: Pengaturan Section --}}
@elseif ($activeTab === 'settings')
    <div class="card di-card">
        <div class="card-body p-4">
            <h2 class="h6 font-serif fw-bold mb-3">Pengaturan Section &amp; Teks Undangan</h2>
            @php
                $settings = $invitation->settings;
                $extra = is_array($settings?->extra_settings) ? $settings->extra_settings : [];
                $coverPhoto = isset($extra['cover_photo']) && is_string($extra['cover_photo']) && trim($extra['cover_photo']) !== ''
                    ? trim($extra['cover_photo'])
                    : null;
                $coverPhotoUrl = $coverPhoto
                    ? ((str_starts_with($coverPhoto, 'http://') || str_starts_with($coverPhoto, 'https://'))
                        ? $coverPhoto
                        : asset('storage/' . ltrim($coverPhoto, '/')))
                    : null;
            @endphp
            <form method="POST" action="{{ route('customer.invitations.editor.settings', $invitation) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="row g-3 mb-4">
                    <div class="col-sm-6 col-md-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="show_countdown" name="show_countdown" value="1" {{ ($settings?->show_countdown ?? true) ? 'checked' : '' }}>
                            <label class="form-check-label small" for="show_countdown">Tampilkan Countdown</label>
                        </div>
                    </div>
                    <div class="col-sm-6 col-md-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="show_story" name="show_story" value="1" {{ ($settings?->show_story ?? true) ? 'checked' : '' }}>
                            <label class="form-check-label small" for="show_story">Tampilkan Love Story</label>
                        </div>
                    </div>
                    <div class="col-sm-6 col-md-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="show_gallery" name="show_gallery" value="1" {{ ($settings?->show_gallery ?? true) ? 'checked' : '' }}>
                            <label class="form-check-label small" for="show_gallery">Tampilkan Galeri</label>
                        </div>
                    </div>
                    <div class="col-sm-6 col-md-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="show_rsvp" name="show_rsvp" value="1" {{ ($settings?->show_rsvp ?? true) ? 'checked' : '' }} {{ !($features['rsvp'] ?? false) ? 'disabled' : '' }}>
                            <label class="form-check-label small" for="show_rsvp">Tampilkan RSVP</label>
                        </div>
                    </div>
                    <div class="col-sm-6 col-md-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="show_comments" name="show_comments" value="1" {{ ($settings?->show_comments ?? true) ? 'checked' : '' }} {{ !($features['guestbook'] ?? false) ? 'disabled' : '' }}>
                            <label class="form-check-label small" for="show_comments">Tampilkan Ucapan (Guestbook)</label>
                        </div>
                    </div>
                    <div class="col-sm-6 col-md-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="show_gift" name="show_gift" value="1" {{ ($settings?->show_gift ?? true) ? 'checked' : '' }} {{ !($features['digital_gift'] ?? false) ? 'disabled' : '' }}>
                            <label class="form-check-label small" for="show_gift">Tampilkan Digital Gift</label>
                        </div>
                    </div>
                    <div class="col-sm-6 col-md-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="show_guest_name" name="show_guest_name" value="1" {{ ($settings?->show_guest_name ?? true) ? 'checked' : '' }}>
                            <label class="form-check-label small" for="show_guest_name">Tampilkan Nama Tamu Personal</label>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small">Teks Pembukaan</label>
                    <textarea name="opening_text" rows="3" class="form-control @error('opening_text') is-invalid @enderror">{{ old('opening_text', $settings?->opening_text) }}</textarea>
                    @error('opening_text') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="mb-4">
                    <label class="form-label small">Teks Penutup</label>
                    <textarea name="closing_text" rows="3" class="form-control @error('closing_text') is-invalid @enderror">{{ old('closing_text', $settings?->closing_text) }}</textarea>
                    @error('closing_text') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="border-top pt-4 mt-4 mb-4">
                    <h3 class="h6 font-serif fw-bold mb-1">Kustomisasi Tema Editorial Dark (Opsional)</h3>
                    <p class="small text-muted mb-3">
                        Field ini opsional dan digunakan oleh template yang mendukungnya (seperti <strong>Editorial Dark 01</strong>). Kosongkan bila ingin memakai teks/foto bawaan template.
                    </p>

                    <div class="mb-3">
                        <label for="cover_photo" class="form-label small">Foto Cover Khusus (JPG/PNG/WEBP, maks 3MB)</label>
                        <input type="file"
                               id="cover_photo"
                               name="cover_photo"
                               accept="image/jpeg,image/png,image/webp"
                               class="form-control @error('cover_photo') is-invalid @enderror">
                        @error('cover_photo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text">Jika kosong, template otomatis memakai foto pertama dari galeri atau foto mempelai.</div>
                        @if ($coverPhotoUrl)
                            <div class="d-flex align-items-center gap-3 mt-2 p-2 border rounded bg-warm">
                                <img src="{{ $coverPhotoUrl }}" alt="Foto cover saat ini" class="rounded object-fit-cover" style="width: 64px; height: 84px;">
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" id="remove_cover_photo" name="remove_cover_photo" value="1" {{ old('remove_cover_photo') ? 'checked' : '' }}>
                                    <label class="form-check-label small text-danger" for="remove_cover_photo">Hapus foto cover saat ini</label>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="quote_source" class="form-label small">Sumber Kutipan / Ayat</label>
                            <input type="text"
                                   id="quote_source"
                                   name="quote_source"
                                   value="{{ old('quote_source', $extra['quote_source'] ?? '') }}"
                                   maxlength="150"
                                   placeholder="Contoh: RG VEDA X.85.42 atau QS. Ar-Rum: 21"
                                   class="form-control @error('quote_source') is-invalid @enderror">
                            @error('quote_source') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="event_greeting" class="form-label small">Salam Pembuka Acara</label>
                            <input type="text"
                                   id="event_greeting"
                                   name="event_greeting"
                                   value="{{ old('event_greeting', $extra['event_greeting'] ?? '') }}"
                                   maxlength="150"
                                   placeholder="Contoh: Om Swastiastu / Assalamu'alaikum Wr. Wb."
                                   class="form-control @error('event_greeting') is-invalid @enderror">
                            @error('event_greeting') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="event_intro" class="form-label small">Teks Pengantar Acara</label>
                        <textarea id="event_intro"
                                  name="event_intro"
                                  rows="2"
                                  maxlength="1000"
                                  placeholder="Contoh: Atas rahmat Tuhan Yang Maha Esa, kami bermaksud mengundang Bapak/Ibu/Saudara/i pada acara pernikahan kami:"
                                  class="form-control @error('event_intro') is-invalid @enderror">{{ old('event_intro', $extra['event_intro'] ?? '') }}</textarea>
                        @error('event_intro') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="groom_address" class="form-label small">Alamat Mempelai Pria</label>
                            <input type="text"
                                   id="groom_address"
                                   name="groom_address"
                                   value="{{ old('groom_address', $extra['groom_address'] ?? '') }}"
                                   maxlength="255"
                                   placeholder="Contoh: Jl. I Gusti Ngurah Rai No. 3, Mengwi"
                                   class="form-control @error('groom_address') is-invalid @enderror">
                            @error('groom_address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="bride_address" class="form-label small">Alamat Mempelai Wanita</label>
                            <input type="text"
                                   id="bride_address"
                                   name="bride_address"
                                   value="{{ old('bride_address', $extra['bride_address'] ?? '') }}"
                                   maxlength="255"
                                   placeholder="Contoh: Jl. Gadung I, Br. Belulang Kapal"
                                   class="form-control @error('bride_address') is-invalid @enderror">
                            @error('bride_address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i> Simpan Pengaturan Section
                </button>
            </form>
        </div>
    </div>
@endif
@endsection
