<?php

return [

    /*
    |--------------------------------------------------------------------
    | Direktori cadangan terjadwal
    |--------------------------------------------------------------------
    | Lokasi berkas ZIP hasil command arsip:cadangkan (baik manual maupun
    | terjadwal). Dipakai juga daftar "Cadangan Tersimpan" di halaman
    | /backup. Simpan di luar document root agar tak dapat diakses anonim.
    */
    'path' => env('BACKUP_PATH', storage_path('backups')),

    /*
    |--------------------------------------------------------------------
    | Retensi cadangan
    |--------------------------------------------------------------------
    | Jumlah file cadangan terbaru yang dipertahankan; file yang lebih
    | lama dihapus otomatis setiap kali cadangan baru dibuat.
    | Ubah lewat variable BACKUP_RETENTION_COUNT di .env bila perlu.
    */
    'retention_count' => (int) env('BACKUP_RETENTION_COUNT', 8),
];
