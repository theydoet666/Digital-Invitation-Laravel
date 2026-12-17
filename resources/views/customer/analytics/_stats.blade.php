<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-4">
        <x-stat-card
            label="Page Views"
            :value="number_format($stats['page_views'])"
            icon="bi-eye"
            hint="Total tampilan halaman undangan pada rentang tanggal"
        />
    </div>
    <div class="col-sm-6 col-xl-4">
        <x-stat-card
            label="Unique Visitors"
            :value="number_format($stats['unique_visitors'])"
            icon="bi-person-badge"
            hint="Pengunjung unik berdasarkan token anonim"
        />
    </div>
    <div class="col-sm-6 col-xl-4">
        <x-stat-card
            label="RSVP Hadir"
            :value="number_format($stats['rsvp_attending'])"
            icon="bi-calendar-check"
            :hint="'Estimasi tamu hadir: ' . number_format($stats['attending_guests']) . ' orang'"
        />
    </div>
    <div class="col-sm-6 col-xl-4">
        <x-stat-card
            label="RSVP Tidak Hadir"
            :value="number_format($stats['rsvp_not_attending'])"
            icon="bi-calendar-x"
            hint="Konfirmasi tidak hadir pada rentang tanggal"
        />
    </div>
    <div class="col-sm-6 col-xl-4">
        <x-stat-card
            label="Jumlah Tamu Diundang"
            :value="number_format($stats['total_guests'])"
            icon="bi-people"
            hint="Total tamu pada daftar undangan saat ini"
        />
    </div>
    <div class="col-sm-6 col-xl-4">
        <x-stat-card
            label="Total Ucapan"
            :value="number_format($stats['total_comments'])"
            icon="bi-chat-heart"
            :hint="'Pending: ' . number_format($stats['pending_comments']) . ' • Approved: ' . number_format($stats['approved_comments'])"
        />
    </div>
</div>
