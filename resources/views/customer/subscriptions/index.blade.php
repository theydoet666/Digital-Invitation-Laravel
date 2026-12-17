@extends('layouts.customer')

@section('title', 'Langganan & Riwayat - ' . config('app.name'))
@section('page-title', 'Langganan & Riwayat Paket')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <p class="text-muted small mb-0">Histori paket dan status masa aktif seluruh undangan Anda.</p>
    <a href="{{ route('customer.orders.create') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-bag-plus me-1"></i> Beli / Perpanjang Paket
    </a>
</div>

<div class="card di-card mb-4">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('customer.subscriptions.index') }}" class="row g-2 align-items-end">
            <div class="col-sm-6 col-md-4">
                <label for="status" class="form-label small mb-1">Filter Status</label>
                <select id="status" name="status" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected($statusFilter === $status->value)>
                            {{ ucfirst($status->value) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                <a href="{{ route('customer.subscriptions.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card di-card">
    <div class="card-body p-0">
        @if ($subscriptions->isEmpty())
            <x-empty-state
                icon="bi-card-checklist"
                title="Belum ada riwayat langganan"
                message="Paket berbayar yang sudah dibayar dan diverifikasi akan tercatat di sini."
            >
                <a href="{{ route('customer.orders.index') }}" class="btn btn-outline-primary btn-sm">Lihat Pesanan</a>
            </x-empty-state>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light text-muted">
                        <tr>
                            <th class="ps-4">Undangan</th>
                            <th>Paket</th>
                            <th>Periode</th>
                            <th>Harga Snapshot</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($subscriptions as $subscription)
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-semibold">{{ $subscription->invitation?->title ?? '-' }}</div>
                                    @if ($subscription->invitation)
                                        <div class="text-muted"><code>/{{ $subscription->invitation->slug }}</code></div>
                                    @endif
                                </td>
                                <td class="fw-semibold">{{ $subscription->displayPackageName() }}</td>
                                <td>
                                    <div>Mulai: {{ $subscription->start_at?->format('d M Y H:i') ?? '-' }}</div>
                                    <div class="text-muted">Berakhir: {{ $subscription->end_at?->format('d M Y H:i') ?? 'Tanpa batas' }}</div>
                                </td>
                                <td>Rp {{ number_format((float) $subscription->price_snapshot, 0, ',', '.') }}</td>
                                <td>
                                    <x-status-badge :status="$subscription->status" />
                                    @if ($subscription->latestLog)
                                        <div class="text-muted mt-1">
                                            {{ $subscription->latestLog->action }} &bull; {{ $subscription->latestLog->created_at?->format('d M Y H:i') }}
                                        </div>
                                    @endif
                                </td>
                                <td class="text-end pe-4">
                                    <a href="{{ route('customer.subscriptions.show', $subscription) }}" class="btn btn-outline-primary btn-sm" title="Detail & Riwayat">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($subscriptions->hasPages())
                <div class="p-3 border-top">{{ $subscriptions->links() }}</div>
            @endif
        @endif
    </div>
</div>
@endsection
