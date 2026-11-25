<?php

namespace App\Http\Requests\Superadmin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateWebsiteSettingsRequest extends FormRequest
{
    private const COLOR_KEYS = [
        'color_primary', 'color_secondary', 'color_accent', 'color_dark', 'color_extra',
    ];

    public function authorize(): bool
    {
        return $this->user()?->isSuperadmin() ?? false;
    }

    public function rules(): array
    {
        $color = ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'];
        $social = ['nullable', 'url:http,https', 'max:255'];

        return [
            'site_name' => ['required', 'string', 'max:60'],
            'site_tagline' => ['nullable', 'string', 'max:80'],
            'site_description' => ['required', 'string', 'max:300'],

            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4000,max_height=4000'],
            'favicon' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:512', 'dimensions:max_width=1024,max_height=1024'],
            'hero_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4000,max_height=4000'],
            'remove_logo' => ['sometimes', 'boolean'],
            'remove_favicon' => ['sometimes', 'boolean'],
            'remove_hero_image' => ['sometimes', 'boolean'],

            'hero_title' => ['required', 'string', 'max:120'],
            'hero_subtitle' => ['required', 'string', 'max:400'],
            'about_title' => ['required', 'string', 'max:80'],
            'about_text' => ['required', 'string', 'max:3000'],

            'vision' => ['nullable', 'string', 'max:600'],
            'mission' => ['nullable', 'array', 'max:10'],
            'mission.*' => ['nullable', 'string', 'max:300'],

            'features' => ['nullable', 'array', 'max:12'],
            'features.*.title' => ['required', 'string', 'max:80'],
            'features.*.description' => ['nullable', 'string', 'max:255'],
            'features.*.icon' => ['nullable', 'string', 'regex:/^[a-z0-9-]{1,50}$/'],

            'cta_title' => ['required', 'string', 'max:120'],
            'cta_text' => ['required', 'string', 'max:300'],

            'contact_email' => ['nullable', 'email', 'max:120'],
            'contact_whatsapp' => ['nullable', 'string', 'regex:/^\+?[0-9\s\-]{8,20}$/'],
            'contact_address' => ['nullable', 'string', 'max:255'],

            'social_instagram' => $social,
            'social_facebook' => $social,
            'social_youtube' => $social,
            'social_tiktok' => $social,
            'social_x' => $social,

            'footer_text' => ['nullable', 'string', 'max:200'],

            'color_primary' => $color,
            'color_secondary' => $color,
            'color_accent' => $color,
            'color_dark' => $color,
            'color_extra' => $color,
        ];
    }

    public function messages(): array
    {
        $messages = [
            'contact_whatsapp.regex' => 'Nomor WhatsApp hanya boleh berisi angka, spasi, tanda -, dan boleh diawali + (8 sampai 20 karakter).',
            'features.*.icon.regex' => 'Nama ikon hanya boleh huruf kecil, angka, dan tanda -.',
            'features.*.title.required' => 'Judul keunggulan wajib diisi.',
        ];

        foreach (self::COLOR_KEYS as $key) {
            $messages["{$key}.regex"] = 'Gunakan format warna #RRGGBB.';
        }

        return $messages;
    }
}
