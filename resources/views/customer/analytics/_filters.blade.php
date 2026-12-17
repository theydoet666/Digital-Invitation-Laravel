<div class="card di-card mb-4">
    <div class="card-body p-3">
        <form method="GET" action="{{ $action }}" class="row g-2 align-items-end">
            <div class="col-sm-5 col-md-3">
                <label for="start_date" class="form-label small mb-1">Tanggal Mulai</label>
                <input type="date" id="start_date" name="start_date" value="{{ $startDate }}" class="form-control form-control-sm">
            </div>
            <div class="col-sm-5 col-md-3">
                <label for="end_date" class="form-label small mb-1">Tanggal Akhir</label>
                <input type="date" id="end_date" name="end_date" value="{{ $endDate }}" class="form-control form-control-sm">
            </div>
            <div class="col-sm-2 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-funnel me-1"></i> Terapkan
                </button>
                <a href="{{ $action }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
        <p class="text-muted small mb-0 mt-2">
            <i class="bi bi-shield-check me-1"></i>
            Kunjungan dicatat anonim tanpa alamat IP dan disimpan maksimal {{ config('analytics.retention_days', 180) }} hari.
            Rentang tanggal maksimal 366 hari.
        </p>
    </div>
</div>
