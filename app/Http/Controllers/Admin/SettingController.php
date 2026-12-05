<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CourseStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingsRequest;
use App\Models\Course;
use App\Models\Page;
use App\Services\Media\FileCleanup;
use App\Services\Media\ImageService;
use App\Services\Media\SeoImage;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class SettingController extends Controller
{
    public const IMAGE_SETTINGS = ['logo' => 400, 'seo_home_image' => 1200, 'seo_courses_image' => 1200, 'seo_contact_image' => 1200];

    public function edit(): View
    {
        return view('admin.settings.edit', [
            'settings' => Settings::all(),
            'publishedCourses' => Course::query()->where('status', CourseStatus::Published)->orderBy('title')->pluck('title', 'id')->all(),
            'landingPages' => Page::query()->landing()->orderBy('title')->get(['id', 'title', 'slug', 'youtube_url', 'is_published'])
                ->filter(fn (Page $page) => $page->videoId() !== null)
                ->mapWithKeys(fn (Page $page) => [$page->id => $page->title.' (/'.$page->slug.($page->is_published ? '' : ', draf').')'])
                ->all(),
        ]);
    }

    public function update(SettingsRequest $request, ImageService $images): RedirectResponse
    {
        $values = $request->settingValues();
        $uploads = $this->storeUploads($request, $images);
        $replaced = [];

        foreach (array_keys(self::IMAGE_SETTINGS) as $key) {
            $current = Settings::get($key);

            if (array_key_exists($key, $uploads) || ($request->boolean('remove_'.$key) && $current !== null)) {
                $values[$key] = $uploads[$key] ?? null;
                $replaced[] = $current;
            }
        }

        $changedKeys = array_keys(array_filter($values, fn ($value, string $key) => (string) Settings::get($key) !== (string) $value, ARRAY_FILTER_USE_BOTH));

        FileCleanup::onFailure('public', array_values($uploads), fn () => DB::transaction(function () use ($values, $replaced) {
            FileCleanup::afterCommit('public', ...$replaced);
            Settings::set($values);
        }));

        Log::info('Admin updated settings', ['admin_id' => $request->user()->id, 'keys' => $changedKeys]);

        return back()->with('status', 'Pengaturan disimpan.');
    }

    private function storeUploads(SettingsRequest $request, ImageService $images): array
    {
        $stored = [];

        foreach (self::IMAGE_SETTINGS as $key => $width) {
            $file = $request->file($key.'_upload');

            if ($file !== null) {
                $stored[$key] = FileCleanup::onFailure('public', array_values($stored), fn () => $images->storeWebp($file, $key === 'logo' ? 'site' : SeoImage::DIRECTORY, $width));
            }
        }

        return $stored;
    }
}
