<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Akun Superadmin awal
    |--------------------------------------------------------------------------
    | Dipakai oleh SuperadminSeeder. Password WAJIB diisi lewat .env dan
    | tidak boleh ditulis langsung di kode.
    */
    'superadmin' => [
        'name' => env('SUPERADMIN_NAME', 'Super Admin'),
        'username' => env('SUPERADMIN_USERNAME', 'superadmin'),
        'email' => env('SUPERADMIN_EMAIL'),
        'password' => env('SUPERADMIN_PASSWORD'),
    ],

    // Zona waktu untuk pengelompokan statistik harian (database tetap UTC).
    'display_timezone' => env('DISPLAY_TIMEZONE', 'Asia/Makassar'),

    // Batas jumlah baris data per import Excel.
    'import_max_rows' => 300,

    // Query yang lebih lambat dari ini (milidetik) dicatat sebagai "slow_query" di log. 0 = nonaktif.
    'slow_query_ms' => 500,

    // Lama kredensial awal dapat diunduh (menit).
    'credentials_ttl_minutes' => 15,

    // Password awal bila password tidak diisi (sesuai spesifikasi).
    'default_passwords' => [
        'teacher' => 'teacher12345',
        'student' => 'student12345',
    ],

];
