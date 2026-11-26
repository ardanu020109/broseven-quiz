<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Row;

/**
 * Membaca baris data (header: nama, username, password) sambil menyimpan nomor baris asli.
 * Tidak menyimpan apa pun ke database.
 */
class AccountsImport implements OnEachRow, WithHeadingRow
{
    /** @var array<int, array{row: int, nama: mixed, username: mixed, password: mixed}> */
    public array $rows = [];

    /** @var array<int, string> */
    public array $headings = [];

    public function onRow(Row $row): void
    {
        $data = $row->toArray();

        if ($this->headings === []) {
            $this->headings = array_map('strval', array_keys($data));
        }

        if ($row->isEmpty()) {
            return;
        }

        $this->rows[] = [
            'row' => $row->getIndex(),
            'nama' => $data['nama'] ?? null,
            'username' => $data['username'] ?? null,
            'password' => $data['password'] ?? null,
        ];
    }
}
