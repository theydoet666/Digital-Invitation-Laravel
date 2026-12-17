@php
    $previewMode = !empty($isPreview);
    $guestbookErrors = $errors->getBag('guestbook');
@endphp

@if ($previewMode)
    <p class="small text-muted mb-0">Form ucapan tampil di halaman publik setelah undangan dipublikasikan.</p>
@else
    @if ($guestbookErrors->has('website'))
        <div class="alert alert-danger small mb-3" role="alert">{{ $guestbookErrors->first('website') }}</div>
    @endif

    <form method="POST" action="{{ route('public.invitation.guestbook.store', ['slug' => $invitation->slug]) }}">
        @csrf
        @if ($guest)
            <input type="hidden" name="guest_token" value="{{ $guest->guest_token }}">
        @endif

        <div aria-hidden="true" style="position: absolute; left: -9999px; top: auto; width: 1px; height: 1px; overflow: hidden;">
            <label for="guestbook_website">Website</label>
            <input type="text" id="guestbook_website" name="website" value="" tabindex="-1" autocomplete="off">
        </div>

        <div class="mb-3">
            <label for="guestbook_guest_name" class="form-label small">Nama Tamu</label>
            <input type="text" id="guestbook_guest_name" name="guest_name"
                   value="{{ $guestbookErrors->has('guest_name') ? old('guest_name') : ($guest?->guest_name ?? '') }}"
                   class="form-control form-control-sm @if ($guestbookErrors->has('guest_name')) is-invalid @endif"
                   maxlength="150" required>
            @if ($guestbookErrors->has('guest_name'))
                <div class="invalid-feedback">{{ $guestbookErrors->first('guest_name') }}</div>
            @endif
        </div>

        <div class="mb-3">
            <label for="guestbook_message" class="form-label small">Ucapan &amp; Doa</label>
            <textarea id="guestbook_message" name="message" rows="3" maxlength="1000" required
                      class="form-control form-control-sm @if ($guestbookErrors->has('message')) is-invalid @endif">{{ $guestbookErrors->has('message') ? old('message') : '' }}</textarea>
            @if ($guestbookErrors->has('message'))
                <div class="invalid-feedback">{{ $guestbookErrors->first('message') }}</div>
            @endif
        </div>

        @if ($guestbookErrors->has('guest_token'))
            <div class="alert alert-danger small py-2" role="alert">{{ $guestbookErrors->first('guest_token') }}</div>
        @endif

        <button type="submit" class="btn btn-primary btn-sm w-100">
            <i class="bi bi-chat-heart me-1"></i>Kirim Ucapan
        </button>
        <p class="small text-muted mt-2 mb-0">Ucapan akan tampil setelah disetujui pemilik undangan.</p>
    </form>
@endif
