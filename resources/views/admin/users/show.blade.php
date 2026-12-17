@extends('layouts.admin')

@section('title', 'Detail Pengguna — ' . $user->name)
@section('page-title', 'Detail Pengguna')

@section('content')
<div class="mb-3 d-flex justify-content-between align-items-center">
    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar
    </a>
    <div class="d-flex gap-2">
        @can('update', $user)
            <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-primary btn-sm">
                <i class="bi bi-pencil me-1"></i> Edit Pengguna
            </a>
        @endcan
        @can('toggleStatus', $user)
            <form method="POST" action="{{ route('admin.users.toggle-status', $user) }}" onsubmit="return confirm('Ubah status aktif akun ini? Histori transaksi tetap dipertahankan.')">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-sm {{ $user->status->value === 'active' ? 'btn-outline-danger' : 'btn-outline-success' }}">
                    {{ $user->status->value === 'active' ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}
                </button>
            </form>
        @endcan
    </div>
</div>

<div class="card di-card mb-4">
    <div class="card-body p-4">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="text-muted small">Nama Lengkap</div>
                <div class="fw-semibold">{{ $user->name }}</div>
            </div>
            <div class="col-md-4">
                <div class="text-muted small">Email</div>
                <div class="fw-semibold">{{ $user->email }}</div>
            </div>
            <div class="col-md-4">
                <div class="text-muted small">Telepon</div>
                <div class="fw-semibold">{{ $user->phone ?? '-' }}</div>
            </div>
            <div class="col-md-4">
                <div class="text-muted small">Role</div>
                <x-status-badge :status="$user->role" />
            </div>
            <div class="col-md-4">
                <div class="text-muted small">Status</div>
                <x-status-badge :status="$user->status" />
            </div>
            <div class="col-md-4">
                <div class="text-muted small">Terdaftar Sejak</div>
                <div class="small">{{ $user->created_at?->format('d M Y H:i') }}</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card di-card h-100">
            <div class="card-body p-4">
                <h2 class="h6 font-serif fw-bold mb-3">Daftar Undangan</h2>
                @if ($invitations->isEmpty())
                    <x-empty-state icon="bi-envelope" title="Belum ada undangan" message="Pengguna ini belum membuat undangan." />
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 small">
                            <thead>
                                <tr class="text-muted">
                                    <th>Judul</th>
                                    <th>Template</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($invitations as $invitation)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold">{{ $invitation->title }}</div>
                                            <div class="text-muted">/{{ $invitation->slug }}</div>
                                        </td>
                                        <td>{{ $invitation->template?->name ?? '-' }}</td>
                                        <td><x-status-badge :status="$invitation->status" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">{{ $invitations->links() }}</div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card di-card h-100">
            <div class="card-body p-4">
                <h2 class="h6 font-serif fw-bold mb-3">Histori Order</h2>
                @if ($orders->isEmpty())
                    <x-empty-state icon="bi-receipt" title="Belum ada order" message="Pengguna ini belum memiliki transaksi order." />
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 small">
                            <thead>
                                <tr class="text-muted">
                                    <th>No. Order</th>
                                    <th>Paket</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($orders as $order)
                                    <tr>
                                        <td class="fw-semibold">
                                            <a href="{{ route('admin.orders.show', $order) }}" class="text-decoration-none">
                                                {{ $order->order_number }}
                                            </a>
                                        </td>
                                        <td>{{ $order->package?->name ?? '-' }}</td>
                                        <td>Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</td>
                                        <td><x-status-badge :status="$order->status" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">{{ $orders->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
