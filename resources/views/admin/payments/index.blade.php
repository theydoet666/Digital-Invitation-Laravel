@extends('layouts.admin')

@section('title', 'Pembayaran — ' . config('app.name'))
@section('page-title', 'Manajemen Pembayaran')

@section('content')
@if ($submittedCount > 0)
    <div class="alert alert-info small" role="alert">
        <i class="bi bi-info-circle-fill me-1"></i>
        Ada <strong>{{ $submittedCount }}</strong> pembayaran yang menunggu verifikasi.
        <a href="{{ route('admin.payments.index', ['status' => \App\Enums\PaymentStatus::Submitted->value]) }}" class="alert-link">
            Tampilkan yang menunggu verifikasi
        </a>
    </div>
@endif

<div class="card di-card mb-3">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('admin.payments.index') }}" class="row g-2 align-items-end">
            <div class="col-sm-6 col-md-4">
                <label for="q" class="form-label small mb-1">Cari Pembayaran</label>
                <input type="text" name="q" id="q" value="{{ $search }}" class="form-control form-control-sm"
                       placeholder="No. order, nama/email customer, judul undangan">
            </div>
            <div class="col-sm-4 col-md-3">
                <label for="status" class="form-label small mb-1">Status Pembayaran</label>
                <select name="status" id="status" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected($statusFilter === $status->value)>
                            {{ ucfirst($status->value) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-funnel me-1"></i> Terapkan
                </button>
                <a href="{{ route('admin.payments.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card di-card">
    <div class="card-body p-0">
        @if ($payments->isEmpty())
            <x-empty-state icon="bi-credit-card" title="Belum ada pembayaran" message="Pembayaran yang diunggah customer akan tampil di sini." />
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light text-muted">
                        <tr>
                            <th class="ps-4">Order</th>
                            <th>Pelanggan</th>
                            <th>Paket</th>
                            <th class="text-end">Nominal</th>
                            <th>Metode</th>
                            <th>Status</th>
                            <th>Dikirim</th>
                            <th>Diverifikasi</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($payments as $payment)
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-semibold">{{ $payment->order?->order_number ?? '-' }}</div>
                                    <div class="text-muted">Payment #{{ $payment->id }}</div>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $payment->order?->user?->name ?? '-' }}</div>
                                    <div class="text-muted">{{ $payment->order?->user?->email }}</div>
                                </td>
                                <td>
                                    {{ $payment->order?->package?->name ?? '-' }}
                                    @if ($payment->order?->invitation)
                                        <div class="text-muted">{{ $payment->order->invitation->title }}</div>
                                    @endif
                                </td>
                                <td class="text-end">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                                <td>{{ $payment->payment_method === \App\Services\PaymentService::MANUAL_METHOD ? 'Transfer Manual' : $payment->payment_method }}</td>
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
                                <td class="text-end pe-4">
                                    <a href="{{ route('admin.payments.show', $payment) }}" class="btn btn-outline-primary btn-sm">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($payments->hasPages())
                <div class="p-3 border-top">{{ $payments->links() }}</div>
            @endif
        @endif
    </div>
</div>
@endsection
