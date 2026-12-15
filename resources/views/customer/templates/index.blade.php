@extends('layouts.customer')

@section('title', 'Pilih Template — ' . config('app.name'))
@section('page-title', 'Galeri Template')

@section('content')
@if ($templates->isEmpty())
    <div class="card di-card">
        <x-empty-state icon="bi-palette2" title="Belum ada template aktif" message="Template akan segera tersedia." />
    </div>
@else
    <div class="row g-4">
        @foreach ($templates as $template)
            <div class="col-md-6 col-lg-4">
                <div class="card di-card h-100 overflow-hidden">
                    <div class="di-template-thumb position-relative">
                        @if ($template->thumbnail_path)
                            <img src="{{ asset('storage/' . $template->thumbnail_path) }}" alt="{{ $template->name }}" class="w-100 h-100 object-fit-cover">
                        @else
                            <div class="text-center p-3">
                                <i class="bi bi-envelope-paper-heart fs-1 d-block mb-1"></i>
                                <span class="font-serif">{{ $template->name }}</span>
                            </div>
                        @endif
                    </div>
                    <div class="card-body p-3 d-flex flex-column small">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted">{{ $template->category?->name ?? '-' }}</span>
                            @if ($template->minimumPackage && (float) $template->minimumPackage->price > 0)
                                <span class="badge bg-warning-subtle text-warning-emphasis">{{ $template->minimumPackage->name }}</span>
                            @else
                                <span class="badge bg-success-subtle text-success">Gratis</span>
                            @endif
                        </div>
                        <h2 class="h6 font-serif fw-bold mb-1">{{ $template->name }}</h2>
                        <p class="text-muted flex-grow-1 mb-3">{{ $template->description }}</p>
                        <a href="{{ route('customer.invitations.create', ['template_id' => $template->id]) }}" class="btn btn-primary btn-sm w-100">
                            Gunakan Template Ini
                        </a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    @if ($templates->hasPages())
        <div class="mt-4">{{ $templates->links() }}</div>
    @endif
@endif
@endsection
