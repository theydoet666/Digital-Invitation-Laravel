@extends('layouts.admin')

@section('title', 'Kategori Template — ' . config('app.name'))
@section('page-title', 'Kategori Template')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="text-muted small mb-0">Kelola kategori untuk mengelompokkan template undangan.</p>
    <a href="{{ route('admin.template-categories.create') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i> Tambah Kategori
    </a>
</div>

<div class="card di-card">
    <div class="card-body p-0">
        @if ($categories->isEmpty())
            <x-empty-state icon="bi-tags" title="Belum ada kategori" message="Tambahkan kategori template pertama Anda." />
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light text-muted">
                        <tr>
                            <th class="ps-4">Nama &amp; Slug</th>
                            <th>Urutan</th>
                            <th class="text-center">Template</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($categories as $category)
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-semibold">{{ $category->name }}</div>
                                    <div class="text-muted"><code>{{ $category->slug }}</code></div>
                                </td>
                                <td>{{ $category->sort_order }}</td>
                                <td class="text-center">{{ $category->templates_count }}</td>
                                <td><x-status-badge :status="$category->status" /></td>
                                <td class="text-end pe-4">
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('admin.template-categories.edit', $category) }}" class="btn btn-outline-secondary btn-sm">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="POST" action="{{ route('admin.template-categories.destroy', $category) }}" onsubmit="return confirm('Hapus kategori ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm">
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
            @if ($categories->hasPages())
                <div class="p-3 border-top">{{ $categories->links() }}</div>
            @endif
        @endif
    </div>
</div>
@endsection
