<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class SuperadminSeeder extends Seeder
{
    public function run(): void
    {
        $config = config('broseven.superadmin');

        if (blank($config['password'])) {
            throw new RuntimeException('SUPERADMIN_PASSWORD belum diatur di file .env.');
        }

        $exists = User::withTrashed()->where('username', $config['username'])->exists();

        if ($exists) {
            $this->command?->warn("Superadmin '{$config['username']}' sudah ada, dilewati.");

            return;
        }

        $user = new User([
            'name' => $config['name'],
            'username' => $config['username'],
            'email' => $config['email'] ?: null,
            'password' => $config['password'], // di-hash otomatis oleh cast 'hashed'
        ]);
        $user->role = UserRole::Superadmin;
        $user->is_active = true;
        $user->save();

        $this->command?->info("Superadmin '{$config['username']}' berhasil dibuat.");
    }
}
