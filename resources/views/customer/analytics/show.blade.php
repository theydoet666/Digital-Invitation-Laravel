@extends('layouts.customer')

@section('title', 'Analytics ' . $invitation->title . ' - ' . config('app.name'))
@section('page-title', 'Analytics Undangan')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <h2 class="h5 font-serif fw-bold mb-0">{{ $invitation->title }}</h2>
            <x-status-badge :status="$invitation->status" />
        </div>
        <p class="text-muted small mb-0"><code>/{{ $invitation->slug }}</code></p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('customer.analytics.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Semua Analytics
        </a>
        <a href="{{ route('customer.invitations.show', $invitation) }}" class="btn btn-outline-secondary btn-sm">
            Detail Undangan
        </a>
        @if ($invitation->status === \App\Enums\InvitationStatus::Published)
            <a href="{{ route('public.invitation.show', $invitation->slug) }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-success btn-sm">
                <i class="bi bi-box-arrow-up-right me-1"></i> Halaman Publik
            </a>
        @endif
    </div>
</div>

@include('customer.analytics._filters', ['action' => route('customer.invitations.analytics', $invitation)])
@include('customer.analytics._stats')
@include('customer.analytics._charts')

<div class="card di-card">
    <div class="card-body p-4">
        <h2 class="h6 font-serif fw-bold mb-2">Catatan Metrik</h2>
        <ul class="small text-muted mb-0 ps-3">
            <li>Page views menghitung setiap tampilan halaman publik undangan pada rentang tanggal terpilih.</li>
            <li>Unique visitors dihitung dari token pengunjung anonim dalam cookie; alamat IP tidak disimpan.</li>
            <li>RSVP dan ucapan mengikuti tanggal kirim pada rentang tanggal terpilih, sedangkan jumlah tamu adalah total daftar tamu saat ini.</li>
        </ul>
    </div>
</div>
@endsection
