@extends('layouts.admin')

@section('title', 'Template Undangan — ' . config('app.name'))
@section('page-title', 'Template Undangan')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <form method="GET" action="{{ route('admin.templates.index') }}" class="d-flex flex-wrap gap-2">
        <select name="category_id" class="form-select form-select-sm" style="width: auto;">
            <option value="">Semua Kategori</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat->id }}" {{ (string) $categoryId === (string) $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
            @endforeach
        </select>
        <select name="status" class="form-select form-select-sm" style="width: auto;">
            <option value="">Semua Status</option>
            <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Active</option>
            <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>Inactive</option>
        </select>
        <button type="submit" class="btn btn-outline-primary btn-sm">Filter</button>
    </form>

    <a href="{{ route('admin.templates.create') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i> Tambah Template
    </a>
</div>

@if ($templates->isEmpty())
    <div class="card di-card">
        <x-empty-state icon="bi-palette2" title="Belum ada template" message="Tambahkan metadata template baru yang terhubung ke Blade view whitelist." />
    </div>
@else
    <div class="row g-4">
        @foreach ($templates as $template)
            <div class="col-md-6 col-xl-4">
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
                        @if ($template->is_featured)
                            <span class="badge bg-warning text-dark position-absolute top-0 end-0 m-2">Featured</span>
                        @endif
                    </div>
                    <div class="card-body p-3 d-flex flex-column small">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted">{{ $template->category?->name ?? '-' }}</span>
                            <x-status-badge :status="$template->status" />
                        </div>
                        <h2 class="h6 font-serif fw-bold mb-1">{{ $template->name }}</h2>
                        <div class="text-muted mb-2">View: <code>{{ $template->view_path }}</code></div>
                        <div class="text-muted mb-3">
                            Paket Min: <span class="fw-semibold">{{ $template->minimumPackage?->name ?? 'Semua Paket' }}</span>
                        </div>
                        <div class="mt-auto d-flex gap-2">
                            <a href="{{ route('admin.templates.preview', $template) }}" target="_blank" class="btn btn-outline-primary btn-sm flex-grow-1">
                                <i class="bi bi-eye me-1"></i> Preview
                            </a>
                            <a href="{{ route('admin.templates.edit', $template) }}" class="btn btn-outline-secondary btn-sm">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form method="POST" action="{{ route('admin.templates.destroy', $template) }}" onsubmit="return confirm('Hapus template ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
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
