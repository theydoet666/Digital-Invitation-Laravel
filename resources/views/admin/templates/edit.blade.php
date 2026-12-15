@extends('layouts.admin')

@section('title', 'Edit Template — ' . $template->name)
@section('page-title', 'Edit Template Undangan')

@section('content')
<div class="mb-3">
    <a href="{{ route('admin.templates.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card di-card">
            <div class="card-body p-4">
                <form method="POST" action="{{ route('admin.templates.update', $template) }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label">Nama Template</label>
                            <input type="text" id="name" name="name" value="{{ old('name', $template->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="slug" class="form-label">Slug</label>
                            <input type="text" id="slug" name="slug" value="{{ old('slug', $template->slug) }}" class="form-control @error('slug') is-invalid @enderror">
                            @error('slug') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="template_category_id" class="form-label">Kategori</label>
                            <select id="template_category_id" name="template_category_id" class="form-select" required>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}" {{ old('template_category_id', $template->template_category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="minimum_package_id" class="form-label">Paket Minimum</label>
                            <select id="minimum_package_id" name="minimum_package_id" class="form-select">
                                <option value="">Semua Paket (Gratis)</option>
                                @foreach ($packages as $pkg)
                                    <option value="{{ $pkg->id }}" {{ old('minimum_package_id', $template->minimum_package_id) == $pkg->id ? 'selected' : '' }}>{{ $pkg->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="view_path" class="form-label">View Path (Whitelist Developer)</label>
                        <select id="view_path" name="view_path" class="form-select @error('view_path') is-invalid @enderror" required>
                            @foreach ($allowedViews as $path => $label)
                                <option value="{{ $path }}" {{ old('view_path', $template->view_path) === $path ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('view_path') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Deskripsi</label>
                        <textarea id="description" name="description" rows="3" class="form-control">{{ old('description', $template->description) }}</textarea>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="thumbnail" class="form-label">Ganti Thumbnail (opsional)</label>
                            <input type="file" id="thumbnail" name="thumbnail" accept="image/jpeg,image/png,image/webp" class="form-control @error('thumbnail') is-invalid @enderror">
                            @error('thumbnail') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="preview" class="form-label">Ganti Gambar Preview (opsional)</label>
                            <input type="file" id="preview" name="preview" accept="image/jpeg,image/png,image/webp" class="form-control @error('preview') is-invalid @enderror">
                            @error('preview') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="row g-3 mb-4 align-items-center">
                        <div class="col-md-4">
                            <label for="status" class="form-label">Status</label>
                            <select id="status" name="status" class="form-select">
                                <option value="active" {{ old('status', $template->status) === 'active' ? 'selected' : '' }}>Active</option>
                                <option value="inactive" {{ old('status', $template->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="sort_order" class="form-label">Urutan</label>
                            <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $template->sort_order) }}" min="0" class="form-control">
                        </div>
                        <div class="col-md-4 pt-md-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="is_featured" name="is_featured" value="1" {{ old('is_featured', $template->is_featured) ? 'checked' : '' }}>
                                <label class="form-check-label" for="is_featured">Tandai Featured</label>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">Perbarui Template</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
