@extends('layouts.admin')

@section('title', 'Langganan - ' . config('app.name'))
@section('page-title', 'Manajemen Langganan')

@section('content')
<div class="card di-card mb-4">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('admin.subscriptions.index') }}" class="row g-2 align-items-end">
            <div class="col-md-6">
                <label for="q" class="form-label small mb-1">Cari Langganan</label>
                <input type="text" id="q" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Nama/email pelanggan, undangan, atau paket">
            </div>
            <div class="col-sm-6 col-md-3">
                <label for="status" class="form-label small mb-1">Status</label>
                <select id="status" name="status" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected($statusFilter === $status->value)>
                            {{ ucfirst($status->value) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
                <a href="{{ route('admin.subscriptions.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card di-card">
    <div class="card-body p-0">
        @if ($subscriptions->isEmpty())
            <x-empty-state
                icon="bi-card-checklist"
                title="Belum ada data langganan"
                message="Langganan akan muncul setelah pembayaran order disetujui."
            />
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light text-muted">
                        <tr>
                            <th class="ps-4">Pelanggan</th>
                            <th>Undangan</th>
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
                                    <div class="fw-semibold">{{ $subscription->user?->name ?? '-' }}</div>
                                    <div class="text-muted">{{ $subscription->user?->email }}</div>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $subscription->invitation?->title ?? '-' }}</div>
                                    @if ($subscription->invitation)
                                        <div class="text-muted"><code>/{{ $subscription->invitation->slug }}</code></div>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $subscription->displayPackageName() }}</div>
                                    <div class="text-muted">Paket #{{ $subscription->package_id }}</div>
                                </td>
                                <td>
                                    <div>Mulai: {{ $subscription->start_at?->format('d M Y H:i') ?? '-' }}</div>
                                    <div class="text-muted">Berakhir: {{ $subscription->end_at?->format('d M Y H:i') ?? 'Tanpa batas' }}</div>
                                </td>
                                <td class="fw-semibold">Rp {{ number_format((float) $subscription->price_snapshot, 0, ',', '.') }}</td>
                                <td>
                                    <x-status-badge :status="$subscription->status" />
                                    @if ($subscription->latestLog)
                                        <div class="text-muted mt-1">
                                            {{ $subscription->latestLog->action }} &bull; {{ $subscription->latestLog->created_at?->format('d M Y H:i') }}
                                        </div>
                                    @endif
                                </td>
                                <td class="text-end pe-4">
                                    <a href="{{ route('admin.subscriptions.show', $subscription) }}" class="btn btn-outline-primary btn-sm" title="Detail">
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
