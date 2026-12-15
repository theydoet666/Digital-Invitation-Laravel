@extends('layouts.admin')

@section('title', 'Manajemen Pengguna — ' . config('app.name'))
@section('page-title', 'Manajemen Pengguna')

@section('content')
<div class="card di-card mb-4">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('admin.users.index') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="q" class="form-label small mb-1">Cari Pengguna</label>
                <input type="text" id="q" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Nama, email, atau telepon">
            </div>
            <div class="col-sm-6 col-md-3">
                <label for="role" class="form-label small mb-1">Role</label>
                <select id="role" name="role" class="form-select form-select-sm">
                    <option value="">Semua Role</option>
                    @foreach ($roles as $r)
                        <option value="{{ $r->value }}" {{ $selectedRole === $r->value ? 'selected' : '' }}>
                            {{ str_replace('_', ' ', ucfirst($r->value)) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-md-3">
                <label for="status" class="form-label small mb-1">Status</label>
                <select id="status" name="status" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $s)
                        <option value="{{ $s->value }}" {{ $selectedStatus === $s->value ? 'selected' : '' }}>
                            {{ ucfirst($s->value) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card di-card">
    <div class="card-body p-0">
        @if ($users->isEmpty())
            <x-empty-state
                icon="bi-people"
                title="Pengguna tidak ditemukan"
                message="Tidak ada pengguna yang cocok dengan kriteria pencarian Anda."
            />
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-muted">
                        <tr>
                            <th class="ps-4">Nama &amp; Email</th>
                            <th>Telepon</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th class="text-center">Undangan</th>
                            <th class="text-center">Order</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        @foreach ($users as $item)
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-semibold">{{ $item->name }}</div>
                                    <div class="text-muted">{{ $item->email }}</div>
                                </td>
                                <td>{{ $item->phone ?? '-' }}</td>
                                <td><x-status-badge :status="$item->role" /></td>
                                <td><x-status-badge :status="$item->status" /></td>
                                <td class="text-center">{{ $item->invitations_count }}</td>
                                <td class="text-center">{{ $item->orders_count }}</td>
                                <td class="text-end pe-4">
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('admin.users.show', $item) }}" class="btn btn-outline-primary btn-sm" title="Detail">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        @can('update', $item)
                                            <a href="{{ route('admin.users.edit', $item) }}" class="btn btn-outline-secondary btn-sm" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                        @endcan
                                        @can('toggleStatus', $item)
                                            <form method="POST" action="{{ route('admin.users.toggle-status', $item) }}" onsubmit="return confirm('Ubah status aktif akun ini?')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm {{ $item->status->value === 'active' ? 'btn-outline-danger' : 'btn-outline-success' }}" title="Aktif/Nonaktifkan">
                                                    <i class="bi {{ $item->status->value === 'active' ? 'bi-person-slash' : 'bi-person-check' }}"></i>
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($users->hasPages())
                <div class="p-3 border-top">
                    {{ $users->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
