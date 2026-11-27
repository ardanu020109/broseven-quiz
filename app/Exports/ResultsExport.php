<?php

namespace App\Exports;

use Carbon\CarbonImmutable;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Export hasil ujian satu paket soal. Semua sel disimpan sebagai teks
 * (nama yang diawali "=" tidak pernah dievaluasi sebagai rumus Excel).
 */
class ResultsExport extends StringValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithStyles
{
    private const REASONS = [
        'manual' => 'Dikumpulkan student',
        'timeout' => 'Waktu habis (otomatis)',
        'expired' => 'Dikumpulkan sistem',
    ];

    /** @param  array<int, array<string, mixed>>  $rows */
    public function __construct(private readonly array $rows)
    {
    }

    public function headings(): array
    {
        return [
            'Ranking', 'Nama', 'Username', 'Benar', 'Salah', 'Essay', 'Belum Dijawab',
            'Total Nilai', 'Nilai Maksimal', 'Persentase (%)', 'Kelulusan', 'Status',
            'Waktu Pengerjaan', 'Dikumpulkan (WITA)', 'Cara Pengumpulan',
        ];
    }

    public function array(): array
    {
        $timezone = config('broseven.display_timezone', 'Asia/Makassar');
        $result = [];

        foreach ($this->rows as $row) {
            $result[] = [
                $row['rank'] !== null ? (string) $row['rank'] : '-',
                (string) $row['name'],
                (string) $row['username'],
                $this->number($row['correct_count']),
                $this->number($row['wrong_count']),
                $this->number($row['essay_count']),
                $this->number($row['unanswered_count']),
                $this->number($row['total_score']),
                $this->number($row['max_score']),
                $this->number($row['percentage']),
                $row['passed'] === null ? '-' : ($row['passed'] ? 'Lulus' : 'Belum lulus'),
                (string) $row['status_label'],
                $row['duration_seconds'] !== null ? gmdate('H:i:s', $row['duration_seconds']) : '-',
                $row['submitted_at'] ? CarbonImmutable::parse($row['submitted_at'])->timezone($timezone)->format('d/m/Y H:i') : '-',
                self::REASONS[$row['submit_reason'] ?? ''] ?? '-',
            ];
        }

        return $result;
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }

    private function number(mixed $value): string
    {
        return $value === null ? '-' : (string) $value;
    }
}
