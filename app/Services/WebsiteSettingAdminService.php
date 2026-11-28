<?php

namespace App\Services;

use App\Models\WebsiteSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class WebsiteSettingAdminService
{
    public const TEXT_KEYS = [
        'site_name', 'site_tagline', 'site_description',
        'hero_title', 'hero_subtitle',
        'about_title', 'about_text',
        'vision',
        'cta_title', 'cta_text',
        'contact_email', 'contact_whatsapp', 'contact_address',
        'social_instagram', 'social_facebook', 'social_youtube', 'social_tiktok', 'social_x',
        'footer_text',
        'color_primary', 'color_secondary', 'color_accent', 'color_dark', 'color_extra',
    ];

    public const FILE_KEYS = ['logo', 'favicon', 'hero_image'];

    public function __construct(private readonly WebsiteSettingService $settings)
    {
    }

    /**
     * Nilai pengaturan yang bisa diedit (untuk form Superadmin).
     */
    public function editable(): array
    {
        $all = $this->settings->all();
        $result = [];

        foreach (self::TEXT_KEYS as $key) {
            $value = $all[$key] ?? null;
            $result[$key] = $value === null ? null : (string) $value;
        }

        $result['mission'] = array_values(array_filter(
            array_map(fn ($item) => is_string($item) ? trim($item) : '', (array) ($all['mission'] ?? [])),
            fn ($item) => $item !== ''
        ));

        $result['features'] = [];
        foreach ((array) ($all['features'] ?? []) as $item) {
            if (is_array($item)) {
                $result['features'][] = [
                    'icon' => (string) ($item['icon'] ?? 'star'),
                    'title' => (string) ($item['title'] ?? ''),
                    'description' => (string) ($item['description'] ?? ''),
                ];
            }
        }

        foreach (self::FILE_KEYS as $key) {
            $path = $all[$key] ?? null;
            $result["{$key}_url"] = is_string($path) && $path !== ''
                ? Storage::disk('public')->url($path)
                : null;
        }

        return $result;
    }

    /**
     * Simpan pengaturan (data sudah tervalidasi).
     */
    public function update(array $data): array
    {
        $values = [];

        foreach (self::TEXT_KEYS as $key) {
            if (! array_key_exists($key, $data)) {
                continue;
            }

            $value = is_string($data[$key]) ? trim($data[$key]) : $data[$key];

            if (str_starts_with($key, 'color_') && is_string($value)) {
                $value = strtoupper($value);
            }

            $values[$key] = $value === '' ? null : $value;
        }

        $values['mission'] = array_values(array_filter(
            array_map(fn ($item) => is_string($item) ? trim($item) : '', (array) ($data['mission'] ?? [])),
            fn ($item) => $item !== ''
        ));

        $values['features'] = array_values(array_map(
            fn ($item) => [
                'icon' => $item['icon'] ?? 'star',
                'title' => trim((string) $item['title']),
                'description' => trim((string) ($item['description'] ?? '')),
            ],
            (array) ($data['features'] ?? [])
        ));

        $oldPaths = WebsiteSetting::query()
            ->whereIn('key', self::FILE_KEYS)
            ->pluck('value', 'key')
            ->all();

        $newPaths = [];
        $obsoletePaths = [];

        foreach (self::FILE_KEYS as $key) {
            $file = $data[$key] ?? null;
            $remove = filter_var($data["remove_{$key}"] ?? false, FILTER_VALIDATE_BOOLEAN);

            if ($file instanceof UploadedFile) {
                $maxSide = ['logo' => 800, 'favicon' => 256, 'hero_image' => 1600][$key] ?? 1600;
                $path = app(\App\Services\ImageStorage::class)->store($file, 'website', $maxSide);

                if ($path === false) {
                    Storage::disk('public')->delete($newPaths);

                    throw new RuntimeException('Gagal menyimpan file ke penyimpanan.');
                }

                $newPaths[] = $path;
                $values[$key] = $path;

                if (! empty($oldPaths[$key])) {
                    $obsoletePaths[] = $oldPaths[$key];
                }
            } elseif ($remove) {
                $values[$key] = null;

                if (! empty($oldPaths[$key])) {
                    $obsoletePaths[] = $oldPaths[$key];
                }
            }
        }

        try {
            DB::transaction(function () use ($values) {
                foreach (WebsiteSettingService::toStorage($values) as $key => $value) {
                    WebsiteSetting::updateOrCreate(['key' => $key], ['value' => $value]);
                }
            });
        } catch (Throwable $e) {
            Storage::disk('public')->delete($newPaths);

            throw $e;
        }

        Storage::disk('public')->delete($obsoletePaths);
        $this->settings->forgetCache();

        return $this->editable();
    }
}
