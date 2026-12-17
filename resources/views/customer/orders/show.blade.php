@extends('layouts.customer')

@section('title', 'Order ' . $order->order_number . ' — ' . config('app.name'))
@section('page-title', 'Detail Order')

@section('content')
@php($snapshot = is_array($order->package_snapshot) ? $order->package_snapshot : [])
@php($snapshotFeatures = is_array($snapshot['features'] ?? null) ? $snapshot['features'] : [])

<div class="mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <a href="{{ route('customer.orders.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Pesanan
    </a>
    <div class="d-flex flex-wrap gap-2">
        @if ($order->invitation)
            <a href="{{ route('customer.invitations.show', $order->invitation) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-envelope-heart me-1"></i> Lihat Undangan
            </a>
        @endif
        @if ($canCancel)
            <form method="POST" action="{{ route('customer.orders.cancel', $order) }}"
                  onsubmit="return confirm('Batalkan order ini?')">
                @csrf
                <button type="submit" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-x-circle me-1"></i> Batalkan Order
                </button>
            </form>
        @endif
    </div>
</div>

@if ($order->status === \App\Enums\OrderStatus::Paid)
    <div class="alert alert-success small" role="alert">
        <i class="bi bi-check-circle-fill me-1"></i>
        Pembayaran order ini sudah diverifikasi.
        @if ($activeSubscription)
            Subscription <strong>{{ $activeSubscription->package?->name ?? ($snapshot['name'] ?? 'Paket') }}</strong> aktif
            @if ($activeSubscription->end_at)
                sampai <strong>{{ $activeSubscription->end_at->format('d M Y H:i') }}</strong>.
            @else
                tanpa batas waktu.
            @endif
        @endif
    </div>
@elseif ($order->status === \App\Enums\OrderStatus::Expired)
    <div class="alert alert-warning small" role="alert">
        <i class="bi bi-clock-history me-1"></i>
        Order ini telah kedaluwarsa. Silakan buat order baru untuk melanjutkan pembayaran paket.
    </div>
@elseif ($order->status === \App\Enums\OrderStatus::Cancelled)
    <div class="alert alert-secondary small" role="alert">
        <i class="bi bi-x-circle me-1"></i> Order ini telah dibatalkan.
    </div>
@endif

@if ($latestRejectedPayment && $canSubmitPayment)
    <div class="alert alert-danger small" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-1"></i>
        Bukti pembayaran sebelumnya ditolak.
        @if ($latestRejectedPayment->rejection_reason)
            Alasan: <strong>{{ $latestRejectedPayment->rejection_reason }}</strong>.
        @endif
        Silakan unggah bukti pembayaran yang benar.
    </div>
@endif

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
                        <div class="text-muted">Dibuat</div>
                        <div>{{ $order->created_at?->format('d M Y H:i') }}</div>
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
                        <span>Total Bayar</span>
                        <span>Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card di-card h-100">
            <div class="card-body p-4">
                <h3 class="h6 font-serif fw-bold mb-3">Fitur Paket (Snapshot)</h3>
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

@if ($canSubmitPayment)
    <div class="card di-card mb-4">
        <div class="card-body p-4">
            <h3 class="h6 font-serif fw-bold mb-3">
                <i class="bi bi-bank me-1"></i> Instruksi Transfer Manual
            </h3>

            @if ($transferAccount)
                <div class="alert alert-light border small mb-3">
                    <div class="mb-1">
                        Transfer tepat sebesar
                        <strong>Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</strong>
                        ke rekening berikut:
                    </div>
                    <div class="fs-6">
                        <strong>{{ $transferAccount['bank_name'] }}</strong><br>
                        No. Rekening: <strong>{{ $transferAccount['account_number'] }}</strong><br>
                        Atas Nama: <strong>{{ $transferAccount['account_holder'] }}</strong>
                    </div>
                    @if ($transferAccount['notes'])
                        <div class="text-muted mt-2">{{ $transferAccount['notes'] }}</div>
                    @endif
                    <div class="text-muted mt-2">
                        Cantumkan nomor order <strong>{{ $order->order_number }}</strong> pada berita transfer bila memungkinkan.
                    </div>
                </div>

                <form method="POST" action="{{ route('customer.orders.payments.store', $order) }}" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label for="proof" class="form-label small fw-semibold">Unggah Bukti Pembayaran</label>
                        <input type="file" name="proof" id="proof" accept=".jpg,.jpeg,.png,.webp,.pdf"
                               class="form-control form-control-sm @error('proof') is-invalid @enderror" required>
                        <div class="form-text">
                            Format JPG, JPEG, PNG, WEBP, atau PDF. Maksimal 5 MB. Bukti disimpan secara privat.
                        </div>
                        @error('proof')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-upload me-1"></i> Kirim Bukti Pembayaran
                    </button>
                </form>
            @else
                <div class="alert alert-warning small mb-0">
                    <i class="bi bi-exclamation-triangle me-1"></i>
                    Rekening tujuan transfer belum dikonfigurasi. Hubungi admin untuk mendapatkan informasi rekening sebelum mengunggah bukti pembayaran.
                </div>
            @endif
        </div>
    </div>
@endif

<div class="card di-card">
    <div class="card-body p-4">
        <h3 class="h6 font-serif fw-bold mb-3">
            <i class="bi bi-clock-history me-1"></i> Riwayat Pembayaran
        </h3>

        @if ($order->payments->isEmpty())
            <p class="small text-muted mb-0">Belum ada bukti pembayaran yang diunggah.</p>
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
                            <th class="text-end">Bukti</th>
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
                                <td style="max-width: 240px; white-space: pre-line;">
                                    {{ $payment->rejection_reason ?: '-' }}
                                </td>
                                <td class="text-end">
                                    @if ($payment->proof_path)
                                        <a href="{{ route('customer.orders.payments.proof', [$order, $payment]) }}"
                                           class="btn btn-outline-secondary btn-sm" title="Unduh bukti pembayaran">
                                            <i class="bi bi-download"></i>
                                        </a>
                                    @else
                                        -
                                    @endif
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
