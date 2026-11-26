<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Berkas kredensial awal (nama, username, password awal).
 * Semua sel disimpan sebagai teks agar password tidak pernah dievaluasi sebagai rumus.
 */
class CredentialsExport extends StringValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithStyles
{
    /** @param  array<int, array{name: string, username: string, password: string}>  $rows */
    public function __construct(
        private readonly array $rows,
        private readonly string $role,
    ) {
    }

    public function headings(): array
    {
        return ['No', 'Nama', 'Username', 'Password Awal', 'Peran'];
    }

    public function array(): array
    {
        $result = [];

        foreach (array_values($this->rows) as $index => $row) {
            $result[] = [
                (string) ($index + 1),
                $row['name'],
                $row['username'],
                $row['password'],
                ucfirst($this->role),
            ];
        }

        return $result;
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
