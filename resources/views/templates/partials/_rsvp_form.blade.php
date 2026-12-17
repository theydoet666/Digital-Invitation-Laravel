@php
    $previewMode = !empty($isPreview);
    $rsvpErrors = $errors->getBag('rsvp');
    $selectedAttendance = $rsvpErrors->any()
        ? old('attendance_status', \App\Enums\AttendanceStatus::Attending->value)
        : \App\Enums\AttendanceStatus::Attending->value;
@endphp

@if ($previewMode)
    <p class="small text-muted mb-0">Form RSVP tampil di halaman publik setelah undangan dipublikasikan.</p>
@else
    @if ($rsvpErrors->has('website'))
        <div class="alert alert-danger small mb-3" role="alert">{{ $rsvpErrors->first('website') }}</div>
    @endif

    <form method="POST" action="{{ route('public.invitation.rsvp.store', ['slug' => $invitation->slug]) }}">
        @csrf
        @if ($guest)
            <input type="hidden" name="guest_token" value="{{ $guest->guest_token }}">
        @endif

        <div aria-hidden="true" style="position: absolute; left: -9999px; top: auto; width: 1px; height: 1px; overflow: hidden;">
            <label for="rsvp_website">Website</label>
            <input type="text" id="rsvp_website" name="website" value="" tabindex="-1" autocomplete="off">
        </div>

        <div class="mb-3">
            <label for="rsvp_guest_name" class="form-label small">Nama Tamu</label>
            <input type="text" id="rsvp_guest_name" name="guest_name"
                   value="{{ $rsvpErrors->has('guest_name') ? old('guest_name') : ($guest?->guest_name ?? '') }}"
                   class="form-control form-control-sm @if ($rsvpErrors->has('guest_name')) is-invalid @endif"
                   maxlength="150" required>
            @if ($rsvpErrors->has('guest_name'))
                <div class="invalid-feedback">{{ $rsvpErrors->first('guest_name') }}</div>
            @endif
        </div>

        <div class="mb-3">
            <span class="form-label small d-block">Konfirmasi Kehadiran</span>
            <div class="form-check">
                <input class="form-check-input" type="radio" name="attendance_status" id="rsvp_attending"
                       value="{{ \App\Enums\AttendanceStatus::Attending->value }}"
                       @checked($selectedAttendance === \App\Enums\AttendanceStatus::Attending->value)>
                <label class="form-check-label small" for="rsvp_attending">Hadir</label>
            </div>
            <div class="form-check">
                <input class="form-check-input" type="radio" name="attendance_status" id="rsvp_not_attending"
                       value="{{ \App\Enums\AttendanceStatus::NotAttending->value }}"
                       @checked($selectedAttendance === \App\Enums\AttendanceStatus::NotAttending->value)>
                <label class="form-check-label small" for="rsvp_not_attending">Tidak Hadir</label>
            </div>
            @if ($rsvpErrors->has('attendance_status'))
                <div class="text-danger small mt-1">{{ $rsvpErrors->first('attendance_status') }}</div>
            @endif
        </div>

        <div class="mb-3">
            <label for="rsvp_guest_count" class="form-label small">Jumlah Orang <span class="text-muted">(jika hadir)</span></label>
            <input type="number" id="rsvp_guest_count" name="guest_count"
                   value="{{ $rsvpErrors->has('guest_count') ? old('guest_count') : 1 }}"
                   class="form-control form-control-sm @if ($rsvpErrors->has('guest_count')) is-invalid @endif"
                   min="0" max="10" inputmode="numeric">
            @if ($rsvpErrors->has('guest_count'))
                <div class="invalid-feedback">{{ $rsvpErrors->first('guest_count') }}</div>
            @endif
        </div>

        <div class="mb-3">
            <label for="rsvp_message" class="form-label small">Pesan <span class="text-muted">(opsional)</span></label>
            <textarea id="rsvp_message" name="message" rows="3" maxlength="1000"
                      class="form-control form-control-sm @if ($rsvpErrors->has('message')) is-invalid @endif">{{ $rsvpErrors->has('message') ? old('message') : '' }}</textarea>
            @if ($rsvpErrors->has('message'))
                <div class="invalid-feedback">{{ $rsvpErrors->first('message') }}</div>
            @endif
        </div>

        @if ($rsvpErrors->has('guest_token'))
            <div class="alert alert-danger small py-2" role="alert">{{ $rsvpErrors->first('guest_token') }}</div>
        @endif

        <button type="submit" class="btn btn-primary btn-sm w-100">
            <i class="bi bi-send me-1"></i>Kirim RSVP
        </button>
    </form>
@endif
