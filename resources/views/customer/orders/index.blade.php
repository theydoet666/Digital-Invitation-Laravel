@extends('layouts.customer')

@section('title', 'Pesanan & Pembayaran — ' . config('app.name'))
@section('page-title', 'Pesanan & Pembayaran')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <p class="text-muted small mb-0">Riwayat order paket dan status pembayaran manual Anda.</p>
    <a href="{{ route('customer.orders.create') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i> Buat Order Baru
    </a>
</div>

<div class="card di-card mb-3">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('customer.orders.index') }}" class="row g-2 align-items-end">
            <div class="col-sm-6 col-md-4">
                <label for="status" class="form-label small mb-1">Filter Status Order</label>
                <select name="status" id="status" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected($statusFilter === $status->value)>
                            {{ ucfirst(str_replace('_', ' ', $status->value)) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-funnel me-1"></i> Terapkan
                </button>
                <a href="{{ route('customer.orders.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card di-card">
    <div class="card-body p-0">
        @if ($orders->isEmpty())
            <x-empty-state
                icon="bi-receipt"
                title="Belum ada order"
                message="Buat order untuk mengaktifkan paket berbayar pada undangan Anda."
            >
                <a href="{{ route('customer.orders.create') }}" class="btn btn-primary btn-sm">Buat Order</a>
            </x-empty-state>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light text-muted">
                        <tr>
                            <th class="ps-4">No. Order</th>
                            <th>Undangan</th>
                            <th>Paket</th>
                            <th class="text-end">Total</th>
                            <th>Status Order</th>
                            <th>Pembayaran Terakhir</th>
                            <th>Batas Bayar</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            @php($latestPayment = $order->payments->first())
                            @php($snapshot = is_array($order->package_snapshot) ? $order->package_snapshot : [])
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-semibold">{{ $order->order_number }}</div>
                                    <div class="text-muted">{{ $order->created_at?->format('d M Y H:i') }}</div>
                                </td>
                                <td>
                                    <div>{{ $order->invitation?->title ?? '-' }}</div>
                                    @if ($order->invitation)
                                        <div class="text-muted"><code>/{{ $order->invitation->slug }}</code></div>
                                    @endif
                                </td>
                                <td>{{ $snapshot['name'] ?? $order->package?->name ?? '-' }}</td>
                                <td class="text-end">Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</td>
                                <td><x-status-badge :status="$order->status" /></td>
                                <td>
                                    @if ($latestPayment)
                                        <x-status-badge :status="$latestPayment->status" />
                                    @else
                                        <span class="text-muted">Belum ada bukti</span>
                                    @endif
                                </td>
                                <td class="text-nowrap">{{ $order->expires_at?->format('d M Y H:i') ?? '-' }}</td>
                                <td class="text-end pe-4">
                                    <a href="{{ route('customer.orders.show', $order) }}" class="btn btn-outline-primary btn-sm">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($orders->hasPages())
                <div class="p-3 border-top">{{ $orders->links() }}</div>
            @endif
        @endif
    </div>
</div>
@endsection
