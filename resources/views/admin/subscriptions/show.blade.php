@extends('layouts.admin')

@section('title', 'Langganan #' . $subscription->id . ' - ' . config('app.name'))
@section('page-title', 'Detail Langganan')

@section('content')
@php($features = is_array($subscription->features_snapshot) ? $subscription->features_snapshot : [])
@php($canCancel = in_array($subscription->status, [\App\Enums\SubscriptionStatus::Active, \App\Enums\SubscriptionStatus::Pending], true))

<div class="mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <a href="{{ route('admin.subscriptions.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar
    </a>
    <div class="d-flex flex-wrap gap-2">
        @if ($subscription->user)
            <a href="{{ route('admin.users.show', $subscription->user) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-person me-1"></i> Lihat Pelanggan
            </a>
        @endif
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card di-card h-100">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <div class="text-muted small">Langganan</div>
                        <h2 class="h5 font-serif fw-bold mb-0">#{{ $subscription->id }} &mdash; {{ $subscription->displayPackageName() }}</h2>
                    </div>
                    <x-status-badge :status="$subscription->status" />
                </div>

                <div class="row g-3 small">
                    <div class="col-sm-6">
                        <div class="text-muted">Pelanggan</div>
                        <div class="fw-semibold">{{ $subscription->user?->name ?? '-' }}</div>
                        <div class="text-muted">{{ $subscription->user?->email }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted">Undangan</div>
                        <div class="fw-semibold">{{ $subscription->invitation?->title ?? '-' }}</div>
                        @if ($subscription->invitation)
                            <div class="text-muted"><code>/{{ $subscription->invitation->slug }}</code></div>
                        @endif
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted">Paket (Snapshot Nama)</div>
                        <div class="fw-semibold">{{ $subscription->displayPackageName() }}</div>
                        <div class="text-muted">Paket saat ini: {{ $subscription->package?->name ?? '-' }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted">Harga Snapshot</div>
                        <div class="fw-semibold">Rp {{ number_format((float) $subscription->price_snapshot, 0, ',', '.') }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted">Mulai Aktif</div>
                        <div>{{ $subscription->start_at?->format('d M Y H:i') ?? '-' }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted">Berakhir</div>
                        <div>{{ $subscription->end_at?->format('d M Y H:i') ?? 'Tanpa batas waktu' }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card di-card h-100">
            <div class="card-body p-4">
                <h3 class="h6 font-serif fw-bold mb-3">Snapshot Fitur Paket</h3>
                @if (empty($features))
                    <p class="small text-muted mb-0">Snapshot fitur tidak tersedia.</p>
                @else
                    <ul class="list-unstyled small mb-0">
                        <li class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-muted">Maksimal Undangan</span>
                            <span>{{ $features['max_invitations'] ?? '-' }}</span>
                        </li>
                        <li class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-muted">Maksimal Galeri</span>
                            <span>{{ $features['max_gallery'] ?? '-' }}</span>
                        </li>
                        <li class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-muted">Maksimal Tamu</span>
                            <span>{{ $features['max_guests'] ?? '-' }}</span>
                        </li>
                        <li class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-muted">RSVP / Guestbook</span>
                            <span>{{ ! empty($features['rsvp']) ? 'Ya' : 'Tidak' }} / {{ ! empty($features['guestbook']) ? 'Ya' : 'Tidak' }}</span>
                        </li>
                        <li class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-muted">Musik / Digital Gift</span>
                            <span>{{ ! empty($features['music']) ? 'Ya' : 'Tidak' }} / {{ ! empty($features['digital_gift']) ? 'Ya' : 'Tidak' }}</span>
                        </li>
                        <li class="d-flex justify-content-between py-1">
                            <span class="text-muted">QR Code / Template Premium</span>
                            <span>{{ ! empty($features['qr_code']) ? 'Ya' : 'Tidak' }} / {{ ! empty($features['premium_templates']) ? 'Ya' : 'Tidak' }}</span>
                        </li>
                    </ul>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="card di-card mb-4">
    <div class="card-body p-4">
        <h3 class="h6 font-serif fw-bold mb-3">Histori Status &amp; Log Subscription</h3>
        @if ($subscription->logs->isEmpty())
            <p class="small text-muted mb-0">Belum ada log untuk subscription ini.</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0 small">
                    <thead class="table-light text-muted">
                        <tr>
                            <th>Waktu</th>
                            <th>Aksi</th>
                            <th>Status Lama</th>
                            <th>Status Baru</th>
                            <th>Oleh</th>
                            <th>Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($subscription->logs as $log)
                            <tr>
                                <td class="text-nowrap">{{ $log->created_at?->format('d M Y H:i') }}</td>
                                <td class="fw-semibold text-nowrap">{{ str_replace('_', ' ', $log->action) }}</td>
                                <td>
                                    @if ($log->old_status)
                                        <x-status-badge :status="$log->old_status" />
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($log->new_status)
                                        <x-status-badge :status="$log->new_status" />
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>{{ $log->user?->name ?? 'Sistem' }}</td>
                                <td>{{ $log->notes ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

@if ($canCancel && auth()->user()->can('cancel', $subscription))
    <div class="card di-card border-danger-subtle">
        <div class="card-body p-4">
            <h3 class="h6 font-serif fw-bold text-danger mb-2">Batalkan Subscription</h3>
            <p class="small text-muted mb-3">
                Pembatalan menghentikan masa aktif subscription dan menghentikan akses publik undangan yang sedang tayang.
                Status order dan pembayaran tidak diubah otomatis.
            </p>
            <form method="POST" action="{{ route('admin.subscriptions.cancel', $subscription) }}"
                  onsubmit="return confirm('Batalkan subscription ini? Tindakan ini akan menghentikan akses publik undangan.')">
                @csrf
                <div class="mb-3">
                    <label for="reason" class="form-label small fw-semibold">Alasan Pembatalan</label>
                    <textarea id="reason" name="reason" rows="3"
                              class="form-control form-control-sm @error('reason') is-invalid @enderror"
                              maxlength="500" required>{{ old('reason') }}</textarea>
                    @error('reason')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <button type="submit" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-x-circle me-1"></i> Batalkan Subscription
                </button>
            </form>
        </div>
    </div>
@endif
@endsection
