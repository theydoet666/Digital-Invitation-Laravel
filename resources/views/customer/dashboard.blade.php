@extends('layouts.customer')

@section('title', 'Customer Dashboard — ' . config('app.name'))
@section('page-title', 'Dashboard')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h5 font-serif fw-bold mb-1">Halo, {{ auth()->user()->name }}</h2>
        <p class="text-muted small mb-0">
            Kuota undangan: <strong>{{ $stats['total_invitations'] }} / {{ $stats['max_invitations'] }}</strong>
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('customer.analytics.index') }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-bar-chart-line me-1"></i> Lihat Analytics
        </a>
        <a href="{{ route('customer.invitations.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Buat Undangan Baru
        </a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-4">
        <x-stat-card
            label="Total Undangan"
            :value="$stats['total_invitations']"
            icon="bi-envelope-heart"
            :hint="'Draft: ' . $stats['draft_invitations'] . ' • Published: ' . $stats['published_invitations']"
        />
    </div>
    <div class="col-sm-6 col-xl-4">
        <x-stat-card
            label="Page Views"
            :value="number_format($stats['page_views'])"
            icon="bi-eye"
            :hint="'Unique visitors: ' . number_format($stats['unique_visitors'])"
        />
    </div>
    <div class="col-sm-6 col-xl-4">
        <x-stat-card label="Total Tamu" :value="$stats['total_guests']" icon="bi-people" />
    </div>
    <div class="col-sm-6 col-xl-4">
        <x-stat-card
            label="RSVP Hadir"
            :value="$stats['rsvp_attending']"
            icon="bi-calendar-check"
            :hint="'Tidak Hadir: ' . $stats['rsvp_not_attending']"
        />
    </div>
    <div class="col-sm-6 col-xl-4">
        <x-stat-card label="Total Ucapan" :value="$stats['total_comments']" icon="bi-chat-heart" />
    </div>
    <div class="col-sm-6 col-xl-4">
        <x-stat-card
            label="Unique Visitors"
            :value="number_format($stats['unique_visitors'])"
            icon="bi-person-badge"
            hint="Pengunjung unik tanpa menyimpan IP"
        />
    </div>
</div>

<div class="card di-card">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="h6 font-serif fw-bold mb-0">Undangan Saya</h3>
            <a href="{{ route('customer.invitations.index') }}" class="small text-decoration-none">Lihat Semua</a>
        </div>

        @if ($invitations->isEmpty())
            <x-empty-state
                icon="bi-envelope-plus"
                title="Belum ada undangan"
                message="Buat undangan pernikahan digital pertama Anda sekarang."
            >
                <a href="{{ route('customer.invitations.create') }}" class="btn btn-primary btn-sm">Buat Undangan</a>
            </x-empty-state>
        @else
            <div class="row g-3">
                @foreach ($invitations->take(6) as $invitation)
                    <div class="col-md-6 col-lg-4">
                        <div class="card border h-100">
                            <div class="card-body p-3 d-flex flex-column small">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="text-muted">{{ $invitation->template?->name ?? '-' }}</span>
                                    <x-status-badge :status="$invitation->status" />
                                </div>
                                <h4 class="h6 font-serif fw-bold mb-1">{{ $invitation->title }}</h4>
                                <div class="text-muted mb-3"><code>/{{ $invitation->slug }}</code></div>
                                <div class="mt-auto d-flex gap-2">
                                    <a href="{{ route('customer.invitations.show', $invitation) }}" class="btn btn-primary btn-sm flex-grow-1">Kelola</a>
                                    <a href="{{ route('customer.invitations.preview', $invitation) }}" target="_blank" class="btn btn-outline-secondary btn-sm" title="Preview">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
