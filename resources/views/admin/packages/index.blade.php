@extends('layouts.admin')

@section('title', 'Paket Berlangganan — ' . config('app.name'))
@section('page-title', 'Paket Berlangganan')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="text-muted small mb-0">Kelola harga, durasi masa aktif, dan batas fitur setiap paket.</p>
    <a href="{{ route('admin.packages.create') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i> Tambah Paket
    </a>
</div>

<div class="card di-card">
    <div class="card-body p-0">
        @if ($packages->isEmpty())
            <x-empty-state icon="bi-box-seam" title="Belum ada paket" message="Tambahkan paket berlangganan pertama Anda." />
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light text-muted">
                        <tr>
                            <th class="ps-4">Nama Paket</th>
                            <th>Harga</th>
                            <th>Durasi</th>
                            <th>Ringkasan Limit</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($packages as $package)
                            @php $map = $package->features->pluck('feature_value', 'feature_key'); @endphp
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-semibold">{{ $package->name }}</div>
                                    <div class="text-muted"><code>{{ $package->slug }}</code></div>
                                </td>
                                <td class="fw-semibold">
                                    {{ (float) $package->price <= 0 ? 'Gratis' : 'Rp ' . number_format((float) $package->price, 0, ',', '.') }}
                                </td>
                                <td>{{ $package->duration_days ? $package->duration_days . ' hari' : 'Tanpa batas' }}</td>
                                <td class="text-muted">
                                    Undangan: {{ $map['max_invitations'] ?? '-' }} &bull;
                                    Tamu: {{ $map['max_guests'] ?? '-' }} &bull;
                                    Galeri: {{ $map['max_gallery'] ?? '-' }}
                                </td>
                                <td><x-status-badge :status="$package->status" /></td>
                                <td class="text-end pe-4">
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('admin.packages.edit', $package) }}" class="btn btn-outline-secondary btn-sm">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="POST" action="{{ route('admin.packages.destroy', $package) }}" onsubmit="return confirm('Hapus paket ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($packages->hasPages())
                <div class="p-3 border-top">{{ $packages->links() }}</div>
            @endif
        @endif
    </div>
</div>
@endsection
