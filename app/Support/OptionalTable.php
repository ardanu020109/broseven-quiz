<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OptionalTable
{
    /**
     * Hitung baris pada tabel yang mungkin belum dibuat (fase mendatang).
     * Mengembalikan 0 jika tabel belum ada.
     */
    public static function count(string $table, ?Closure $constraint = null): int
    {
        if (! Schema::hasTable($table)) {
            return 0;
        }

        $query = DB::table($table);

        if ($constraint) {
            $constraint($query);
        }

        return (int) $query->count();
    }
}
