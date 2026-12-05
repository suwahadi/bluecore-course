<?php

namespace App\Support;

use App\Models\Course;

class StructuredData
{
    private const JSON_FLAGS = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

    public static function course(Course $course, ?string $description, ?string $image): string
    {
        $url = url('/courses/'.$course->slug);

        return (string) json_encode(array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Course',
            'name' => $course->title,
            'description' => $description,
            'url' => $url,
            'image' => $image,
            'provider' => [
                '@type' => 'Organization',
                'name' => (string) Settings::get('site_name'),
                'sameAs' => url('/'),
            ],
            'offers' => [
                '@type' => 'Offer',
                'price' => $course->price,
                'priceCurrency' => 'IDR',
                'category' => 'Paid',
                'url' => $url,
            ],
        ], fn ($value) => $value !== null && $value !== ''), self::JSON_FLAGS);
    }
}
