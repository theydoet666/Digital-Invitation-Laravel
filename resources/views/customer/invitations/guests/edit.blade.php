@extends('layouts.customer')

@section('title', 'Edit Tamu — ' . $invitation->title)
@section('page-title', 'Edit Tamu: ' . $guest->guest_name)

@section('content')
<div class="mb-3">
    <a href="{{ route('customer.invitations.guests.index', $invitation) }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Tamu
    </a>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card di-card">
            <div class="card-body p-4">
                <h2 class="h6 font-serif fw-bold mb-3">Data Tamu</h2>
                <form method="POST" action="{{ route('customer.invitations.guests.update', [$invitation, $guest]) }}">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label for="guest_name" class="form-label small">Nama Tamu</label>
                        <input type="text" id="guest_name" name="guest_name"
                               value="{{ old('guest_name', $guest->guest_name) }}"
                               class="form-control @error('guest_name') is-invalid @enderror" maxlength="150" required>
                        @error('guest_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label for="phone" class="form-label small">No. Telepon / WhatsApp <span class="text-muted">(opsional)</span></label>
                        <input type="text" id="phone" name="phone"
                               value="{{ old('phone', $guest->phone) }}"
                               class="form-control @error('phone') is-invalid @enderror" maxlength="30">
                        @error('phone')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-save me-1"></i> Simpan Perubahan
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card di-card">
            <div class="card-body p-4">
                <h2 class="h6 font-serif fw-bold mb-3">Link Personal &amp; QR Code</h2>
                @php
                    $personalLink = route('public.invitation.show', [
                        'slug' => $invitation->slug,
                        'to' => $guest->guest_token,
                    ]);
                @endphp
                <p class="small text-muted mb-2">
                    Bagikan link ini kepada tamu agar namanya tampil pada halaman undangan.
                </p>
                <div class="input-group input-group-sm mb-3">
                    <input type="text" value="{{ $personalLink }}" class="form-control" readonly aria-label="Link personal tamu">
                    <button type="button" class="btn btn-outline-secondary" data-link="{{ $personalLink }}"
                            onclick="copyGuestLink(this)" title="Salin link personal">
                        <i class="bi bi-clipboard"></i> Salin
                    </button>
                </div>

                @if ($features['qr_code'] ?? false)
                    <div class="text-center border rounded-3 p-3 bg-white">
                        <img src="{{ route('customer.invitations.guests.qr', [$invitation, $guest]) }}"
                             alt="QR Code link personal {{ $guest->guest_name }}"
                             class="img-fluid" style="max-width: 240px;">
                        <div class="small text-muted mt-2">QR Code berisi link personal tamu.</div>
                    </div>
                @else
                    <div class="alert alert-light border small mb-0">
                        <i class="bi bi-info-circle me-1"></i> QR Code tersedia pada paket yang mendukung fitur QR Code.
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function copyGuestLink(button) {
    const link = button.getAttribute('data-link') || '';
    if (!link) {
        return;
    }

    const showCopied = () => {
        const original = button.innerHTML;
        button.innerHTML = '<i class="bi bi-check2"></i> Tersalin';
        setTimeout(() => {
            button.innerHTML = original;
        }, 1500);
    };

    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(link).then(showCopied).catch(() => {});
        return;
    }

    const helper = document.createElement('textarea');
    helper.value = link;
    helper.style.position = 'fixed';
    helper.style.opacity = '0';
    document.body.appendChild(helper);
    helper.select();
    try {
        document.execCommand('copy');
        showCopied();
    } catch (error) {
        // Abaikan bila browser tidak mengizinkan clipboard.
    }
    document.body.removeChild(helper);
}
</script>
@endpush
