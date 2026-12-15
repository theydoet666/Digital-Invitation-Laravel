@extends('layouts.customer')

@section('title', $invitation->title . ' — ' . config('app.name'))
@section('page-title', 'Detail Undangan')

@section('content')
<div class="mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <a href="{{ route('customer.invitations.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar
    </a>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('customer.invitations.editor', $invitation) }}" class="btn btn-gold btn-sm">
            <i class="bi bi-pencil-square me-1"></i> Form Editor Konten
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
@endsection
