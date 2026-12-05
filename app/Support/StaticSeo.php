<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class StaticSeo
{
    public const PAGES = ['home', 'courses', 'contact'];

    public static function for(string $page): array
    {
        $image = Settings::get("seo_{$page}_image");

        return [
            'seoTitle' => Settings::get("seo_{$page}_title"),
            'description' => Settings::get("seo_{$page}_description"),
            'keywords' => Settings::get("seo_{$page}_keywords"),
            'image' => $image ? Storage::disk('public')->url($image) : null,
        ];
    }
}
