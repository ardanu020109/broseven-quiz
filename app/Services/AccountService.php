<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\OptionalTable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AccountService
{
    private const PASSWORD_ALPHABET = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public function __construct(private readonly UsernameGenerator $usernames)
    {
    }

    public function defaultPassword(UserRole $role): string
    {
        return (string) config("broseven.default_passwords.{$role->value}");
    }

    /** Password acak tanpa karakter yang mudah tertukar (0/O, 1/l/I). */
    public function randomPassword(int $length = 10): string
    {
        $max = strlen(self::PASSWORD_ALPHABET) - 1;
        $password = '';

        for ($i = 0; $i < $length; $i++) {
            $password .= self::PASSWORD_ALPHABET[random_int(0, $max)];
        }

        return $password;
    }

    /**
     * Buat akun. Mengembalikan [User, password awal (plaintext, untuk ditampilkan SATU kali)].
     *
     * @return array{0: User, 1: string}
     */
    public function create(UserRole $role, array $data): array
    {
        $name = trim($data['name']);

        $username = filled($data['username'] ?? null)
            ? Str::lower(trim($data['username']))
            : $this->usernames->unique($this->usernames->base($name));

        $plain = filled($data['password'] ?? null)
            ? (string) $data['password']
            : $this->defaultPassword($role);

        $user = new User([
            'name' => $name,
            'username' => $username,
            'email' => filled($data['email'] ?? null) ? Str::lower(trim($data['email'])) : null,
            'password' => Hash::make($plain),
        ]);
        $user->role = $role;
        $user->teacher_id = $role === UserRole::Student ? ($data['teacher_id'] ?? null) : null;
        $user->is_active = true;
        $user->save();

        ActivityLogger::record(
            'account.created',
            "Membuat akun {$role->label()} {$user->name} (@{$user->username}).",
            $user
        );

        return [$user, $plain];
    }

    public function update(User $user, array $data): User
    {
        $user->name = trim($data['name']);
        $user->username = Str::lower(trim($data['username']));
        $user->email = filled($data['email'] ?? null) ? Str::lower(trim($data['email'])) : null;

        if ($user->role === UserRole::Student && array_key_exists('teacher_id', $data)) {
            $user->teacher_id = $data['teacher_id'];
        }

        $user->save();

        ActivityLogger::record(
            'account.updated',
            "Memperbarui akun {$user->role->label()} {$user->name} (@{$user->username}).",
            $user
        );

        return $user;
    }

    public function setActive(User $user, bool $active): User
    {
        $user->is_active = $active;
        $user->save();

        if (! $active) {
            $this->revokeSessions($user);
        }

        ActivityLogger::record(
            $active ? 'account.activated' : 'account.deactivated',
            ($active ? 'Mengaktifkan' : 'Menonaktifkan')." akun {$user->role->label()} {$user->name}.",
            $user
        );

        return $user;
    }

    /**
     * Reset password ke password acak baru. Mengembalikan password plaintext (tampilkan SATU kali).
     */
    public function resetPassword(User $user): string
    {
        $plain = $this->randomPassword();

        $user->password = Hash::make($plain);
        $user->setRememberToken(Str::random(60));
        $user->save();

        $this->revokeSessions($user);

        ActivityLogger::record(
            'account.password_reset',
            "Mereset password akun {$user->role->label()} {$user->name}.",
            $user
        );

        return $plain;
    }

    /**
     * Hapus akun (soft delete). Teacher yang masih punya student wajib menentukan nasib student-nya.
     *
     * @param  array{students_action?: ?string, transfer_to?: mixed}  $options
     */
    public function delete(User $user, array $options = []): void
    {
        DB::transaction(function () use ($user, $options) {
            if ($user->role === UserRole::Teacher) {
                $students = User::query()->students()->where('teacher_id', $user->id);

                if ((clone $students)->exists()) {
                    $action = $options['students_action'] ?? null;

                    if ($action === 'transfer' && filled($options['transfer_to'] ?? null)) {
                        $students->update(['teacher_id' => (int) $options['transfer_to']]);
                    } elseif ($action === 'unassign') {
                        $students->update(['teacher_id' => null]);
                    } else {
                        throw ValidationException::withMessages([
                            'students_action' => ['Teacher ini masih memiliki student. Pilih tindakan untuk student tersebut.'],
                        ]);
                    }
                }
            }

            $this->revokeSessions($user);
            $user->delete();
        });

        ActivityLogger::record(
            'account.deleted',
            "Menghapus akun {$user->role->label()} {$user->name} (@{$user->username}).",
            $user
        );
    }

    /**
     * Tetapkan (atau lepas) teacher untuk beberapa student sekaligus.
     *
     * @param  array<int, int>  $studentIds
     */
    public function assignTeacher(array $studentIds, ?int $teacherId): int
    {
        $affected = User::query()
            ->students()
            ->whereIn('id', $studentIds)
            ->update(['teacher_id' => $teacherId]);

        $teacher = $teacherId ? User::query()->find($teacherId) : null;

        ActivityLogger::record(
            'student.teacher_assigned',
            $teacher
                ? 'Menetapkan '.count($studentIds)." student ke teacher {$teacher->name}."
                : 'Melepas kepemilikan teacher dari '.count($studentIds).' student.',
            $teacher,
            ['count' => count($studentIds)]
        );

        return $affected;
    }

    /**
     * Statistik dan aktivitas terbaru untuk halaman detail.
     *
     * @return array{stats: array<string, int>, activities: \Illuminate\Support\Collection}
     */
    public function detail(User $user): array
    {
        if ($user->role === UserRole::Teacher) {
            $students = User::query()->students()->where('teacher_id', $user->id);

            $stats = [
                'students_total' => (clone $students)->count(),
                'students_active' => (clone $students)->where('is_active', true)->count(),
                'packages_total' => OptionalTable::count(
                    'question_packages',
                    fn ($q) => $q->where('teacher_id', $user->id)->whereNull('deleted_at')
                ),
                'assignments_total' => OptionalTable::count(
                    'assignments',
                    fn ($q) => $q->where('teacher_id', $user->id)
                ),
            ];
        } else {
            $stats = [
                'assignments_total' => OptionalTable::count(
                    'assignment_students',
                    fn ($q) => $q->where('student_id', $user->id)
                ),
            ];
        }

        $activities = ActivityLog::query()
            ->with('user:id,name')
            ->where('user_id', $user->id)
            ->latest('created_at')
            ->latest('id')
            ->limit(8)
            ->get();

        return ['stats' => $stats, 'activities' => $activities];
    }

    /** Cabut sesi login user (database session driver). */
    public function revokeSessions(User $user, ?string $exceptSessionId = null): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        DB::table(config('session.table', 'sessions'))
            ->where('user_id', $user->id)
            ->when($exceptSessionId, fn ($query) => $query->where('id', '!=', $exceptSessionId))
            ->delete();
    }
}
