<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PageRequest;
use App\Http\Requests\Admin\SortOrderRequest;
use App\Models\Page;
use App\Services\Media\FileCleanup;
use App\Services\Media\SeoImage;
use App\Services\Ordering\SortOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PageController extends Controller
{
    public function __construct(private SortOrderService $sorter, private SeoImage $seoImages)
    {
    }

    public function index(): View
    {
        return view('admin.pages.index', [
            'pages' => Page::query()->ordered()->paginate(20),
            'nextPosition' => Page::query()->count() + 1,
        ]);
    }

    public function store(PageRequest $request): RedirectResponse
    {
        $this->save(new Page, $request);

        return back()->with('status', 'Halaman dibuat.');
    }

    public function update(PageRequest $request, Page $page): RedirectResponse
    {
        $this->save($page, $request);

        return back()->with('status', 'Halaman disimpan.');
    }

    public function move(SortOrderRequest $request, Page $page): RedirectResponse
    {
        $this->sorter->move($page, $request->validated('direction'));

        return back();
    }

    public function toggle(Page $page): RedirectResponse
    {
        $page->update(['is_published' => ! $page->is_published]);

        return back()->with('status', 'Halaman '.$page->title.($page->is_published ? ' diterbitkan.' : ' dijadikan draf.'));
    }

    public function destroy(Page $page): RedirectResponse
    {
        if ($page->system_key !== null) {
            return back()->with('error', 'Halaman sistem tidak bisa dihapus.');
        }

        DB::transaction(function () use ($page) {
            FileCleanup::afterCommit('public', $page->og_image_path);
            $page->delete();
        });

        return back()->with('status', 'Halaman dihapus.');
    }

    private function save(Page $page, PageRequest $request): void
    {
        $data = $request->safe()->except(['og_image', 'remove_og_image']);
        [$ogImagePath, $ogImageChanged] = $this->seoImages->store($request->file('og_image'), $request->boolean('remove_og_image'), $page->og_image_path);

        FileCleanup::onFailure('public', $ogImageChanged ? $ogImagePath : null, fn () => DB::transaction(function () use ($page, $data, $ogImagePath, $ogImageChanged) {
            $page->fill(Arr::except($data, 'sort_order'));

            if ($ogImageChanged) {
                FileCleanup::afterCommit('public', $page->getOriginal('og_image_path'));
                $page->og_image_path = $ogImagePath;
            }

            $this->sorter->placeAt($page, (int) $data['sort_order']);
        }));
    }
}
