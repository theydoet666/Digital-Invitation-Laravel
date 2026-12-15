@extends('layouts.customer')

@section('title', 'Edit Undangan — ' . $invitation->title)
@section('page-title', 'Edit Informasi Dasar Undangan')

@section('content')
<div class="mb-3">
    <a href="{{ route('customer.invitations.show', $invitation) }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Detail
    </a>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card di-card">
            <div class="card-body p-4">
                <form method="POST" action="{{ route('customer.invitations.update', $invitation) }}">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="title" class="form-label">Judul Undangan</label>
                        <input type="text" id="title" name="title" value="{{ old('title', $invitation->title) }}"
                               class="form-control @error('title') is-invalid @enderror" required>
                        @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label for="slug" class="form-label">Slug URL Undangan</label>
                        <div class="input-group">
                            <span class="input-group-text small text-muted">{{ url('/') }}/</span>
                            <input type="text" id="slug" name="slug" value="{{ old('slug', $invitation->slug) }}"
                                   class="form-control @error('slug') is-invalid @enderror" required>
                            @error('slug') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="template_id" class="form-label">Template</label>
                        <select id="template_id" name="template_id" class="form-select @error('template_id') is-invalid @enderror" required>
                            @foreach ($templates as $tpl)
                                <option value="{{ $tpl->id }}" {{ (string) old('template_id', $invitation->template_id) === (string) $tpl->id ? 'selected' : '' }}>
                                    {{ $tpl->name }} ({{ $tpl->category?->name ?? 'Umum' }})
                                </option>
                            @endforeach
                        </select>
                        @error('template_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
