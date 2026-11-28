<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Assignment;
use App\Models\AssignmentStudent;
use App\Models\ExamAttempt;
use App\Models\Faq;
use App\Models\Question;
use App\Models\QuestionCategory;
use App\Models\QuestionOption;
use App\Models\QuestionPackage;
use App\Models\StudentAnswer;
use App\Models\User;
use App\Models\WebsiteSetting;
use App\Models\WorkProcedure;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;

class SecurityAudit extends Command
{
    protected $signature = 'security:audit {--production : Terapkan juga pemeriksaan konfigurasi produksi}';

    protected $description = 'Audit otorisasi route API, mass assignment, dan konfigurasi keamanan.';

    /** Route API yang memang publik. */
    private const PUBLIC_ROUTES = ['api/public/landing', 'api/auth/login'];

    /** Route yang cukup login (semua role). */
    private const SHARED_PREFIXES = ['api/auth/', 'api/notifications', 'api/account/'];

    /** Prefix route => middleware role yang wajib ada. */
    private const ROLE_PREFIXES = [
        'api/superadmin/' => 'role:superadmin',
        'api/teacher/' => 'role:teacher',
        'api/student/' => 'role:student',
    ];

    public function handle(): int
    {
        $issues = [];
        $count = 0;

        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();

            if (! str_starts_with($uri, 'api/')) {
                continue;
            }

            $count++;

            $label = implode('|', array_diff($route->methods(), ['HEAD'])).' /'.$uri;
            $middleware = array_values(array_filter($route->gatherMiddleware(), 'is_string'));
            $has = fn (string $name) => in_array($name, $middleware, true);
            $hasRole = (bool) array_filter($middleware, fn (string $m) => str_starts_with($m, 'role:'));

            if (str_contains($uri, 'ping')) {
                $issues[] = [$label, 'Endpoint uji (ping) masih aktif.'];
            }

            // CSRF dan session datang dari grup middleware "web".
            if (! $has('web')) {
                $issues[] = [$label, 'Tidak memakai grup middleware web (CSRF/session).'];
            }

            if (in_array($uri, self::PUBLIC_ROUTES, true)) {
                continue;
            }

            if (! $has('auth')) {
                $issues[] = [$label, 'Tanpa middleware auth.'];
            }

            if (! $has('active')) {
                $issues[] = [$label, 'Tanpa middleware active (akun nonaktif bisa lolos).'];
            }

            $roleRequired = null;

            foreach (self::ROLE_PREFIXES as $prefix => $required) {
                if (str_starts_with($uri, $prefix)) {
                    $roleRequired = $required;
                }
            }

            if ($roleRequired !== null) {
                if (! $has($roleRequired)) {
                    $issues[] = [$label, "Tanpa middleware {$roleRequired}."];
                }

                continue;
            }

            $shared = (bool) array_filter(self::SHARED_PREFIXES, fn (string $p) => str_starts_with($uri, $p));

            if (! $shared && ! $hasRole) {
                $issues[] = [$label, 'Route di luar prefix role tidak memiliki pembatasan role.'];
            }
        }

        $this->info("{$count} route API diperiksa.");

        foreach ($this->massAssignmentIssues() as $issue) {
            $issues[] = $issue;
        }

        if ($this->option('production') || app()->isProduction()) {
            foreach ($this->productionIssues() as $issue) {
                $issues[] = $issue;
            }
        } else {
            $this->line('Mode non-produksi: gunakan --production untuk memeriksa konfigurasi sebelum deployment.');
        }

        if ($issues === []) {
            $this->info('Tidak ada temuan.');

            return self::SUCCESS;
        }

        $this->table(['Lokasi', 'Temuan'], $issues);
        $this->error(count($issues).' temuan.');

        return self::FAILURE;
    }

    /** @return array<int, array{0: string, 1: string}> */
    private function massAssignmentIssues(): array
    {
        $issues = [];

        if (Model::isUnguarded()) {
            $issues[] = ['Eloquent', 'Model::unguard() aktif secara global.'];
        }

        $models = [
            User::class, ActivityLog::class, Assignment::class, AssignmentStudent::class, ExamAttempt::class,
            Faq::class, Question::class, QuestionCategory::class, QuestionOption::class, QuestionPackage::class,
            StudentAnswer::class, WebsiteSetting::class, WorkProcedure::class,
        ];

        foreach ($models as $class) {
            $model = new $class();

            if ($model->getGuarded() === []) {
                $issues[] = [class_basename($class), '$guarded kosong: semua atribut dapat di-mass-assign.'];
            }
        }

        $sensitive = array_intersect((new User())->getFillable(), ['role', 'teacher_id', 'is_active']);

        if ($sensitive !== []) {
            $issues[] = ['User', '$fillable memuat atribut sensitif: '.implode(', ', $sensitive).'.'];
        }

        return $issues;
    }

    /** @return array<int, array{0: string, 1: string}> */
    private function productionIssues(): array
    {
        $issues = [];

        $check = function (bool $ok, string $location, string $message) use (&$issues) {
            if (! $ok) {
                $issues[] = [$location, $message];
            }
        };

        $check(config('app.env') === 'production', 'APP_ENV', 'Harus "production".');
        $check(config('app.debug') === false, 'APP_DEBUG', 'Harus false (jika true, detail galat dan variabel .env bocor).');
        $check(filled(config('app.key')), 'APP_KEY', 'Belum diisi.');
        $check(str_starts_with((string) config('app.url'), 'https://'), 'APP_URL', 'Sebaiknya memakai https://.');
        $check(config('session.secure') === true, 'SESSION_SECURE_COOKIE', 'Harus true agar cookie sesi hanya lewat HTTPS.');
        $check(config('session.http_only') !== false, 'SESSION_HTTP_ONLY', 'Harus true.');
        $check(config('session.encrypt') === true, 'SESSION_ENCRYPT', 'Sebaiknya true.');
        $check(config('session.same_site') !== 'none', 'SESSION_SAME_SITE', 'Jangan "none"; gunakan "lax".');
        $check(config('database.connections.mysql.username') !== 'root', 'DB_USERNAME', 'Jangan memakai user root; buat user khusus aplikasi.');

        return $issues;
    }
}
