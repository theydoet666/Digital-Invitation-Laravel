@extends('layouts.customer')

@section('title', 'Analytics - ' . config('app.name'))
@section('page-title', 'Analytics')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h5 font-serif fw-bold mb-1">Analytics Undangan</h2>
        <p class="text-muted small mb-0">Pantau kunjungan, RSVP, tamu, dan ucapan untuk undangan milik Anda.</p>
    </div>
    <a href="{{ route('customer.dashboard') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
    </a>
</div>

@include('customer.analytics._filters', ['action' => route('customer.analytics.index')])
@include('customer.analytics._stats')
@include('customer.analytics._charts')

<div class="card di-card">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="h6 font-serif fw-bold mb-0">Analytics per Undangan</h2>
            <span class="text-muted small">Menampilkan {{ $invitations->count() }} dari {{ $invitations->total() }} undangan</span>
        </div>

        @if ($invitations->isEmpty())
            <x-empty-state
                icon="bi-envelope-plus"
                title="Belum ada undangan"
                message="Buat undangan pertama Anda untuk mulai melihat data analytics."
            >
                <a href="{{ route('customer.invitations.create') }}" class="btn btn-primary btn-sm">Buat Undangan</a>
            </x-empty-state>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light text-muted">
                        <tr>
                            <th class="ps-3">Undangan</th>
                            <th class="text-center">Page Views</th>
                            <th class="text-center">Unique Visitors</th>
                            <th class="text-center">RSVP Hadir</th>
                            <th class="text-center">Tidak Hadir</th>
                            <th class="text-center">Tamu</th>
                            <th class="text-center">Ucapan</th>
                            <th class="text-end pe-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($invitations as $invitation)
                            @php($metrics = $invitation->analytics)
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-semibold">{{ $invitation->title }}</div>
                                    <div class="text-muted"><code>/{{ $invitation->slug }}</code></div>
                                    <x-status-badge :status="$invitation->status" class="mt-1" />
                                </td>
                                <td class="text-center">{{ number_format($metrics['page_views']) }}</td>
                                <td class="text-center">{{ number_format($metrics['unique_visitors']) }}</td>
                                <td class="text-center">
                                    {{ number_format($metrics['rsvp_attending']) }}
                                    <div class="text-muted">{{ number_format($metrics['attending_guests']) }} orang</div>
                                </td>
                                <td class="text-center">{{ number_format($metrics['rsvp_not_attending']) }}</td>
                                <td class="text-center">{{ number_format($metrics['total_guests']) }}</td>
                                <td class="text-center">
                                    {{ number_format($metrics['total_comments']) }}
                                    @if ($metrics['pending_comments'] > 0)
                                        <div class="text-warning-emphasis">{{ number_format($metrics['pending_comments']) }} pending</div>
                                    @endif
                                </td>
                                <td class="text-end pe-3">
                                    <a href="{{ route('customer.invitations.analytics', $invitation) }}" class="btn btn-outline-primary btn-sm">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($invitations->hasPages())
                <div class="border-top pt-3 mt-2">{{ $invitations->links() }}</div>
            @endif
        @endif
    </div>
</div>
@endsection
