@extends('layouts.customer')

@section('title', $invitation->title . ' — ' . config('app.name'))
@section('page-title', 'Detail Undangan')

@section('content')
<div class="mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <a href="{{ route('customer.invitations.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar
    </a>
    <div class="d-flex flex-wrap gap-2">
        @if ($invitation->status === \App\Enums\InvitationStatus::Draft)
            <form method="POST" action="{{ route('customer.invitations.publish', $invitation) }}" onsubmit="return confirm('Publikasikan undangan ini ke halaman publik?')">
                @csrf
                <button type="submit" class="btn btn-success btn-sm">
                    <i class="bi bi-send-check me-1"></i> Publikasikan
                </button>
            </form>
        @elseif ($invitation->status === \App\Enums\InvitationStatus::Published)
            <a href="{{ route('public.invitation.show', $invitation->slug) }}" target="_blank" class="btn btn-outline-success btn-sm">
                <i class="bi bi-box-arrow-up-right me-1"></i> Buka Halaman Publik
            </a>
            <form method="POST" action="{{ route('customer.invitations.unpublish', $invitation) }}" onsubmit="return confirm('Batalkan publikasi dan jadikan undangan ini draft?')">
                @csrf
                <button type="submit" class="btn btn-outline-warning btn-sm">
                    <i class="bi bi-eye-slash me-1"></i> Jadikan Draft
                </button>
            </form>
        @endif
        <a href="{{ route('customer.invitations.guests.index', $invitation) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-people me-1"></i> Kelola Tamu
        </a>
        <a href="{{ route('customer.invitations.responses.index', $invitation) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-chat-heart me-1"></i> RSVP &amp; Ucapan
        </a>
        <a href="{{ route('customer.invitations.analytics', $invitation) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-bar-chart-line me-1"></i> Analytics
        </a>
        <a href="{{ route('customer.invitations.editor', $invitation) }}" class="btn btn-gold btn-sm">
            <i class="bi bi-pencil-square me-1"></i> Form Editor Konten
        </a>
        <a href="{{ route('customer.orders.create', ['invitation_id' => $invitation->id]) }}" class="btn btn-outline-dark btn-sm">
            <i class="bi bi-bag-plus me-1"></i> Beli / Perpanjang Paket
        </a>
        <a href="{{ route('customer.invitations.preview', $invitation) }}" target="_blank" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-eye me-1"></i> Preview Privat
        </a>
        <a href="{{ route('customer.invitations.edit', $invitation) }}" class="btn btn-primary btn-sm">
            <i class="bi bi-pencil me-1"></i> Edit Judul / Slug / Template
        </a>
        @can('delete', $invitation)
            <form method="POST" action="{{ route('customer.invitations.destroy', $invitation) }}" onsubmit="return confirm('Hapus draft undangan ini?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger btn-sm">Hapus Draft</button>
            </form>
        @endcan
    </div>
</div>

<div class="card di-card mb-4">
    <div class="card-body p-4">
        <div class="row g-3 align-items-center">
            <div class="col-md-5">
                <div class="text-muted small">Judul Undangan</div>
                <h2 class="h5 font-serif fw-bold mb-0">{{ $invitation->title }}</h2>
            </div>
            <div class="col-md-4">
                <div class="text-muted small">Slug Publik</div>
                <code>/{{ $invitation->slug }}</code>
            </div>
            <div class="col-md-3">
                <div class="text-muted small">Status</div>
                <x-status-badge :status="$invitation->status" />
            </div>
            <div class="col-md-5">
                <div class="text-muted small">Template</div>
                <div class="fw-semibold">{{ $invitation->template?->name }} ({{ $invitation->template?->category?->name }})</div>
            </div>
            <div class="col-md-4">
                <div class="text-muted small">Paket Aktif</div>
                <div class="fw-semibold">{{ $invitation->activeSubscription?->package?->name ?? 'Free' }}</div>
            </div>
            <div class="col-md-3">
                <div class="text-muted small">Kuota Paket</div>
                <div class="small">Galeri: {{ $features['max_gallery'] ?? 3 }} &bull; Tamu: {{ $features['max_guests'] ?? 25 }}</div>
            </div>
        </div>
    </div>
</div>

@if ($invitation->status === \App\Enums\InvitationStatus::Draft)
    <div class="card di-card mb-4">
        <div class="card-body p-4">
            <h3 class="h6 font-serif fw-bold mb-3">
                <i class="bi bi-clipboard-check me-1"></i> Syarat Publikasi
            </h3>
            @if (empty($publishErrors))
                <p class="small text-success mb-0">
                    <i class="bi bi-check-circle-fill me-1"></i> Semua syarat terpenuhi. Undangan siap dipublikasikan.
                </p>
            @else
                <p class="small text-muted mb-2">Lengkapi hal berikut sebelum mempublikasikan undangan:</p>
                <ul class="small text-danger mb-0 ps-3">
                    @foreach ($publishErrors as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
@endif

@if ($invitation->status === \App\Enums\InvitationStatus::Published)
    <div class="alert alert-success small mb-4" role="alert">
        <i class="bi bi-globe2 me-1"></i>
        Undangan ini sudah tayang di halaman publik:
        <a href="{{ route('public.invitation.show', $invitation->slug) }}" target="_blank" class="alert-link">{{ route('public.invitation.show', $invitation->slug) }}</a>
    </div>
@elseif ($invitation->status === \App\Enums\InvitationStatus::Suspended)
    <div class="alert alert-danger small mb-4" role="alert">
        <i class="bi bi-pause-circle me-1"></i> Undangan ini sedang ditangguhkan oleh admin dan tidak dapat diakses publik.
    </div>
@elseif ($invitation->status === \App\Enums\InvitationStatus::Expired)
    <div class="alert alert-warning small mb-4" role="alert">
        <i class="bi bi-clock-history me-1"></i> Masa aktif undangan ini telah berakhir.
    </div>
@endif

<div class="card di-card mb-4">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h3 class="h6 font-serif fw-bold mb-0">
                <i class="bi bi-card-checklist me-1"></i> Riwayat Paket &amp; Langganan
            </h3>
            <a href="{{ route('customer.subscriptions.index') }}" class="small text-decoration-none">Lihat Semua Riwayat</a>
        </div>

        @if ($invitation->subscriptions->isEmpty())
            <p class="small text-muted mb-0">Belum ada subscription berbayar untuk undangan ini.</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0 small">
                    <thead class="table-light text-muted">
                        <tr>
                            <th>Paket</th>
                            <th>Harga Saat Pembelian</th>
                            <th>Periode</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($invitation->subscriptions as $subscription)
                            <tr>
                                <td class="fw-semibold">{{ $subscription->displayPackageName() }}</td>
                                <td>Rp {{ number_format((float) $subscription->price_snapshot, 0, ',', '.') }}</td>
                                <td>
                                    {{ $subscription->start_at?->format('d M Y') ?? '-' }}
                                    s.d.
                                    {{ $subscription->end_at?->format('d M Y') ?? 'tanpa batas' }}
                                </td>
                                <td>
                                    <x-status-badge :status="$subscription->status" />
                                    @if ($subscription->latestLog)
                                        <div class="text-muted mt-1">{{ $subscription->latestLog->action }} &bull; {{ $subscription->latestLog->created_at?->format('d M Y H:i') }}</div>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('customer.subscriptions.show', $subscription) }}" class="btn btn-outline-primary btn-sm" title="Detail">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
