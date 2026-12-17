@extends('layouts.customer')

@section('title', 'Buat Order — ' . config('app.name'))
@section('page-title', 'Buat Order Paket')

@section('content')
<div class="mb-3">
    <a href="{{ route('customer.orders.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Pesanan
    </a>
</div>

@if ($invitations->isEmpty())
    <div class="card di-card">
        <div class="card-body p-4">
            <x-empty-state
                icon="bi-envelope-plus"
                title="Belum ada undangan"
                message="Buat undangan terlebih dahulu sebelum membeli paket berbayar."
            >
                <a href="{{ route('customer.invitations.create') }}" class="btn btn-primary btn-sm">Buat Undangan</a>
            </x-empty-state>
        </div>
    </div>
@else
    <form method="POST" action="{{ route('customer.orders.store') }}" class="card di-card">
        @csrf
        <div class="card-body p-4">
            <div class="alert alert-info small mb-4">
                <i class="bi bi-info-circle me-1"></i>
                Paket berbayar baru untuk undangan yang masih memiliki subscription aktif berbatas waktu akan menambah masa aktif subscription tersebut.
            </div>

            <div class="mb-4">
                <label for="invitation_id" class="form-label small fw-semibold">Pilih Undangan</label>
                <select name="invitation_id" id="invitation_id"
                        class="form-select @error('invitation_id') is-invalid @enderror" required>
                    <option value="">— Pilih undangan —</option>
                    @foreach ($invitations as $invitation)
                        <option value="{{ $invitation->id }}"
                                @selected((string) old('invitation_id', $selectedInvitationId) === (string) $invitation->id)>
                            {{ $invitation->title }} (/{{ $invitation->slug }})
                        </option>
                    @endforeach
                </select>
                @error('invitation_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-4">
                <span class="form-label small fw-semibold d-block">Pilih Paket</span>
                @error('package_id')
                    <div class="alert alert-danger small py-2">{{ $message }}</div>
                @enderror

                <div class="row g-3">
                    @foreach ($packages as $package)
                        @php($isPaid = (float) $package->price > 0)
                        @php($isSelected = (string) old('package_id') === (string) $package->id)
                        <div class="col-md-4">
                            <label class="card h-100 border {{ $isPaid ? '' : 'opacity-75' }} {{ $isSelected ? 'border-primary shadow-sm' : '' }}">
                                <div class="card-body p-3 d-flex flex-column">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <input type="radio" name="package_id" value="{{ $package->id }}"
                                               class="form-check-input mt-1"
                                               @checked($isSelected)
                                               @disabled(! $isPaid)>
                                        <span class="badge bg-light text-dark border">
                                            {{ $package->duration_days ? $package->duration_days . ' hari' : 'Tanpa batas' }}
                                        </span>
                                    </div>
                                    <h3 class="h6 font-serif fw-bold mb-1">{{ $package->name }}</h3>
                                    <div class="fw-bold mb-2">
                                        {{ $isPaid ? 'Rp ' . number_format((float) $package->price, 0, ',', '.') : 'Gratis' }}
                                    </div>
                                    @if ($package->description)
                                        <p class="small text-muted flex-grow-1 mb-0">{{ $package->description }}</p>
                                    @endif
                                    @if (! $isPaid)
                                        <div class="small text-muted mt-2">Paket gratis aktif otomatis tanpa pembayaran.</div>
                                    @endif
                                </div>
                            </label>
                        </div>
                    @endforeach
                </div>
            </div>

            @if ($manualTransferAccount)
                <div class="alert alert-light border small mb-4">
                    <div class="fw-semibold mb-1"><i class="bi bi-bank me-1"></i> Rekening Tujuan Transfer Manual</div>
                    <div>
                        {{ $manualTransferAccount['bank_name'] }} &bull;
                        <strong>{{ $manualTransferAccount['account_number'] }}</strong>
                        a.n. {{ $manualTransferAccount['account_holder'] }}
                    </div>
                    @if ($manualTransferAccount['notes'])
                        <div class="text-muted mt-1">{{ $manualTransferAccount['notes'] }}</div>
                    @endif
                    <div class="text-muted mt-1">Instruksi lengkap dan form unggah bukti tersedia setelah order dibuat.</div>
                </div>
            @else
                <div class="alert alert-warning small mb-4">
                    <i class="bi bi-exclamation-triangle me-1"></i>
                    Rekening tujuan transfer belum dikonfigurasi. Hubungi admin sebelum melakukan pembayaran.
                </div>
            @endif

            <div class="d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-cart-plus me-1"></i> Buat Order
                </button>
                <a href="{{ route('customer.orders.index') }}" class="btn btn-outline-secondary btn-sm">Batal</a>
            </div>
        </div>
    </form>
@endif
@endsection
