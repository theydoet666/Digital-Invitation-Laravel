@php
    $previewMode = !empty($isPreview) || !$invitation;
    $rsvpErrors = $errors->getBag('rsvp');
    $selectedAttendance = $rsvpErrors->any()
        ? old('attendance_status', \App\Enums\AttendanceStatus::Attending->value)
        : \App\Enums\AttendanceStatus::Attending->value;
@endphp

@if ($previewMode)
    <div class="ed-alert-success mb-0" style="text-align: center;">
        Form RSVP akan aktif secara penuh setelah undangan dipublikasikan.
    </div>
@else
    @if ($rsvpErrors->has('website'))
        <div class="ed-alert-danger" role="alert">{{ $rsvpErrors->first('website') }}</div>
    @endif

    <form method="POST"
          action="{{ route('public.invitation.rsvp.store', ['slug' => $invitation->slug]) }}"
          x-data="{ status: @js($selectedAttendance) }">
        @csrf
        @if ($guest)
            <input type="hidden" name="guest_token" value="{{ $guest->guest_token }}">
        @endif

        <div aria-hidden="true" style="position: absolute; left: -9999px; top: auto; width: 1px; height: 1px; overflow: hidden;">
            <label for="ed_rsvp_website">Website</label>
            <input type="text" id="ed_rsvp_website" name="website" value="" tabindex="-1" autocomplete="off">
        </div>

        <div class="ed-field">
            <label for="ed_rsvp_guest_name" class="ed-label">Nama</label>
            <input type="text"
                   id="ed_rsvp_guest_name"
                   name="guest_name"
                   value="{{ $rsvpErrors->has('guest_name') ? old('guest_name') : ($guest?->guest_name ?? '') }}"
                   placeholder="Masukan Nama Anda"
                   class="ed-input @if ($rsvpErrors->has('guest_name')) is-invalid @endif"
                   maxlength="150"
                   required>
            @if ($rsvpErrors->has('guest_name'))
                <div class="ed-error">{{ $rsvpErrors->first('guest_name') }}</div>
            @endif
        </div>

        <div class="ed-field">
            <span class="ed-label">Konfirmasi Kehadiran</span>
            <div class="ed-radio-grid">
                <div class="ed-radio-pill">
                    <input type="radio"
                           name="attendance_status"
                           id="ed_rsvp_attending"
                           value="{{ \App\Enums\AttendanceStatus::Attending->value }}"
                           x-model="status"
                           @checked($selectedAttendance === \App\Enums\AttendanceStatus::Attending->value)>
                    <label for="ed_rsvp_attending">Hadir</label>
                </div>
                <div class="ed-radio-pill">
                    <input type="radio"
                           name="attendance_status"
                           id="ed_rsvp_not_attending"
                           value="{{ \App\Enums\AttendanceStatus::NotAttending->value }}"
                           x-model="status"
                           @checked($selectedAttendance === \App\Enums\AttendanceStatus::NotAttending->value)>
                    <label for="ed_rsvp_not_attending">Tidak Hadir</label>
                </div>
            </div>
            @if ($rsvpErrors->has('attendance_status'))
                <div class="ed-error">{{ $rsvpErrors->first('attendance_status') }}</div>
            @endif
        </div>

        <div class="ed-field" x-show="status === '{{ \App\Enums\AttendanceStatus::Attending->value }}'">
            <label for="ed_rsvp_guest_count" class="ed-label">Jumlah Tamu</label>
            <input type="number"
                   id="ed_rsvp_guest_count"
                   name="guest_count"
                   value="{{ $rsvpErrors->has('guest_count') ? old('guest_count') : 1 }}"
                   placeholder="1 - 10 Orang"
                   class="ed-input @if ($rsvpErrors->has('guest_count')) is-invalid @endif"
                   min="0"
                   max="10"
                   inputmode="numeric"
                   :disabled="status !== '{{ \App\Enums\AttendanceStatus::Attending->value }}'">
            @if ($rsvpErrors->has('guest_count'))
                <div class="ed-error">{{ $rsvpErrors->first('guest_count') }}</div>
            @endif
        </div>

        <div class="ed-field">
            <label for="ed_rsvp_message" class="ed-label">Pesan / Alamat <span style="opacity: 0.6;">(Opsional)</span></label>
            <textarea id="ed_rsvp_message"
                      name="message"
                      rows="2"
                      maxlength="1000"
                      placeholder="Tuliskan alamat atau catatan singkat"
                      class="ed-textarea @if ($rsvpErrors->has('message')) is-invalid @endif">{{ $rsvpErrors->has('message') ? old('message') : '' }}</textarea>
            @if ($rsvpErrors->has('message'))
                <div class="ed-error">{{ $rsvpErrors->first('message') }}</div>
            @endif
        </div>

        @if ($rsvpErrors->has('guest_token'))
            <div class="ed-alert-danger" role="alert">{{ $rsvpErrors->first('guest_token') }}</div>
        @endif

        <button type="submit" class="ed-btn-outline w-100 mt-2">
            Send RSVP
        </button>
    </form>
@endif
