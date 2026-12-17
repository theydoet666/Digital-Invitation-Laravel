@php
    $hasVisitorData = array_sum($charts['views']) > 0 || array_sum($charts['unique_visitors']) > 0;
    $hasRsvpData = ($stats['rsvp_attending'] + $stats['rsvp_not_attending']) > 0;
@endphp

<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card di-card h-100">
            <div class="card-body p-4">
                <h2 class="h6 font-serif fw-bold mb-3">Tren Kunjungan Harian</h2>
                @if (! $hasVisitorData)
                    <x-empty-state
                        icon="bi-graph-up"
                        title="Belum ada kunjungan pada rentang ini"
                        message="Grafik akan tampil setelah undangan publik dibuka oleh pengunjung."
                    />
                @else
                    <div style="height: 270px;">
                        <canvas id="visitorTrendChart"></canvas>
                    </div>
                @endif
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card di-card h-100">
            <div class="card-body p-4">
                <h2 class="h6 font-serif fw-bold mb-3">Distribusi RSVP</h2>
                @if (! $hasRsvpData)
                    <x-empty-state
                        icon="bi-pie-chart"
                        title="Belum ada RSVP pada rentang ini"
                        message="Grafik akan tampil setelah tamu mengirim konfirmasi kehadiran."
                    />
                @else
                    <div style="height: 270px;">
                        <canvas id="rsvpChart"></canvas>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (!window.Chart) return;

    const visitorCanvas = document.getElementById('visitorTrendChart');
    if (visitorCanvas) {
        new window.Chart(visitorCanvas, {
            type: 'line',
            data: {
                labels: @json($charts['labels']),
                datasets: [
                    {
                        label: 'Page Views',
                        data: @json($charts['views']),
                        borderColor: '#243B35',
                        backgroundColor: 'rgba(36, 59, 53, 0.12)',
                        fill: true,
                        tension: 0.3
                    },
                    {
                        label: 'Unique Visitors',
                        data: @json($charts['unique_visitors']),
                        borderColor: '#D6B77A',
                        backgroundColor: 'rgba(214, 183, 122, 0.15)',
                        fill: false,
                        tension: 0.3
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false }
            }
        });
    }

    const rsvpCanvas = document.getElementById('rsvpChart');
    if (rsvpCanvas) {
        new window.Chart(rsvpCanvas, {
            type: 'doughnut',
            data: {
                labels: ['Hadir', 'Tidak Hadir'],
                datasets: [{
                    data: [@json($stats['rsvp_attending']), @json($stats['rsvp_not_attending'])],
                    backgroundColor: ['#243B35', '#D6B77A'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    }
});
</script>
@endpush
