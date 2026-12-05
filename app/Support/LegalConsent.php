<?php

namespace App\Support;

use App\Models\Page;

class LegalConsent
{
    private const REQUEST_KEY = 'legal_consent_pages';

    public static function pages(): array
    {
        $attributes = request()->attributes;

        if (! $attributes->has(self::REQUEST_KEY)) {
            $pages = Page::query()->whereIn('system_key', ['terms', 'privacy'])->get()->keyBy('system_key');
            $attributes->set(self::REQUEST_KEY, ['terms' => $pages->get('terms'), 'privacy' => $pages->get('privacy')]);
        }

        return $attributes->get(self::REQUEST_KEY);
    }
}
