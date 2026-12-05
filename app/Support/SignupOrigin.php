<?php

namespace App\Support;

use App\Enums\SignupSource;
use App\Models\Page;

class SignupOrigin
{
    public static function fromNext(mixed $next): array
    {
        $path = parse_url((string) NextPath::sanitize($next), PHP_URL_PATH);

        if (! is_string($path) || $path === '') {
            return [SignupSource::Direct, null];
        }

        if (str_starts_with($path, '/courses/')) {
            return [SignupSource::Course, null];
        }

        $slug = ltrim($path, '/');

        return Page::query()->landing()->where('slug', $slug)->exists()
            ? [SignupSource::FreeVideo, '/'.$slug]
            : [SignupSource::Direct, null];
    }
}
