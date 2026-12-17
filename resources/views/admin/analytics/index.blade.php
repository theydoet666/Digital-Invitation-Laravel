@extends('layouts.admin')

@section('title', 'Laporan & Analytics - ' . config('app.name'))
@section('page-title', 'Laporan & Analytics')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="h5 font-serif fw-bold mb-1">Laporan Platform</h2>
        <p class="text-muted small mb-0">Ringkasan pengguna, undangan, order, pendapatan, dan pembayaran pending dalam satu halaman.</p>
    </div>
    <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-speedometer2 me-1"></i> Dashboard Ringkas
    </a>
</div>

@include('admin.analytics._filters')

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-4">
        <x-stat-card
            label="Total Pengguna"
            :value="number_format($kpis['total_users'])"
            icon="bi-people"
            :hint="'Pengguna baru dalam rentang: ' . number_format($kpis['new_users'])"
        />
    </div>
    <div class="col-sm-6 col-xl-4">
        <x-stat-card
            label="Total Undangan"
            :value="number_format($kpis['total_invitations'])"
            icon="bi-envelope-heart"
            :hint="'Baru: ' . number_format($kpis['new_invitations']) . ' • Draft: ' . number_format($kpis['draft_invitations']) . ' • Published: ' . number_format($kpis['published_invitations'])"
        />
    </div>
    <div class="col-sm-6 col-xl-4">
        <x-stat-card
            label="Order (Rentang)"
            :value="number_format($kpis['orders_total'])"
            icon="bi-receipt"
            :hint="'Nilai order: Rp ' . number_format($kpis['orders_total_amount'], 0, ',', '.') . ($orderStatus ? ' • Filter status aktif' : '')"
        />
    </div>
    <div class="col-sm-6 col-xl-6">
        <x-stat-card
            label="Pendapatan Terverifikasi"
            :value="'Rp ' . number_format($kpis['verified_revenue'], 0, ',', '.')"
            icon="bi-cash-stack"
            hint="Pembayaran lunas pada rentang tanggal"
        />
    </div>
    <div class="col-sm-6 col-xl-6">
        <x-stat-card
            label="Pembayaran Pending"
            :value="number_format($kpis['pending_payments_count'])"
            icon="bi-hourglass-split"
            :hint="'Total nominal: Rp ' . number_format($kpis['pending_payments_amount'], 0, ',', '.') . ' • Menunggu verifikasi'"
        />
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card di-card h-100">
            <div class="card-body p-4">
                <h2 class="h6 font-serif fw-bold mb-3">Tren Pendapatan Bulanan</h2>
                @if (collect($charts['revenue'])->sum() <= 0)
                    <x-empty-state
                        icon="bi-graph-up"
                        title="Belum ada pendapatan terverifikasi"
                        message="Grafik akan tampil setelah ada pembayaran lunas pada rentang tanggal ini."
                    />
                @else
                    <div style="height: 270px;">
                        <canvas id="revenueAnalyticsChart"></canvas>
                    </div>
                @endif
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card di-card h-100">
            <div class="card-body p-4">
                <h2 class="h6 font-serif fw-bold mb-3">Tren Order, Pengguna &amp; Undangan</h2>
                @if (collect($charts['orders'])->sum() <= 0 && collect($charts['users'])->sum() <= 0 && collect($charts['invitations'])->sum() <= 0)
                    <x-empty-state
                        icon="bi-bar-chart-line"
                        title="Belum ada aktivitas pada rentang ini"
                        message="Grafik akan tampil saat ada order, pengguna, atau undangan baru."
                    />
                @else
                    <div style="height: 270px;">
                        <canvas id="activityAnalyticsChart"></canvas>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card di-card h-100">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 font-serif fw-bold mb-0">Pembayaran Menunggu Verifikasi</h2>
                    <a href="{{ route('admin.payments.index') }}" class="small text-decoration-none">Lihat Semua</a>
                </div>
                @if ($pendingPayments->isEmpty())
                    <x-empty-state
                        icon="bi-check2-all"
                        title="Tidak ada pembayaran pending"
                        message="Semua pembayaran telah diproses."
                    />
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 small">
                            <thead class="table-light text-muted">
                                <tr>
                                    <th>Order</th>
                                    <th>Pelanggan</th>
                                    <th class="text-end">Nominal</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($pendingPayments as $payment)
                                    <tr>
                                        <td>
                                            @if ($payment->order)
                                                <a href="{{ route('admin.orders.show', $payment->order) }}" class="fw-semibold text-decoration-none">
                                                    {{ $payment->order->order_number }}
                                                </a>
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td>{{ $payment->order?->user?->name ?? '-' }}</td>
                                        <td class="text-end">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                                        <td><x-status-badge :status="$payment->status" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card di-card h-100">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h2 class="h6 font-serif fw-bold mb-0">Laporan Order</h2>
                    <span class="text-muted small">Total {{ number_format($orders->total()) }} order</span>
                </div>

                @if ($orders->isEmpty())
                    <x-empty-state
                        icon="bi-receipt"
                        title="Belum ada order"
                        message="Tidak ada order yang sesuai dengan filter tanggal dan status."
                    />
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead class="table-light text-muted">
                                <tr>
                                    <th>No. Order</th>
                                    <th>Pelanggan</th>
                                    <th>Paket</th>
                                    <th class="text-end">Total</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($orders as $order)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold">{{ $order->order_number }}</div>
                                            <div class="text-muted">{{ $order->created_at?->format('d M Y H:i') }}</div>
                                        </td>
                                        <td>{{ $order->user?->name ?? '-' }}</td>
                                        <td>{{ $order->package?->name ?? '-' }}</td>
                                        <td class="text-end">Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</td>
                                        <td><x-status-badge :status="$order->status" /></td>
                                        <td class="text-end">
                                            <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-outline-primary btn-sm">Detail</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($orders->hasPages())
                        <div class="border-top pt-3 mt-2">{{ $orders->links() }}</div>
                    @endif
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (!window.Chart) return;

    const labels = @json($charts['labels']);
    const revenueData = @json($charts['revenue']);
    const ordersData = @json($charts['orders']);
    const usersData = @json($charts['users']);
    const invitationsData = @json($charts['invitations']);

    const revenueCanvas = document.getElementById('revenueAnalyticsChart');
    if (revenueCanvas) {
        new window.Chart(revenueCanvas, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Pendapatan (Rp)',
                    data: revenueData,
                    borderColor: '#243B35',
                    backgroundColor: 'rgba(214, 183, 122, 0.25)',
                    fill: true,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
    }

    const activityCanvas = document.getElementById('activityAnalyticsChart');
    if (activityCanvas) {
        new window.Chart(activityCanvas, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    { label: 'Order', data: ordersData, backgroundColor: '#D6B77A' },
                    { label: 'Pengguna Baru', data: usersData, backgroundColor: '#243B35' },
                    { label: 'Undangan Baru', data: invitationsData, backgroundColor: '#6c757d' }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
    }
});
</script>
@endpush
