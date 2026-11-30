<?php

namespace App\Support;

use App\Models\Page;

class FreeVideo
{
    public static function page(): ?Page
    {
        $page = Page::query()->published()->landing()->find(Settings::get('free_video_page_id'));

        return $page?->videoId() ? $page : null;
    }

    public static function url(): ?string
    {
        $page = self::page();

        return $page ? url('/'.$page->slug) : null;
    }
}
