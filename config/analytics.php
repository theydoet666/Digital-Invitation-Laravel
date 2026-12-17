<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Identitas pengunjung anonim
    |--------------------------------------------------------------------------
    | Kunjungan undangan publik tidak menyimpan alamat IP mentah. Pengunjung
    | dikenali dari cookie berisi token acak anonim. Ganti nama cookie atau
    | masa hidupnya melalui environment bila diperlukan.
    */
    'cookie_name' => env('ANALYTICS_COOKIE_NAME', 'di_visitor'),

    'cookie_lifetime_minutes' => (int) env('ANALYTICS_COOKIE_LIFETIME_MINUTES', 525600),

    /*
    |--------------------------------------------------------------------------
    | Masa retensi data analytics
    |--------------------------------------------------------------------------
    | Event view dan data visitor yang lebih tua dari batas ini dihapus oleh
    | command analytics:prune yang dijadwalkan harian.
    */
    'retention_days' => (int) env('ANALYTICS_RETENTION_DAYS', 180),
];
