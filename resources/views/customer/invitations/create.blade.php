@extends('layouts.customer')

@section('title', 'Buat Undangan Baru — ' . config('app.name'))
@section('page-title', 'Buat Undangan Baru')

@section('content')
<div class="mb-3">
    <a href="{{ route('customer.invitations.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card di-card">
            <div class="card-body p-4">
                <div class="alert alert-light border small mb-4">
                    Kuota undangan Anda saat ini: <strong>{{ $currentCount }} / {{ $maxInvitations }}</strong>
                </div>

                <form method="POST" action="{{ route('customer.invitations.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="title" class="form-label">Judul Undangan</label>
                        <input type="text" id="title" name="title" value="{{ old('title') }}"
                               class="form-control @error('title') is-invalid @enderror"
                               placeholder="Contoh: Pernikahan Andi & Sari" required>
                        @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label for="slug" class="form-label">Slug URL Undangan</label>
                        <div class="input-group">
                            <span class="input-group-text small text-muted">{{ url('/') }}/</span>
                            <input type="text" id="slug" name="slug" value="{{ old('slug') }}"
                                   class="form-control @error('slug') is-invalid @enderror"
                                   placeholder="andi-sari" required>
                            @error('slug') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="form-text">Gunakan huruf kecil, angka, dan tanda hubung (-).</div>
                    </div>

                    <div class="mb-4">
                        <label for="template_id" class="form-label">Pilih Template</label>
                        <select id="template_id" name="template_id" class="form-select @error('template_id') is-invalid @enderror" required>
                            <option value="">-- Pilih Template --</option>
                            @foreach ($templates as $tpl)
                                <option value="{{ $tpl->id }}" {{ (string) old('template_id', $selectedTemplateId) === (string) $tpl->id ? 'selected' : '' }}>
                                    {{ $tpl->name }} ({{ $tpl->category?->name ?? 'Umum' }})
                                </option>
                            @endforeach
                        </select>
                        @error('template_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-plus-circle me-1"></i> Buat Draft Undangan
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
