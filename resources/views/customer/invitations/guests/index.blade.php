@extends('layouts.customer')

@section('title', 'Kelola Tamu — ' . $invitation->title)
@section('page-title', 'Tamu Undangan: ' . $invitation->title)

@section('content')
<div class="mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <a href="{{ route('customer.invitations.show', $invitation) }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Detail Undangan
    </a>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="badge bg-light text-dark border">
            <i class="bi bi-people me-1"></i> {{ $guestCount }} / {{ $maxGuests }} tamu
        </span>
        <a href="{{ route('customer.invitations.guests.export', $invitation) }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-download me-1"></i> Export CSV
        </a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="card di-card h-100">
            <div class="card-body p-4">
                <h2 class="h6 font-serif fw-bold mb-3">Tambah Tamu</h2>
                <form method="POST" action="{{ route('customer.invitations.guests.store', $invitation) }}">
                    @csrf
                    <div class="mb-3">
                        <label for="guest_name" class="form-label small">Nama Tamu</label>
                        <input type="text" id="guest_name" name="guest_name" value="{{ old('guest_name') }}"
                               class="form-control @error('guest_name') is-invalid @enderror" maxlength="150" required>
                        @error('guest_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label for="phone" class="form-label small">No. Telepon / WhatsApp <span class="text-muted">(opsional)</span></label>
                        <input type="text" id="phone" name="phone" value="{{ old('phone') }}"
                               class="form-control @error('phone') is-invalid @enderror" maxlength="30">
                        @error('phone')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-person-plus me-1"></i> Tambah Tamu
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card di-card h-100">
            <div class="card-body p-4">
                <h2 class="h6 font-serif fw-bold mb-3">Import Tamu dari CSV</h2>
                <p class="small text-muted mb-3">
                    Format file CSV: kolom pertama <code>guest_name</code> (nama tamu), kolom kedua <code>phone</code>
                    (opsional). Baris header dapat disertakan. Setiap tamu akan mendapat token dan link personal acak.
                </p>
                <form method="POST" action="{{ route('customer.invitations.guests.import', $invitation) }}" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label for="file" class="form-label small">File CSV (maksimal 2 MB)</label>
                        <input type="file" id="file" name="file" accept=".csv,.txt,text/csv,text/plain"
                               class="form-control @error('file') is-invalid @enderror" required>
                        @error('file')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <button type="submit" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-upload me-1"></i> Import CSV
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card di-card">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="h6 font-serif fw-bold mb-0">Daftar Tamu</h2>
            <form method="GET" action="{{ route('customer.invitations.guests.index', $invitation) }}" class="d-flex gap-2">
                <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm"
                       placeholder="Cari nama atau telepon..." aria-label="Cari tamu">
                <button type="submit" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-search"></i>
                </button>
                @if ($search !== '')
                    <a href="{{ route('customer.invitations.guests.index', $invitation) }}" class="btn btn-outline-secondary btn-sm">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        @if ($guests->isEmpty())
            <p class="small text-muted text-center py-4 mb-0">
                {{ $search !== '' ? 'Tidak ada tamu yang cocok dengan pencarian.' : 'Belum ada tamu. Tambahkan tamu secara manual atau import dari CSV.' }}
            </p>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light text-muted">
                        <tr>
                            <th class="ps-3">Nama Tamu</th>
                            <th>Telepon</th>
                            <th style="min-width: 280px;">Link Personal</th>
                            <th class="text-end pe-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($guests as $guest)
                            @php
                                $personalLink = route('public.invitation.show', [
                                    'slug' => $invitation->slug,
                                    'to' => $guest->guest_token,
                                ]);
                            @endphp
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-semibold">{{ $guest->guest_name }}</div>
                                    <div class="text-muted small">Token: <code>{{ $guest->guest_token }}</code></div>
                                </td>
                                <td>{{ $guest->phone ?: '-' }}</td>
                                <td>
                                    <div class="input-group input-group-sm">
                                        <input type="text" value="{{ $personalLink }}" class="form-control" readonly aria-label="Link personal {{ $guest->guest_name }}">
                                        <button type="button" class="btn btn-outline-secondary" data-link="{{ $personalLink }}"
                                                onclick="copyGuestLink(this)" title="Salin link personal">
                                            <i class="bi bi-clipboard"></i>
                                        </button>
                                        @if ($invitation->status === \App\Enums\InvitationStatus::Published)
                                            <a href="{{ $personalLink }}" target="_blank" rel="noopener noreferrer"
                                               class="btn btn-outline-primary" title="Buka link personal">
                                                <i class="bi bi-box-arrow-up-right"></i>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-end pe-3">
                                    <div class="d-inline-flex gap-1">
                                        @if ($features['qr_code'] ?? false)
                                            <a href="{{ route('customer.invitations.guests.qr', [$invitation, $guest]) }}" target="_blank"
                                               class="btn btn-outline-secondary btn-sm" title="QR Code">
                                                <i class="bi bi-qr-code"></i>
                                            </a>
                                        @endif
                                        <a href="{{ route('customer.invitations.guests.edit', [$invitation, $guest]) }}"
                                           class="btn btn-outline-secondary btn-sm" title="Edit Tamu">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="POST" action="{{ route('customer.invitations.guests.destroy', [$invitation, $guest]) }}"
                                              onsubmit="return confirm('Hapus tamu ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus Tamu">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($guests->hasPages())
                <div class="pt-3 border-top">{{ $guests->links() }}</div>
            @endif
        @endif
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
        button.innerHTML = '<i class="bi bi-check2"></i>';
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
