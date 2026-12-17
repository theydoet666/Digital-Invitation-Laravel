@extends('layouts.customer')

@section('title', 'Detail Langganan - ' . config('app.name'))
@section('page-title', 'Detail Langganan')

@section('content')
@php($features = is_array($subscription->features_snapshot) ? $subscription->features_snapshot : [])

<div class="mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <a href="{{ route('customer.subscriptions.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Riwayat
    </a>
    @if ($subscription->invitation)
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('customer.invitations.show', $subscription->invitation) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-envelope-heart me-1"></i> Lihat Undangan
            </a>
            <a href="{{ route('customer.orders.create', ['invitation_id' => $subscription->invitation_id]) }}" class="btn btn-primary btn-sm">
                <i class="bi bi-bag-plus me-1"></i> Beli / Perpanjang Paket
            </a>
        </div>
    @endif
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card di-card h-100">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <div class="text-muted small">Paket</div>
                        <h2 class="h5 font-serif fw-bold mb-0">{{ $subscription->displayPackageName() }}</h2>
                    </div>
                    <x-status-badge :status="$subscription->status" />
                </div>

                <div class="row g-3 small">
                    <div class="col-sm-6">
                        <div class="text-muted">Undangan</div>
                        <div class="fw-semibold">{{ $subscription->invitation?->title ?? '-' }}</div>
                        @if ($subscription->invitation)
                            <div class="text-muted"><code>/{{ $subscription->invitation->slug }}</code></div>
                        @endif
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted">Harga Saat Pembelian</div>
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
                    <div class="col-sm-6">
                        <div class="text-muted">Nama Paket Saat Pembelian</div>
                        <div>{{ $subscription->package_name_snapshot ?? $subscription->displayPackageName() }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted">Perpanjangan Otomatis</div>
                        <div>{{ $subscription->auto_renew ? 'Aktif' : 'Nonaktif' }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card di-card h-100">
            <div class="card-body p-4">
                <h3 class="h6 font-serif fw-bold mb-3">Fitur Paket (Snapshot)</h3>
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

<div class="card di-card">
    <div class="card-body p-4">
        <h3 class="h6 font-serif fw-bold mb-3">Riwayat Status Subscription</h3>
        @if ($subscription->logs->isEmpty())
            <p class="small text-muted mb-0">Belum ada riwayat perubahan status.</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0 small">
                    <thead class="table-light text-muted">
                        <tr>
                            <th>Waktu</th>
                            <th>Aksi</th>
                            <th>Status Lama</th>
                            <th>Status Baru</th>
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
                                <td>{{ $log->notes ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
