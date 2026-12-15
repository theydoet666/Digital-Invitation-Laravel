@extends('layouts.admin')

@section('title', 'Admin Dashboard — ' . config('app.name'))
@section('page-title', 'Admin Dashboard')

@section('content')
{{-- Filter Tanggal --}}
<div class="card di-card mb-4">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('admin.dashboard') }}" class="row g-2 align-items-end">
            <div class="col-sm-4 col-md-3">
                <label for="start_date" class="form-label small mb-1">Tanggal Mulai</label>
                <input type="date" id="start_date" name="start_date" value="{{ $startDate }}" class="form-control form-control-sm">
            </div>
            <div class="col-sm-4 col-md-3">
                <label for="end_date" class="form-label small mb-1">Tanggal Akhir</label>
                <input type="date" id="end_date" name="end_date" value="{{ $endDate }}" class="form-control form-control-sm">
            </div>
            <div class="col-sm-4 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-funnel me-1"></i> Terapkan
                </button>
                <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

{{-- KPI Cards --}}
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <x-stat-card label="Total Pengguna" :value="number_format($kpis['total_users'])" icon="bi-people" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card
            label="Total Undangan"
            :value="number_format($kpis['total_invitations'])"
            icon="bi-envelope-heart"
            :hint="'Draft: ' . $kpis['draft_invitations'] . ' • Published: ' . $kpis['published_invitations']"
        />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card
            label="Pendapatan Terverifikasi"
            :value="'Rp ' . number_format($kpis['verified_revenue'], 0, ',', '.')"
            icon="bi-cash-stack"
            :hint="'Total Order: ' . number_format($kpis['total_orders'])"
        />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card
            label="Pembayaran Pending"
            :value="number_format($kpis['pending_payments'])"
            icon="bi-hourglass-split"
            hint="Menunggu verifikasi admin"
        />
    </div>
</div>

{{-- Charts --}}
<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card di-card h-100">
            <div class="card-body p-4">
                <h2 class="h6 font-serif fw-bold mb-3">Pendapatan Bulanan (Terverifikasi)</h2>
                @if (collect($charts['revenue'])->sum() <= 0)
                    <x-empty-state
                        icon="bi-graph-up"
                        title="Belum ada pendapatan terverifikasi"
                        message="Grafik akan tampil setelah ada pembayaran yang disetujui pada rentang tanggal ini."
                    />
                @else
                    <div style="height: 260px;">
                        <canvas id="revenueChart"></canvas>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card di-card h-100">
            <div class="card-body p-4">
                <h2 class="h6 font-serif fw-bold mb-3">Pertumbuhan Pengguna &amp; Undangan</h2>
                @if (collect($charts['users'])->sum() <= 0 && collect($charts['invitations'])->sum() <= 0)
                    <x-empty-state
                        icon="bi-bar-chart-line"
                        title="Belum ada data pertumbuhan"
                        message="Grafik pertumbuhan akan tampil saat ada pengguna atau undangan baru."
                    />
                @else
                    <div style="height: 260px;">
                        <canvas id="growthChart"></canvas>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Pending Payments & Recent Activities --}}
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card di-card h-100">
            <div class="card-body p-4">
                <h2 class="h6 font-serif fw-bold mb-3">Pembayaran Menunggu Verifikasi</h2>
                @if ($pendingPayments->isEmpty())
                    <x-empty-state
                        icon="bi-check2-all"
                        title="Tidak ada pembayaran pending"
                        message="Semua pembayaran telah diproses."
                    />
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr class="text-muted small">
                                    <th>Order</th>
                                    <th>Pelanggan</th>
                                    <th>Nominal</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody class="small">
                                @foreach ($pendingPayments as $payment)
                                    <tr>
                                        <td class="fw-semibold">{{ $payment->order?->order_number ?? '-' }}</td>
                                        <td>{{ $payment->order?->user?->name ?? '-' }}</td>
                                        <td>Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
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

    <div class="col-lg-6">
        <div class="card di-card h-100">
            <div class="card-body p-4">
                <h2 class="h6 font-serif fw-bold mb-3">Aktivitas Terbaru</h2>
                @if ($recentActivities->isEmpty())
                    <x-empty-state
                        icon="bi-activity"
                        title="Belum ada aktivitas"
                        message="Aktivitas order dan pembuatan undangan akan muncul di sini."
                    />
                @else
                    <ul class="list-group list-group-flush small">
                        @foreach ($recentActivities as $activity)
                            <li class="list-group-item px-0 d-flex justify-content-between align-items-center gap-2">
                                <div>
                                    <span class="badge bg-light text-primary border me-1">{{ $activity['type'] }}</span>
                                    <span>{{ $activity['title'] }}</span>
                                </div>
                                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                    <x-status-badge :status="$activity['status']" />
                                    <span class="text-muted">{{ $activity['timestamp']?->diffForHumans() }}</span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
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
    const usersData = @json($charts['users']);
    const invitationsData = @json($charts['invitations']);

    const revenueCanvas = document.getElementById('revenueChart');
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

    const growthCanvas = document.getElementById('growthChart');
    if (growthCanvas) {
        new window.Chart(growthCanvas, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Pengguna Baru',
                        data: usersData,
                        backgroundColor: '#243B35'
                    },
                    {
                        label: 'Undangan Baru',
                        data: invitationsData,
                        backgroundColor: '#D6B77A'
                    }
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
