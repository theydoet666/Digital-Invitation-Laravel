@php
    $previewMode = !empty($isPreview) || !$invitation;
    $guestbookErrors = $errors->getBag('guestbook');
@endphp

@if ($previewMode)
    <div class="ed-alert-success mb-3" style="text-align: center;">
        Form ucapan akan aktif secara penuh setelah undangan dipublikasikan.
    </div>
@else
    @if ($guestbookErrors->has('website'))
        <div class="ed-alert-danger" role="alert">{{ $guestbookErrors->first('website') }}</div>
    @endif

    <form method="POST" action="{{ route('public.invitation.guestbook.store', ['slug' => $invitation->slug]) }}" class="mb-3">
        @csrf
        @if ($guest)
            <input type="hidden" name="guest_token" value="{{ $guest->guest_token }}">
        @endif

        <div aria-hidden="true" style="position: absolute; left: -9999px; top: auto; width: 1px; height: 1px; overflow: hidden;">
            <label for="ed_guestbook_website">Website</label>
            <input type="text" id="ed_guestbook_website" name="website" value="" tabindex="-1" autocomplete="off">
        </div>

        <div class="ed-field">
            <label for="ed_guestbook_guest_name" class="ed-label">Nama</label>
            <input type="text"
                   id="ed_guestbook_guest_name"
                   name="guest_name"
                   value="{{ $guestbookErrors->has('guest_name') ? old('guest_name') : ($guest?->guest_name ?? '') }}"
                   placeholder="Masukan Nama Anda"
                   class="ed-input @if ($guestbookErrors->has('guest_name')) is-invalid @endif"
                   maxlength="150"
                   required>
            @if ($guestbookErrors->has('guest_name'))
                <div class="ed-error">{{ $guestbookErrors->first('guest_name') }}</div>
            @endif
        </div>

        <div class="ed-field">
            <label for="ed_guestbook_message" class="ed-label">Ucapan &amp; Doa</label>
            <textarea id="ed_guestbook_message"
                      name="message"
                      rows="3"
                      maxlength="1000"
                      placeholder="Berikan doa dan ucapan terbaik untuk kedua mempelai"
                      class="ed-textarea @if ($guestbookErrors->has('message')) is-invalid @endif"
                      required>{{ $guestbookErrors->has('message') ? old('message') : '' }}</textarea>
            @if ($guestbookErrors->has('message'))
                <div class="ed-error">{{ $guestbookErrors->first('message') }}</div>
            @endif
        </div>

        @if ($guestbookErrors->has('guest_token'))
            <div class="ed-alert-danger" role="alert">{{ $guestbookErrors->first('guest_token') }}</div>
        @endif

        <button type="submit" class="ed-btn-outline ed-btn-outline-sm w-100">
            Kirim Ucapan
        </button>
        <p class="mt-2 mb-0" style="color: rgba(255,255,255,0.52); font-size: 0.66rem; text-align: center;">
            Ucapan akan tampil setelah disetujui pemilik undangan.
        </p>
    </form>
@endif
