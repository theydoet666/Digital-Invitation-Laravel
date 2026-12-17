@php
    $selectedStatus = $orderStatus ?? null;
@endphp

<div class="card di-card mb-4">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('admin.analytics.index') }}" class="row g-2 align-items-end">
            <div class="col-sm-6 col-md-3">
                <label for="start_date" class="form-label small mb-1">Tanggal Mulai</label>
                <input type="date" id="start_date" name="start_date" value="{{ $startDate }}" class="form-control form-control-sm">
            </div>
            <div class="col-sm-6 col-md-3">
                <label for="end_date" class="form-label small mb-1">Tanggal Akhir</label>
                <input type="date" id="end_date" name="end_date" value="{{ $endDate }}" class="form-control form-control-sm">
            </div>
            <div class="col-sm-6 col-md-3">
                <label for="order_status" class="form-label small mb-1">Status Order</label>
                <select name="order_status" id="order_status" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected($selectedStatus === $status->value)>
                            {{ ucfirst(str_replace('_', ' ', $status->value)) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-funnel me-1"></i> Terapkan
                </button>
                <a href="{{ route('admin.analytics.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
        <p class="text-muted small mb-0 mt-2">
            Rentang tanggal maksimal 366 hari. Pendapatan dihitung dari pembayaran berstatus lunas pada rentang tanggal.
        </p>
    </div>
</div>
