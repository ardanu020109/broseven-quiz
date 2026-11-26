<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

/**
 * Penyimpanan SEMENTARA kredensial awal agar dapat diunduh sebagai Excel satu kali.
 *
 * - Terenkripsi (Crypt) dan hanya terbaca oleh user yang membuatnya.
 * - Kedaluwarsa otomatis, dan dihapus begitu diunduh/ditutup (sekali pakai).
 * - Password TIDAK pernah masuk database akun; hanya hash-nya yang disimpan.
 */
class CredentialStore
{
    /**
     * @param  array<int, array{name: string, username: string, password: string}>  $items
     */
    public function put(User $owner, array $items, string $role): string
    {
        $token = Str::random(40);

        Cache::put(
            $this->key($owner->id, $token),
            Crypt::encryptString(json_encode(['role' => $role, 'rows' => $items], JSON_UNESCAPED_UNICODE)),
            now()->addMinutes((int) config('broseven.credentials_ttl_minutes', 15))
        );

        return $token;
    }

    /**
     * Ambil sekaligus hapus (sekali pakai).
     *
     * @return array{role: string, rows: array<int, array<string, string>>}|null
     */
    public function pull(User $owner, string $token): ?array
    {
        $payload = Cache::pull($this->key($owner->id, $token));

        if (! is_string($payload)) {
            return null;
        }

        try {
            $data = json_decode(Crypt::decryptString($payload), true);
        } catch (DecryptException $e) {
            return null;
        }

        return is_array($data) ? $data : null;
    }

    public function forget(User $owner, string $token): void
    {
        Cache::forget($this->key($owner->id, $token));
    }

    private function key(int $ownerId, string $token): string
    {
        return "credentials:{$ownerId}:{$token}";
    }
}
