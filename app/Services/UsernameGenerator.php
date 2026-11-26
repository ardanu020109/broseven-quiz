<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Str;

class UsernameGenerator
{
    /** Format username yang diizinkan. */
    public const PATTERN = '/^[a-z0-9._-]{3,50}$/';

    /**
     * Dasar username dari nama: huruf kecil, tanpa aksen, kata dipisah titik.
     */
    public function base(string $name): string
    {
        $ascii = Str::lower(Str::ascii($name));
        $words = preg_split('/[^a-z0-9]+/', $ascii, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $base = trim(substr(implode('.', $words), 0, 40), '.');

        if ($base === '') {
            return 'user';
        }

        return strlen($base) < 3 ? str_pad($base, 3, '0') : $base;
    }

    /**
     * Pastikan username unik (termasuk akun yang sudah dihapus) dan tidak ada di $reserved.
     * Jika bentrok, tambahkan angka: budi, budi2, budi3, ...
     *
     * @param  array<int, string>  $reserved
     */
    public function unique(string $base, array $reserved = []): string
    {
        $existing = User::withTrashed()
            ->where('username', 'like', $base.'%')
            ->pluck('username')
            ->map(fn (string $username) => Str::lower($username))
            ->all();

        $taken = array_flip(array_merge($existing, array_map('strtolower', $reserved)));

        if (! isset($taken[$base])) {
            return $base;
        }

        $number = 2;

        while (isset($taken[$base.$number])) {
            $number++;
        }

        return $base.$number;
    }
}
