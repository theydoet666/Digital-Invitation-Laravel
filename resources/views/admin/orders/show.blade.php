@extends('layouts.admin')

@section('title', 'Order ' . $order->order_number . ' — ' . config('app.name'))
@section('page-title', 'Detail Pesanan')

@section('content')
@php($snapshot = is_array($order->package_snapshot) ? $order->package_snapshot : [])
@php($snapshotFeatures = is_array($snapshot['features'] ?? null) ? $snapshot['features'] : [])

<div class="mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <a href="{{ route('admin.orders.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Pesanan
    </a>
    @if ($order->user)
        <a href="{{ route('admin.users.show', $order->user) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-person me-1"></i> Lihat Pelanggan
        </a>
    @endif
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card di-card h-100">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <div class="text-muted small">Nomor Order</div>
                        <h2 class="h5 font-serif fw-bold mb-0">{{ $order->order_number }}</h2>
                    </div>
                    <x-status-badge :status="$order->status" />
                </div>

                <div class="row g-3 small">
                    <div class="col-sm-6">
                        <div class="text-muted">Pelanggan</div>
                        <div class="fw-semibold">{{ $order->user?->name ?? '-' }}</div>
                        <div class="text-muted">{{ $order->user?->email }}</div>
                        @if ($order->user?->phone)
                            <div class="text-muted">{{ $order->user->phone }}</div>
                        @endif
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted">Undangan</div>
                        <div class="fw-semibold">{{ $order->invitation?->title ?? '-' }}</div>
                        @if ($order->invitation)
                            <div class="text-muted"><code>/{{ $order->invitation->slug }}</code></div>
                        @endif
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted">Paket</div>
                        <div class="fw-semibold">{{ $snapshot['name'] ?? $order->package?->name ?? '-' }}</div>
                        <div class="text-muted">
                            {{ ($snapshot['duration_days'] ?? $order->package?->duration_days) ? (($snapshot['duration_days'] ?? $order->package?->duration_days) . ' hari') : 'Tanpa batas durasi' }}
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted">Batas Pembayaran</div>
                        <div>{{ $order->expires_at?->format('d M Y H:i') ?? '-' }}</div>
                    </div>
                </div>

                <hr>

                <div class="small">
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-muted">Subtotal</span>
                        <span>Rp {{ number_format((float) $order->subtotal, 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-muted">Diskon</span>
                        <span>Rp {{ number_format((float) $order->discount_amount, 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-top fw-bold">
                        <span>Total</span>
                        <span>Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card di-card h-100">
            <div class="card-body p-4">
                <h3 class="h6 font-serif fw-bold mb-3">Snapshot Fitur Paket</h3>
                @if (empty($snapshotFeatures))
                    <p class="small text-muted mb-0">Snapshot fitur tidak tersedia.</p>
                @else
                    <ul class="list-unstyled small mb-0">
                        <li class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-muted">Maksimal Undangan</span>
                            <span>{{ $snapshotFeatures['max_invitations'] ?? '-' }}</span>
                        </li>
                        <li class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-muted">Maksimal Galeri</span>
                            <span>{{ $snapshotFeatures['max_gallery'] ?? '-' }}</span>
                        </li>
                        <li class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-muted">Maksimal Tamu</span>
                            <span>{{ $snapshotFeatures['max_guests'] ?? '-' }}</span>
                        </li>
                        <li class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-muted">RSVP / Guestbook</span>
                            <span>{{ ! empty($snapshotFeatures['rsvp']) ? 'Ya' : 'Tidak' }} / {{ ! empty($snapshotFeatures['guestbook']) ? 'Ya' : 'Tidak' }}</span>
                        </li>
                        <li class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-muted">Musik / Digital Gift</span>
                            <span>{{ ! empty($snapshotFeatures['music']) ? 'Ya' : 'Tidak' }} / {{ ! empty($snapshotFeatures['digital_gift']) ? 'Ya' : 'Tidak' }}</span>
                        </li>
                        <li class="d-flex justify-content-between py-1">
                            <span class="text-muted">QR Code / Template Premium</span>
                            <span>{{ ! empty($snapshotFeatures['qr_code']) ? 'Ya' : 'Tidak' }} / {{ ! empty($snapshotFeatures['premium_templates']) ? 'Ya' : 'Tidak' }}</span>
                        </li>
                    </ul>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="card di-card">
    <div class="card-body p-4">
        <h3 class="h6 font-serif fw-bold mb-3">
            <i class="bi bi-credit-card me-1"></i> Riwayat Pembayaran Order
        </h3>

        @if ($order->payments->isEmpty())
            <p class="small text-muted mb-0">Belum ada pembayaran untuk order ini.</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0 small">
                    <thead class="table-light text-muted">
                        <tr>
                            <th>Metode</th>
                            <th class="text-end">Nominal</th>
                            <th>Status</th>
                            <th>Dikirim</th>
                            <th>Diverifikasi</th>
                            <th>Catatan</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($order->payments as $payment)
                            <tr>
                                <td>{{ $payment->payment_method === \App\Services\PaymentService::MANUAL_METHOD ? 'Transfer Manual' : $payment->payment_method }}</td>
                                <td class="text-end">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                                <td><x-status-badge :status="$payment->status" /></td>
                                <td class="text-nowrap">{{ $payment->created_at?->format('d M Y H:i') }}</td>
                                <td class="text-nowrap">
                                    @if ($payment->verified_at)
                                        {{ $payment->verified_at->format('d M Y H:i') }}
                                        @if ($payment->verifier)
                                            <div class="text-muted">oleh {{ $payment->verifier->name }}</div>
                                        @endif
                                    @else
                                        -
                                    @endif
                                </td>
                                <td style="max-width: 240px; white-space: pre-line;">{{ $payment->rejection_reason ?: '-' }}</td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('admin.payments.show', $payment) }}" class="btn btn-outline-primary btn-sm">
                                            Detail
                                        </a>
                                        @if ($payment->proof_path)
                                            <a href="{{ route('admin.payments.proof', $payment) }}" class="btn btn-outline-secondary btn-sm" title="Unduh bukti">
                                                <i class="bi bi-download"></i>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
