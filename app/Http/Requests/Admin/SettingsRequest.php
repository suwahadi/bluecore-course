<?php

namespace App\Http\Requests\Admin;

use App\Enums\CourseStatus;
use App\Http\Controllers\Admin\SettingController;
use App\Support\StaticSeo;
use App\Support\UploadRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SettingsRequest extends FormRequest
{
    private const LINK_NAMES = [
        'instagram_url' => 'Instagram',
        'youtube_url' => 'YouTube',
        'tiktok_url' => 'TikTok',
        'shopee_url' => 'Shopee',
        'tokopedia_url' => 'Tokopedia',
        'tiktokshop_url' => 'TikTok Shop',
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(collect(StaticSeo::PAGES)
            ->flatMap(fn (string $page) => ["seo_{$page}_title", "seo_{$page}_description", "seo_{$page}_keywords"])
            ->filter(fn (string $key) => is_string($this->input($key)))
            ->mapWithKeys(fn (string $key) => [$key => Str::squish($this->input($key)) ?: null])
            ->all());
    }

    public function rules(): array
    {
        $rules = collect(config('settings'))->except(array_keys(SettingController::IMAGE_SETTINGS))->map(fn (array $definition) => $definition['rules'])->all();

        $rules['featured_course_id'] = ['nullable', 'integer', Rule::exists('courses', 'id')->where('status', CourseStatus::Published->value)];
        $rules['free_video_page_id'] = ['nullable', 'integer', Rule::exists('pages', 'id')->whereNotNull('youtube_url')];
        foreach (array_keys(SettingController::IMAGE_SETTINGS) as $key) {
            $rules[$key.'_upload'] = UploadRules::image();
            $rules['remove_'.$key] = ['nullable', 'boolean'];
        }

        return $rules;
    }

    public function messages(): array
    {
        $links = collect(self::LINK_NAMES)->flatMap(fn (string $name, string $key) => collect(['url', 'starts_with', 'max'])
            ->mapWithKeys(fn (string $rule) => ["{$key}.{$rule}" => "Tautan {$name} harus diawali https://."]))
            ->all();

        return [
            'site_name.required' => 'Nama situs wajib diisi.',
            'site_name.max' => 'Nama situs maksimal 60 karakter.',
            'site_slogan.max' => 'Slogan maksimal 120 karakter.',
            'site_description.max' => 'Deskripsi singkat maksimal 300 karakter.',
            'company_name.max' => 'Nama perusahaan maksimal 120 karakter.',
            'footer_disclaimer.max' => 'Disclaimer maksimal 600 karakter.',
            'hero_eyebrow.max' => 'Teks kecil hero maksimal 60 karakter.',
            'hero_title.max' => 'Judul hero maksimal 120 karakter.',
            'hero_subtitle.max' => 'Subjudul hero maksimal 200 karakter.',
            'home_courses_text.max' => 'Teks di bawah daftar kursus maksimal 2.000 karakter.',
            'testimonials_title.max' => 'Judul testimoni maksimal 120 karakter.',
            'cta_title.max' => 'Judul ajakan penutup maksimal 120 karakter.',
            'cta_text.max' => 'Teks ajakan penutup maksimal 300 karakter.',
            'address.max' => 'Alamat maksimal 200 karakter.',
            'phone.max' => 'Telepon maksimal 30 karakter.',
            'whatsapp.regex' => 'Nomor WhatsApp harus diawali 62 tanpa tanda plus.',
            'email.email' => 'Format email belum benar, contoh nama@domain.com.',
            'email.max' => 'Email maksimal 150 karakter.',
            'admin_fee.required' => 'Biaya admin harus angka bulat 0 sampai 1.000.000.',
            'admin_fee.integer' => 'Biaya admin harus angka bulat 0 sampai 1.000.000.',
            'admin_fee.min' => 'Biaya admin harus angka bulat 0 sampai 1.000.000.',
            'admin_fee.max' => 'Biaya admin harus angka bulat 0 sampai 1.000.000.',
            'featured_course_id.integer' => 'Pilih kursus yang sudah terbit.',
            'featured_course_id.exists' => 'Pilih kursus yang sudah terbit.',
            'free_video_page_id.integer' => 'Pilih halaman landing yang punya video.',
            'free_video_page_id.exists' => 'Pilih halaman landing yang punya video.',
            'gtm_container_id.regex' => 'ID Google Tag Manager harus diawali GTM-.',
            'ga4_measurement_id.regex' => 'ID Google Analytics harus diawali G-.',
            'meta_pixel_id.regex' => 'ID Meta Pixel hanya berisi angka.',
            ...$links,
            ...$this->seoMessages(),
            ...collect(array_keys(SettingController::IMAGE_SETTINGS))->flatMap(fn (string $key) => UploadRules::imageMessages($key.'_upload'))->all(),
        ];
    }

    public function settingValues(): array
    {
        return collect($this->validated())
            ->except(collect(array_keys(SettingController::IMAGE_SETTINGS))->flatMap(fn (string $key) => [$key.'_upload', 'remove_'.$key])->all())
            ->all();
    }

    private function seoMessages(): array
    {
        return collect(StaticSeo::PAGES)->flatMap(fn (string $page) => [
            "seo_{$page}_title.max" => 'Judul SEO maksimal 70 karakter.',
            "seo_{$page}_description.max" => 'Deskripsi SEO maksimal 160 karakter.',
            "seo_{$page}_keywords.max" => 'Kata kunci maksimal 255 karakter.',
        ])->all();
    }
}
