<?php

namespace App\Services;

use App\Models\Faq;
use App\Models\WebsiteSetting;
use App\Models\WorkProcedure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class WebsiteSettingService
{
    public const CACHE_KEY = 'website_settings.all';

    /** Key yang nilainya berupa array (disimpan sebagai JSON di database). */
    public const JSON_KEYS = ['mission', 'features'];

    public const SOCIAL_NETWORKS = [
        'instagram' => ['label' => 'Instagram', 'icon' => 'instagram'],
        'facebook' => ['label' => 'Facebook', 'icon' => 'facebook'],
        'youtube' => ['label' => 'YouTube', 'icon' => 'youtube'],
        'tiktok' => ['label' => 'TikTok', 'icon' => 'tiktok'],
        'x' => ['label' => 'X', 'icon' => 'twitter-x'],
    ];

    /**
     * Nilai default (bentuk PHP asli: array tetap array).
     */
    public static function defaults(): array
    {
        return [
            'site_name' => 'BroSeven! Quiz',
            'site_tagline' => 'Platform Ujian Online',
            'site_description' => 'Platform pembelajaran dan ujian online untuk teacher dan student dengan penilaian otomatis, ranking, dan laporan hasil yang jelas.',
            'logo' => null,
            'favicon' => null,

            'hero_title' => 'Ujian Online Lebih Mudah, Cepat, dan Terukur',
            'hero_subtitle' => 'BroSeven! Quiz membantu teacher membuat paket soal, memberikan ujian kepada student, lalu melihat hasilnya secara otomatis lengkap dengan ranking dan statistik nilai.',
            'hero_image' => null,

            'about_title' => 'Tentang BroSeven! Quiz',
            'about_text' => "BroSeven! Quiz adalah platform pembelajaran dan ujian online yang dirancang agar proses evaluasi belajar menjadi sederhana, adil, dan transparan.\n\nTeacher dapat menyusun paket soal pilihan ganda maupun essay, memberikannya kepada student, dan memantau hasilnya kapan saja. Student dapat mengerjakan ujian dari perangkat apa pun dan langsung melihat hasilnya.",

            'vision' => 'Menjadi platform ujian online yang membuat evaluasi belajar lebih mudah, adil, dan bermakna bagi setiap guru dan siswa di Indonesia.',
            'mission' => [
                'Menyediakan alat pembuatan soal dan ujian yang mudah dipakai oleh teacher.',
                'Menghadirkan pengalaman mengerjakan ujian yang nyaman, aman, dan adil bagi student.',
                'Memberikan penilaian otomatis yang cepat serta laporan hasil yang jelas.',
                'Menjaga keamanan data dan privasi seluruh pengguna.',
            ],

            'features' => [
                ['icon' => 'ui-checks', 'title' => 'Pilihan Ganda & Essay', 'description' => 'Buat soal pilihan ganda maupun essay lengkap dengan gambar, bobot nilai, dan pembahasan.'],
                ['icon' => 'stopwatch', 'title' => 'Timer Divalidasi Server', 'description' => 'Waktu ujian dihitung dan divalidasi di server sehingga adil dan tidak bisa dimanipulasi.'],
                ['icon' => 'magic', 'title' => 'Penilaian Essay Otomatis', 'description' => 'Jawaban essay diperiksa dengan perhitungan kemiripan teks, dan teacher tetap dapat memeriksa manual.'],
                ['icon' => 'trophy', 'title' => 'Ranking & Statistik', 'description' => 'Pantau nilai, peringkat, dan perkembangan student lewat dashboard yang informatif.'],
                ['icon' => 'people', 'title' => 'Ruang Kerja Terpisah', 'description' => 'Setiap teacher memiliki ruang kerja sendiri untuk student, paket soal, dan hasil ujian.'],
                ['icon' => 'shield-lock', 'title' => 'Aman & Terpercaya', 'description' => 'Hak akses berbasis peran, password terenkripsi, dan jawaban tersimpan otomatis selama ujian.'],
            ],

            'cta_title' => 'Siap Memulai Ujian Online Anda?',
            'cta_text' => 'Masuk dengan akun yang diberikan administrator atau teacher Anda dan mulai kelola ujian dengan lebih mudah.',

            'contact_email' => 'halo@broseven.test',
            'contact_whatsapp' => '6281234567890',
            'contact_address' => 'Indonesia',

            'social_instagram' => '',
            'social_facebook' => '',
            'social_youtube' => '',
            'social_tiktok' => '',
            'social_x' => '',

            'footer_text' => 'Seluruh hak cipta dilindungi.',

            'color_primary' => '#44AD9F',
            'color_secondary' => '#F73A38',
            'color_accent' => '#E3FAA2',
            'color_dark' => '#174D0B',
            'color_extra' => '#291000',
        ];
    }

    /**
     * Ubah nilai array menjadi JSON agar bisa disimpan ke kolom teks.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, string|null>
     */
    public static function toStorage(array $values): array
    {
        return array_map(
            fn ($value) => is_array($value)
                ? json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                : $value,
            $values
        );
    }

    /**
     * Seluruh pengaturan (default + nilai dari database), di-cache.
     */
    public function all(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function () {
            $settings = self::defaults();

            foreach (WebsiteSetting::query()->pluck('value', 'key') as $key => $value) {
                $settings[$key] = in_array($key, self::JSON_KEYS, true)
                    ? $this->decodeJson($value)
                    : $value;
            }

            return $settings;
        });
    }

    public function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Data minimal yang dibutuhkan saat halaman SPA pertama kali dirender (Blade).
     */
    public function bootstrap(): array
    {
        $s = $this->all();

        return [
            'name' => $this->text($s, 'site_name'),
            'description' => $this->text($s, 'site_description'),
            'favicon_url' => $this->fileUrl($s['favicon'] ?? null),
            'colors' => $this->colors($s),
        ];
    }

    /**
     * Seluruh konten landing page untuk endpoint publik.
     */
    public function landing(): array
    {
        $s = $this->all();

        return [
            'site' => [
                'name' => $this->text($s, 'site_name'),
                'tagline' => $this->optional($s, 'site_tagline'),
                'description' => $this->text($s, 'site_description'),
                'logo_url' => $this->fileUrl($s['logo'] ?? null),
                'favicon_url' => $this->fileUrl($s['favicon'] ?? null),
            ],
            'hero' => [
                'tagline' => $this->optional($s, 'site_tagline'),
                'title' => $this->text($s, 'hero_title'),
                'subtitle' => $this->text($s, 'hero_subtitle'),
                'image_url' => $this->fileUrl($s['hero_image'] ?? null),
            ],
            'about' => [
                'title' => $this->text($s, 'about_title'),
                'text' => $this->text($s, 'about_text'),
            ],
            'vision' => $this->optional($s, 'vision'),
            'mission' => $this->mission($s),
            'features' => $this->features($s),
            'cta' => [
                'title' => $this->text($s, 'cta_title'),
                'text' => $this->text($s, 'cta_text'),
            ],
            'contact' => $this->contact($s),
            'social' => $this->social($s),
            'footer' => [
                'text' => $this->optional($s, 'footer_text'),
            ],
            'procedures' => WorkProcedure::query()
                ->active()
                ->ordered()
                ->get(['id', 'title', 'description', 'icon'])
                ->map(fn (WorkProcedure $item) => [
                    'id' => $item->id,
                    'title' => $item->title,
                    'description' => $item->description,
                    'icon' => $this->icon($item->icon, 'check2-circle'),
                ])
                ->all(),
            'faqs' => Faq::query()
                ->active()
                ->ordered()
                ->get(['id', 'question', 'answer'])
                ->map(fn (Faq $item) => [
                    'id' => $item->id,
                    'question' => $item->question,
                    'answer' => $item->answer,
                ])
                ->all(),
        ];
    }

    // ------------------------------------------------------------------
    // Helper sanitasi
    // ------------------------------------------------------------------

    /** Teks wajib: jika kosong, pakai nilai default. */
    private function text(array $settings, string $key): string
    {
        $value = trim((string) ($settings[$key] ?? ''));

        return $value !== '' ? $value : trim((string) (self::defaults()[$key] ?? ''));
    }

    /** Teks opsional: kosong berarti memang dikosongkan. */
    private function optional(array $settings, string $key): ?string
    {
        $value = trim((string) ($settings[$key] ?? ''));

        return $value !== '' ? $value : null;
    }

    private function decodeJson(?string $value): array
    {
        if (blank($value)) {
            return [];
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : [];
    }

    private function fileUrl(mixed $path): ?string
    {
        return is_string($path) && $path !== ''
            ? Storage::disk('public')->url($path)
            : null;
    }

    private function colors(array $settings): array
    {
        $defaults = self::defaults();
        $result = [];

        foreach (['primary', 'secondary', 'accent', 'dark', 'extra'] as $name) {
            $key = "color_{$name}";
            $value = (string) ($settings[$key] ?? '');

            $result[$name] = preg_match('/^#[0-9a-fA-F]{6}$/', $value)
                ? $value
                : $defaults[$key];
        }

        return $result;
    }

    private function icon(mixed $icon, string $fallback): string
    {
        $icon = is_string($icon) ? trim($icon) : '';

        return preg_match('/^[a-z0-9-]{1,50}$/', $icon) ? $icon : $fallback;
    }

    private function url(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : '';

        if ($value === '' || ! filter_var($value, FILTER_VALIDATE_URL)) {
            return null;
        }

        $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true) ? $value : null;
    }

    private function mission(array $settings): array
    {
        $items = array_map(
            fn ($item) => is_string($item) ? trim($item) : '',
            (array) ($settings['mission'] ?? [])
        );

        return array_values(array_filter($items, fn ($item) => $item !== ''));
    }

    private function features(array $settings): array
    {
        $result = [];

        foreach ((array) ($settings['features'] ?? []) as $item) {
            if (! is_array($item)) {
                continue;
            }

            $title = trim((string) ($item['title'] ?? ''));

            if ($title === '') {
                continue;
            }

            $result[] = [
                'icon' => $this->icon($item['icon'] ?? null, 'star'),
                'title' => $title,
                'description' => trim((string) ($item['description'] ?? '')),
            ];
        }

        return $result;
    }

    private function contact(array $settings): array
    {
        $email = trim((string) ($settings['contact_email'] ?? ''));
        $whatsapp = trim((string) ($settings['contact_whatsapp'] ?? ''));
        $digits = preg_replace('/\D+/', '', $whatsapp) ?? '';

        return [
            'email' => filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null,
            'whatsapp' => $whatsapp !== '' ? $whatsapp : null,
            'whatsapp_url' => strlen($digits) >= 8 ? "https://wa.me/{$digits}" : null,
            'address' => $this->optional($settings, 'contact_address'),
        ];
    }

    private function social(array $settings): array
    {
        $result = [];

        foreach (self::SOCIAL_NETWORKS as $name => $meta) {
            $url = $this->url($settings["social_{$name}"] ?? null);

            if ($url) {
                $result[] = [
                    'name' => $name,
                    'label' => $meta['label'],
                    'icon' => $meta['icon'],
                    'url' => $url,
                ];
            }
        }

        return $result;
    }
}
