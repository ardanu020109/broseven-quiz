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

];
