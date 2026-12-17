@extends('layouts.customer')

@section('title', 'RSVP & Ucapan — ' . $invitation->title)
@section('page-title', 'RSVP & Ucapan: ' . $invitation->title)

@section('content')
<div class="mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <a href="{{ route('customer.invitations.show', $invitation) }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Detail Undangan
    </a>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('customer.invitations.guests.index', $invitation) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-people me-1"></i> Kelola Tamu
        </a>
        @if ($invitation->status === \App\Enums\InvitationStatus::Published)
            <a href="{{ route('public.invitation.show', $invitation->slug) }}" target="_blank" rel="noopener noreferrer"
               class="btn btn-outline-success btn-sm">
                <i class="bi bi-box-arrow-up-right me-1"></i> Buka Halaman Publik
            </a>
        @endif
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card di-card h-100">
            <div class="card-body p-3">
                <div class="text-muted small">RSVP Hadir</div>
                <div class="fs-4 fw-bold">{{ $rsvpStats['attending_submissions'] }}</div>
                <div class="small text-muted">Total tamu hadir: {{ $rsvpStats['total_attending_guests'] }} orang</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card di-card h-100">
            <div class="card-body p-3">
                <div class="text-muted small">RSVP Tidak Hadir</div>
                <div class="fs-4 fw-bold">{{ $rsvpStats['not_attending_submissions'] }}</div>
                <div class="small text-muted">Total konfirmasi: {{ $rsvpStats['attending_submissions'] + $rsvpStats['not_attending_submissions'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card di-card h-100">
            <div class="card-body p-3">
                <div class="text-muted small">Ucapan Menunggu Moderasi</div>
                <div class="fs-4 fw-bold">{{ $commentStats['pending'] }}</div>
                <div class="small text-muted">Total ucapan: {{ $commentStats['total'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card di-card h-100">
            <div class="card-body p-3">
                <div class="text-muted small">Ucapan Disetujui</div>
                <div class="fs-4 fw-bold">{{ $commentStats['approved'] }}</div>
                <div class="small text-muted">Ditolak: {{ $commentStats['rejected'] }}</div>
            </div>
        </div>
    </div>
</div>

<div class="card di-card mb-4">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="h6 font-serif fw-bold mb-0">
                <i class="bi bi-calendar-check me-1"></i> Rekap RSVP
            </h2>
            <div class="btn-group btn-group-sm" role="group" aria-label="Filter kehadiran">
                <a href="{{ route('customer.invitations.responses.index', $invitation) }}"
                   class="btn {{ $attendanceFilter === null ? 'btn-primary' : 'btn-outline-primary' }}">Semua</a>
                <a href="{{ route('customer.invitations.responses.index', ['invitation' => $invitation, 'attendance' => \App\Enums\AttendanceStatus::Attending->value]) }}"
                   class="btn {{ $attendanceFilter === \App\Enums\AttendanceStatus::Attending->value ? 'btn-primary' : 'btn-outline-primary' }}">Hadir</a>
                <a href="{{ route('customer.invitations.responses.index', ['invitation' => $invitation, 'attendance' => \App\Enums\AttendanceStatus::NotAttending->value]) }}"
                   class="btn {{ $attendanceFilter === \App\Enums\AttendanceStatus::NotAttending->value ? 'btn-primary' : 'btn-outline-primary' }}">Tidak Hadir</a>
            </div>
        </div>

        @if ($rsvps->isEmpty())
            <p class="small text-muted text-center py-4 mb-0">
                {{ $attendanceFilter !== null ? 'Tidak ada RSVP yang cocok dengan filter ini.' : 'Belum ada konfirmasi kehadiran dari tamu.' }}
            </p>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light text-muted">
                        <tr>
                            <th class="ps-3">Nama Tamu</th>
                            <th>Kehadiran</th>
                            <th class="text-center">Jumlah Orang</th>
                            <th>Pesan</th>
                            <th>Waktu Kirim</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rsvps as $rsvp)
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-semibold">{{ $rsvp->guest_name }}</div>
                                    @if ($rsvp->guest_id)
                                        <div class="text-muted">via link personal</div>
                                    @endif
                                </td>
                                <td><x-status-badge :status="$rsvp->attendance_status" /></td>
                                <td class="text-center">{{ $rsvp->guest_count }}</td>
                                <td style="max-width: 320px; white-space: pre-line;">{{ $rsvp->message ?: '-' }}</td>
                                <td class="text-nowrap">{{ $rsvp->submitted_at?->format('d M Y H:i') ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($rsvps->hasPages())
                <div class="pt-3 border-top">{{ $rsvps->links() }}</div>
            @endif
        @endif
    </div>
</div>

<div class="card di-card">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="h6 font-serif fw-bold mb-0">
                <i class="bi bi-chat-heart me-1"></i> Moderasi Ucapan (Guestbook)
            </h2>
            <div class="btn-group btn-group-sm flex-wrap" role="group" aria-label="Filter status ucapan">
                <a href="{{ route('customer.invitations.responses.index', $invitation) }}"
                   class="btn {{ $statusFilter === null ? 'btn-primary' : 'btn-outline-primary' }}">Semua ({{ $commentStats['total'] }})</a>
                <a href="{{ route('customer.invitations.responses.index', ['invitation' => $invitation, 'status' => \App\Enums\CommentStatus::Pending->value]) }}"
                   class="btn {{ $statusFilter === \App\Enums\CommentStatus::Pending->value ? 'btn-primary' : 'btn-outline-primary' }}">Pending ({{ $commentStats['pending'] }})</a>
                <a href="{{ route('customer.invitations.responses.index', ['invitation' => $invitation, 'status' => \App\Enums\CommentStatus::Approved->value]) }}"
                   class="btn {{ $statusFilter === \App\Enums\CommentStatus::Approved->value ? 'btn-primary' : 'btn-outline-primary' }}">Disetujui ({{ $commentStats['approved'] }})</a>
                <a href="{{ route('customer.invitations.responses.index', ['invitation' => $invitation, 'status' => \App\Enums\CommentStatus::Rejected->value]) }}"
                   class="btn {{ $statusFilter === \App\Enums\CommentStatus::Rejected->value ? 'btn-primary' : 'btn-outline-primary' }}">Ditolak ({{ $commentStats['rejected'] }})</a>
            </div>
        </div>

        <p class="small text-muted mb-3">
            Ucapan berstatus <strong>pending</strong> belum tampil di halaman publik. Setujui untuk menampilkannya atau tolak untuk menyembunyikannya.
        </p>

        @if ($comments->isEmpty())
            <p class="small text-muted text-center py-4 mb-0">
                {{ $statusFilter !== null ? 'Tidak ada ucapan dengan status ini.' : 'Belum ada ucapan dari tamu.' }}
            </p>
        @else
            <div class="d-flex flex-column gap-3">
                @foreach ($comments as $comment)
                    <div class="border rounded-3 p-3">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                            <div>
                                <span class="fw-semibold">{{ $comment->guest_name }}</span>
                                @if ($comment->guest_id)
                                    <span class="badge bg-light text-dark border ms-1">link personal</span>
                                @endif
                                <div class="small text-muted">
                                    Dikirim {{ $comment->created_at?->format('d M Y H:i') }}
                                    @if ($comment->approved_at)
                                        &bull; Disetujui {{ $comment->approved_at->format('d M Y H:i') }}
                                    @endif
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <x-status-badge :status="$comment->status" />
                                @if ($comment->status !== \App\Enums\CommentStatus::Approved)
                                    <form method="POST" action="{{ route('customer.invitations.responses.comments.approve', [$invitation, $comment]) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-success btn-sm">
                                            <i class="bi bi-check2 me-1"></i>Setujui
                                        </button>
                                    </form>
                                @endif
                                @if ($comment->status !== \App\Enums\CommentStatus::Rejected)
                                    <form method="POST" action="{{ route('customer.invitations.responses.comments.reject', [$invitation, $comment]) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-danger btn-sm">
                                            <i class="bi bi-x-lg me-1"></i>Tolak
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                        <div class="small" style="white-space: pre-line;">{{ $comment->message }}</div>
                    </div>
                @endforeach
            </div>
            @if ($comments->hasPages())
                <div class="pt-3 mt-3 border-top">{{ $comments->links() }}</div>
            @endif
        @endif
    </div>
</div>
@endsection
