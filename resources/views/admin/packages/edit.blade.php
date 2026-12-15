@extends('layouts.admin')

@section('title', 'Edit Paket — ' . $package->name)
@section('page-title', 'Edit Paket Berlangganan')

@section('content')
<div class="mb-3">
    <a href="{{ route('admin.packages.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<div class="card di-card">
    <div class="card-body p-4">
        <form method="POST" action="{{ route('admin.packages.update', $package) }}">
            @csrf
            @method('PUT')
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="name" class="form-label">Nama Paket</label>
                    <input type="text" id="name" name="name" value="{{ old('name', $package->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label for="slug" class="form-label">Slug</label>
                    <input type="text" id="slug" name="slug" value="{{ old('slug', $package->slug) }}" class="form-control @error('slug') is-invalid @enderror">
                    @error('slug') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="mb-3">
                <label for="description" class="form-label">Deskripsi</label>
                <textarea id="description" name="description" rows="2" class="form-control">{{ old('description', $package->description) }}</textarea>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <label for="price" class="form-label">Harga (Rp)</label>
                    <input type="number" step="0.01" min="0" id="price" name="price" value="{{ old('price', $package->price) }}" class="form-control @error('price') is-invalid @enderror" required>
                    @error('price') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3">
                    <label for="duration_days" class="form-label">Durasi (hari)</label>
                    <input type="number" min="1" id="duration_days" name="duration_days" value="{{ old('duration_days', $package->duration_days) }}" class="form-control @error('duration_days') is-invalid @enderror">
                    @error('duration_days') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3">
                    <label for="status" class="form-label">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="active" {{ old('status', $package->status) === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ old('status', $package->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="sort_order" class="form-label">Urutan</label>
                    <input type="number" min="0" id="sort_order" name="sort_order" value="{{ old('sort_order', $package->sort_order) }}" class="form-control">
                </div>
            </div>

            <hr class="my-4">
            <h2 class="h6 font-serif fw-bold mb-3">Pengaturan Fitur Dinamis</h2>
            <div class="row g-3 mb-4">
                @foreach ($definitions as $key => $meta)
                    @php $val = old("features.{$key}", $featureValues[$key] ?? $meta['default']); @endphp
                    <div class="col-md-4">
                        @if ($meta['type'] === 'integer')
                            <label for="feat_{{ $key }}" class="form-label small">{{ $meta['label'] }} (<code>{{ $key }}</code>)</label>
                            <input type="number" min="0" id="feat_{{ $key }}" name="features[{{ $key }}]"
                                   value="{{ $val }}"
                                   class="form-control form-control-sm @error("features.{$key}") is-invalid @enderror" required>
                        @else
                            <div class="form-check pt-md-4">
                                <input class="form-check-input" type="checkbox" id="feat_{{ $key }}" name="features[{{ $key }}]" value="1"
                                       {{ filter_var($val, FILTER_VALIDATE_BOOLEAN) ? 'checked' : '' }}>
                                <label class="form-check-label small" for="feat_{{ $key }}">
                                    {{ $meta['label'] }} (<code>{{ $key }}</code>)
                                </label>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            <button type="submit" class="btn btn-primary">Perbarui Paket</button>
        </form>
    </div>
</div>
@endsection
