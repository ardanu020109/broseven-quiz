<?php

namespace App\Exports;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Export daftar akun. StringValueBinder menyimpan semua sel sebagai teks,
 * sehingga isi yang diawali "=" tidak pernah dievaluasi sebagai rumus.
 * TIDAK memuat password.
 */
class AccountsExport extends StringValueBinder implements FromQuery, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithMapping, WithStyles
{
    public function __construct(
        private readonly Builder $query,
        private readonly UserRole $role,
    ) {
    }

    public function query(): Builder
    {
        return $this->query;
    }

    public function headings(): array
    {
        return $this->role === UserRole::Teacher
            ? ['Nama', 'Username', 'Email', 'Status', 'Jumlah Student', 'Terakhir Login', 'Dibuat']
            : ['Nama', 'Username', 'Email', 'Teacher', 'Status', 'Terakhir Login', 'Dibuat'];
    }

    /** @param  User  $user */
    public function map($user): array
    {
        $status = $user->is_active ? 'Aktif' : 'Nonaktif';

        if ($this->role === UserRole::Teacher) {
            return [
                $user->name,
                $user->username,
                $user->email ?? '',
                $status,
                (string) ($user->students_count ?? 0),
                $this->date($user->last_login_at),
                $this->date($user->created_at),
            ];
        }

        return [
            $user->name,
            $user->username,
            $user->email ?? '',
            $user->teacher?->name ?? 'Belum ditetapkan',
            $status,
            $this->date($user->last_login_at),
            $this->date($user->created_at),
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }

    private function date($value): string
    {
        return $value
            ? $value->copy()->setTimezone(config('broseven.display_timezone', 'Asia/Makassar'))->format('d/m/Y H:i')
            : '-';
    }
}
