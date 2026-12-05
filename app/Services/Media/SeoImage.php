<?php

namespace App\Services\Media;

use Illuminate\Http\UploadedFile;

class SeoImage
{
    public const WIDTH = 1200;

    public const DIRECTORY = 'seo';

    public function __construct(private ImageService $images)
    {
    }

    public function store(?UploadedFile $file, bool $remove, ?string $current): array
    {
        if ($file !== null) {
            return [$this->images->storeWebp($file, self::DIRECTORY, self::WIDTH), true];
        }

        if ($remove && $current !== null) {
            return [null, true];
        }

        return [$current, false];
    }
}
