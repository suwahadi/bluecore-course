<?php

namespace App\Support;

use Illuminate\Support\Str;

class SeoRules
{
    public const TEXT_FIELDS = ['seo_title', 'meta_description', 'meta_keywords'];

    public static function prepare(array $input): array
    {
        $prepared = [];

        foreach (self::TEXT_FIELDS as $field) {
            $value = $input[$field] ?? null;
            $prepared[$field] = is_string($value) ? (Str::squish($value) ?: null) : $value;
        }

        foreach (['noindex', 'remove_og_image'] as $flag) {
            $prepared[$flag] = filter_var($input[$flag] ?? false, FILTER_VALIDATE_BOOLEAN);
        }

        return $prepared;
    }

    public static function rules(): array
    {
        return [
            'seo_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:160'],
            'meta_keywords' => ['nullable', 'string', 'max:255'],
            'noindex' => ['required', 'boolean'],
            'og_image' => UploadRules::image(),
            'remove_og_image' => ['required', 'boolean'],
        ];
    }

    public static function messages(): array
    {
        return [
            'seo_title.string' => 'Judul SEO maksimal 70 karakter.',
            'seo_title.max' => 'Judul SEO maksimal 70 karakter.',
            'meta_description.string' => 'Deskripsi SEO maksimal 160 karakter.',
            'meta_description.max' => 'Deskripsi SEO maksimal 160 karakter.',
            'meta_keywords.string' => 'Kata kunci maksimal 255 karakter.',
            'meta_keywords.max' => 'Kata kunci maksimal 255 karakter.',
            ...UploadRules::imageMessages('og_image'),
        ];
    }

    public static function attributes(array $validated): array
    {
        return array_intersect_key($validated, array_flip([...self::TEXT_FIELDS, 'noindex']));
    }
}
