@extends('layouts.admin')

@section('title', 'Pembayaran #' . $payment->id . ' — ' . config('app.name'))
@section('page-title', 'Detail Pembayaran')

@section('content')
@php($order = $payment->order)
@php($snapshot = is_array($order?->package_snapshot) ? $order->package_snapshot : [])

<div class="mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <a href="{{ route('admin.payments.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Pembayaran
    </a>
    <div class="d-flex flex-wrap gap-2">
        @if ($order)
            <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-receipt me-1"></i> Detail Order
            </a>
        @endif
        @if ($order?->user)
            <a href="{{ route('admin.users.show', $order->user) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-person me-1"></i> Pelanggan
            </a>
        @endif
    </div>
</div>

@if ($payment->status === \App\Enums\PaymentStatus::Submitted)
    <div class="alert alert-warning small" role="alert">
        <i class="bi bi-hourglass-split me-1"></i>
        Pembayaran ini menunggu verifikasi. Periksa nominal dan bukti transfer sebelum menyetujui.
        Persetujuan akan menandai order lunas dan mengaktifkan subscription undangan.
    </div>
@endif

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card di-card h-100">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <div class="text-muted small">Payment #{{ $payment->id }}</div>
                        <h2 class="h5 font-serif fw-bold mb-0">{{ $order?->order_number ?? '-' }}</h2>
                    </div>
                    <x-status-badge :status="$payment->status" />
                </div>

                <div class="row g-3 small">
                    <div class="col-sm-6">
                        <div class="text-muted">Metode</div>
                        <div class="fw-semibold">
                            {{ $payment->payment_method === \App\Services\PaymentService::MANUAL_METHOD ? 'Transfer Manual' : $payment->payment_method }}
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted">Nominal</div>
                        <div class="fw-semibold">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted">Dikirim Customer</div>
                        <div>{{ $payment->created_at?->format('d M Y H:i') }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted">Status Order</div>
                        <div><x-status-badge :status="$order?->status ?? 'pending'" /></div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted">Waktu Bayar (paid_at)</div>
                        <div>{{ $payment->paid_at?->format('d M Y H:i') ?? '-' }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted">Diverifikasi</div>
                        <div>
                            {{ $payment->verified_at?->format('d M Y H:i') ?? '-' }}
                            @if ($payment->verifier)
                                <div class="text-muted">oleh {{ $payment->verifier->name }}</div>
                            @endif
                        </div>
                    </div>
                    @if ($payment->rejection_reason)
                        <div class="col-12">
                            <div class="text-muted">Alasan Penolakan</div>
                            <div class="text-danger" style="white-space: pre-line;">{{ $payment->rejection_reason }}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card di-card h-100">
            <div class="card-body p-4">
                <h3 class="h6 font-serif fw-bold mb-3">Informasi Order &amp; Bukti</h3>

                @if ($order)
                    <div class="row g-3 small mb-3">
                        <div class="col-sm-6">
                            <div class="text-muted">Pelanggan</div>
                            <div class="fw-semibold">{{ $order->user?->name ?? '-' }}</div>
                            <div class="text-muted">{{ $order->user?->email }}</div>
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
                        </div>
                        <div class="col-sm-6">
                            <div class="text-muted">Total Order</div>
                            <div class="fw-semibold">Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</div>
                        </div>
                    </div>

                    <div class="border-top pt-3">
                        <div class="text-muted small mb-2">Bukti Transfer (Private Storage)</div>
                        @if ($payment->proof_path)
                            <a href="{{ route('admin.payments.proof', $payment) }}" class="btn btn-outline-primary btn-sm">
                                <i class="bi bi-download me-1"></i> Unduh Bukti Pembayaran
                            </a>
                            <div class="form-text">
                                Bukti tidak dapat diakses lewat URL publik. Hanya admin dan pemilik order yang berwenang yang dapat mengunduh.
                            </div>
                        @else
                            <p class="small text-muted mb-0">Bukti pembayaran tidak tersedia.</p>
                        @endif
                    </div>
                @else
                    <p class="small text-muted mb-0">Data order tidak ditemukan.</p>
                @endif

                @if ($payment->status === \App\Enums\PaymentStatus::Submitted)
                    <hr>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <form method="POST" action="{{ route('admin.payments.approve', $payment) }}"
                              onsubmit="return confirm('Setujui pembayaran ini dan aktifkan subscription undangan?')">
                            @csrf
                            <button type="submit" class="btn btn-success btn-sm">
                                <i class="bi bi-check2-circle me-1"></i> Setujui Pembayaran
                            </button>
                        </form>
                    </div>

                    <form method="POST" action="{{ route('admin.payments.reject', $payment) }}">
                        @csrf
                        <label for="rejection_reason" class="form-label small fw-semibold">Alasan Penolakan</label>
                        <textarea name="rejection_reason" id="rejection_reason" rows="2" maxlength="1000"
                                  class="form-control form-control-sm mb-2 @error('rejection_reason') is-invalid @enderror"
                                  required>{{ old('rejection_reason') }}</textarea>
                        @error('rejection_reason')
                            <div class="invalid-feedback d-block mb-2">{{ $message }}</div>
                        @enderror
                        <button type="submit" class="btn btn-outline-danger btn-sm"
                                onclick="return confirm('Tolak pembayaran ini? Alasan penolakan akan ditampilkan kepada customer.')">
                            <i class="bi bi-x-circle me-1"></i> Tolak Pembayaran
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>

@if ($order)
    <div class="card di-card">
        <div class="card-body p-4">
            <h3 class="h6 font-serif fw-bold mb-3">
                <i class="bi bi-clock-history me-1"></i> Riwayat Tindakan Pembayaran Order Ini
            </h3>

            @if ($order->payments->isEmpty())
                <p class="small text-muted mb-0">Belum ada pembayaran.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 small">
                        <thead class="table-light text-muted">
                            <tr>
                                <th>Payment</th>
                                <th class="text-end">Nominal</th>
                                <th>Status</th>
                                <th>Dikirim</th>
                                <th>Diverifikasi</th>
                                <th>Catatan</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($order->payments as $historyPayment)
                                <tr class="{{ $historyPayment->id === $payment->id ? 'table-active' : '' }}">
                                    <td class="fw-semibold">#{{ $historyPayment->id }}</td>
                                    <td class="text-end">Rp {{ number_format((float) $historyPayment->amount, 0, ',', '.') }}</td>
                                    <td><x-status-badge :status="$historyPayment->status" /></td>
                                    <td class="text-nowrap">{{ $historyPayment->created_at?->format('d M Y H:i') }}</td>
                                    <td class="text-nowrap">
                                        @if ($historyPayment->verified_at)
                                            {{ $historyPayment->verified_at->format('d M Y H:i') }}
                                            @if ($historyPayment->verifier)
                                                <div class="text-muted">oleh {{ $historyPayment->verifier->name }}</div>
                                            @endif
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td style="max-width: 220px; white-space: pre-line;">{{ $historyPayment->rejection_reason ?: '-' }}</td>
                                    <td class="text-end">
                                        @if ($historyPayment->id !== $payment->id)
                                            <a href="{{ route('admin.payments.show', $historyPayment) }}" class="btn btn-outline-primary btn-sm">Detail</a>
                                        @else
                                            <span class="text-muted">Sedang dibuka</span>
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
@endif
@endsection
