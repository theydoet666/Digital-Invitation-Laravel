@extends('layouts.customer')

@section('title', 'Undangan Saya — ' . config('app.name'))
@section('page-title', 'Undangan Saya')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="text-muted small mb-0">Kelola seluruh draft dan undangan yang Anda miliki.</p>
    <a href="{{ route('customer.invitations.create') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i> Buat Undangan Baru
    </a>
</div>

<div class="card di-card">
    <div class="card-body p-0">
        @if ($invitations->isEmpty())
            <x-empty-state icon="bi-envelope-heart" title="Belum ada undangan" message="Mulai buat undangan pernikahan digital pertama Anda.">
                <a href="{{ route('customer.invitations.create') }}" class="btn btn-primary btn-sm">Buat Undangan</a>
            </x-empty-state>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light text-muted">
                        <tr>
                            <th class="ps-4">Judul &amp; Slug</th>
                            <th>Template</th>
                            <th>Paket Aktif</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($invitations as $invitation)
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-semibold">{{ $invitation->title }}</div>
                                    <div class="text-muted"><code>/{{ $invitation->slug }}</code></div>
                                </td>
                                <td>{{ $invitation->template?->name ?? '-' }}</td>
                                <td>{{ $invitation->activeSubscription?->package?->name ?? 'Free' }}</td>
                                <td><x-status-badge :status="$invitation->status" /></td>
                                <td class="text-end pe-4">
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('customer.invitations.show', $invitation) }}" class="btn btn-outline-primary btn-sm" title="Detail">
                                            <i class="bi bi-folder2-open"></i>
                                        </a>
                                        <a href="{{ route('customer.invitations.edit', $invitation) }}" class="btn btn-outline-secondary btn-sm" title="Edit Dasar">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="{{ route('customer.invitations.preview', $invitation) }}" target="_blank" class="btn btn-outline-secondary btn-sm" title="Preview">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="{{ route('customer.invitations.guests.index', $invitation) }}" class="btn btn-outline-secondary btn-sm" title="Kelola Tamu">
                                            <i class="bi bi-people"></i>
                                        </a>
                                        <a href="{{ route('customer.invitations.responses.index', $invitation) }}" class="btn btn-outline-secondary btn-sm" title="RSVP &amp; Ucapan">
                                            <i class="bi bi-chat-heart"></i>
                                        </a>
                                        @can('delete', $invitation)
                                            <form method="POST" action="{{ route('customer.invitations.destroy', $invitation) }}" onsubmit="return confirm('Hapus draft undangan ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus Draft">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($invitations->hasPages())
                <div class="p-3 border-top">{{ $invitations->links() }}</div>
            @endif
        @endif
    </div>
</div>
@endsection
