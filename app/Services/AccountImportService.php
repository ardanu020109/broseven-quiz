<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Imports\AccountsImport;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class AccountImportService
{
    public function __construct(
        private readonly UsernameGenerator $usernames,
        private readonly AccountService $accounts,
    ) {
    }

    /**
     * Preview: baca dan validasi file TANPA menyimpan apa pun.
     */
    public function preview(UploadedFile $file, UserRole $role): array
    {
        $rows = $this->analyze($file, $role);

        return [
            'rows' => array_map(fn (array $row) => [
                'row' => $row['row'],
                'name' => $row['name'],
                'username' => $row['username'],
                'username_generated' => $row['username_generated'],
                'password_source' => $row['password_source'],
                'valid' => $row['errors'] === [],
                'errors' => $row['errors'],
            ], $rows),
            'summary' => $this->summary($rows),
        ];
    }

    /**
     * Import: validasi ulang file, lalu simpan seluruh baris valid dalam SATU transaksi.
     *
     * @return array{credentials: array<int, array<string, string>>, failed: array<int, array<string, mixed>>, summary: array<string, int>}
     */
    public function import(UploadedFile $file, UserRole $role, ?int $teacherId): array
    {
        set_time_limit(180);

        $rows = $this->analyze($file, $role);

        $valid = array_values(array_filter($rows, fn (array $row) => $row['errors'] === []));
        $failed = array_values(array_filter($rows, fn (array $row) => $row['errors'] !== []));

        if ($valid === []) {
            throw ValidationException::withMessages([
                'file' => ['Tidak ada baris yang valid untuk diimport. Perbaiki file Anda lalu coba lagi.'],
            ]);
        }

        $now = now();
        $defaultHashes = [];
        $records = [];
        $credentials = [];

        foreach ($valid as $row) {
            $plain = $row['password'];

            // Password default di-hash sekali lalu dipakai ulang (bcrypt lambat).
            // Password custom selalu di-hash sendiri-sendiri.
            $hash = $row['password_source'] === 'default'
                ? ($defaultHashes[$plain] ??= Hash::make($plain))
                : Hash::make($plain);

            $records[] = [
                'name' => $row['name'],
                'username' => $row['username'],
                'email' => null,
                'password' => $hash,
                'role' => $role->value,
                'teacher_id' => $role === UserRole::Student ? $teacherId : null,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $credentials[] = [
                'name' => $row['name'],
                'username' => $row['username'],
                'password' => $plain,
            ];
        }

        try {
            DB::transaction(function () use ($records) {
                foreach (array_chunk($records, 100) as $chunk) {
                    User::query()->insert($chunk);
                }
            });
        } catch (UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages([
                'file' => ['Terjadi bentrok username saat menyimpan data. Silakan coba import ulang.'],
            ]);
        }

        $summary = [
            'total' => count($rows),
            'success' => count($valid),
            'failed' => count($failed),
        ];

        ActivityLogger::record(
            'account.imported',
            "Import {$summary['success']} akun {$role->label()} dari Excel ({$summary['failed']} baris gagal).",
            null,
            $summary
        );

        return [
            'credentials' => $credentials,
            'failed' => array_map(fn (array $row) => [
                'row' => $row['row'],
                'name' => $row['name'],
                'username' => $row['username'],
                'errors' => $row['errors'],
            ], $failed),
            'summary' => $summary,
        ];
    }

    /**
     * Baca file lalu validasi setiap baris. Menghasilkan baris internal (berisi password plaintext).
     *
     * @return array<int, array<string, mixed>>
     */
    private function analyze(UploadedFile $file, UserRole $role): array
    {
        $import = new AccountsImport();

        try {
            Excel::import($import, $file);
        } catch (Throwable $e) {
            report($e);

            throw ValidationException::withMessages([
                'file' => ['Berkas tidak dapat dibaca. Pastikan formatnya benar dan tidak rusak.'],
            ]);
        }

        if ($import->rows === []) {
            throw ValidationException::withMessages([
                'file' => ['File tidak berisi data. Isi data mulai dari baris ke-2 (baris 1 adalah header).'],
            ]);
        }

        if (! in_array('nama', $import->headings, true)) {
            throw ValidationException::withMessages([
                'file' => ['Kolom "nama" tidak ditemukan. Gunakan header: nama, username, password.'],
            ]);
        }

        $max = (int) config('broseven.import_max_rows', 300);

        if (count($import->rows) > $max) {
            throw ValidationException::withMessages([
                'file' => ["Maksimal {$max} baris data per import. File Anda berisi ".count($import->rows).' baris.'],
            ]);
        }

        $defaultPassword = $this->accounts->defaultPassword($role);
        $rows = [];

        // ---- Tahap 1: ambil nilai dan validasi format ----
        foreach ($import->rows as $raw) {
            $name = trim((string) ($raw['nama'] ?? ''));
            $username = Str::lower(trim((string) ($raw['username'] ?? '')));
            $password = (string) ($raw['password'] ?? '');

            $validator = Validator::make(
                ['name' => $name, 'username' => $username, 'password' => $password],
                [
                    'name' => ['required', 'string', 'min:2', 'max:100'],
                    'username' => ['nullable', 'string', 'regex:'.UsernameGenerator::PATTERN],
                    'password' => ['nullable', 'string', 'max:100', Password::defaults()],
                ],
                [
                    'username.regex' => 'Username hanya boleh huruf kecil, angka, titik, garis bawah, dan strip (3-50 karakter).',
                ],
                ['name' => 'nama']
            );

            $rows[] = [
                'row' => $raw['row'],
                'name' => $name,
                'username' => $username,
                'username_generated' => false,
                'password' => $password !== '' ? $password : $defaultPassword,
                'password_source' => $password !== '' ? 'custom' : 'default',
                'errors' => $validator->errors()->all(),
            ];
        }

        // ---- Tahap 2: username yang diisi eksplisit (duplikat di file dan di database) ----
        $candidates = [];

        foreach ($rows as $row) {
            if ($row['errors'] === [] && $row['username'] !== '') {
                $candidates[] = $row['username'];
            }
        }

        $existing = $candidates === []
            ? []
            : array_flip(
                User::withTrashed()
                    ->whereIn('username', array_unique($candidates))
                    ->pluck('username')
                    ->map(fn (string $username) => Str::lower($username))
                    ->all()
            );

        $seen = [];

        foreach ($rows as $index => $row) {
            if ($row['errors'] !== [] || $row['username'] === '') {
                continue;
            }

            if (isset($existing[$row['username']])) {
                $rows[$index]['errors'][] = 'Username sudah digunakan oleh akun lain.';
            } elseif (isset($seen[$row['username']])) {
                $rows[$index]['errors'][] = "Username duplikat dengan baris {$seen[$row['username']]}.";
            } else {
                $seen[$row['username']] = $row['row'];
            }
        }

        // ---- Tahap 3: buat username otomatis untuk baris yang kosong ----
        $reserved = array_keys($seen);

        foreach ($rows as $index => $row) {
            if ($row['errors'] !== [] || $row['username'] !== '') {
                continue;
            }

            $generated = $this->usernames->unique($this->usernames->base($row['name']), $reserved);
            $reserved[] = $generated;

            $rows[$index]['username'] = $generated;
            $rows[$index]['username_generated'] = true;
        }

        return $rows;
    }

    private function summary(array $rows): array
    {
        $valid = count(array_filter($rows, fn (array $row) => $row['errors'] === []));

        return [
            'total' => count($rows),
            'valid' => $valid,
            'invalid' => count($rows) - $valid,
            'generated_usernames' => count(array_filter(
                $rows,
                fn (array $row) => $row['errors'] === [] && $row['username_generated']
            )),
        ];
    }
}
