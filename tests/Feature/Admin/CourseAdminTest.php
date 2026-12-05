<?php

use App\Enums\CourseStatus;
use App\Models\Category;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\CourseSegment;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('local');
    $this->admin = User::factory()->admin()->create();
    $this->category = Category::factory()->create(['name' => 'Lele']);
});

function thumbnailUpload(int $width = 1600, int $height = 900): UploadedFile
{
    $image = imagecreatetruecolor($width, $height);
    $path = tempnam(sys_get_temp_dir(), 'thumb');
    imagejpeg($image, $path);

    return new UploadedFile($path, 'sampul.jpg', 'image/jpeg', null, true);
}

function validCourse(array $overrides = []): array
{
    return [
        '_modal' => 'course-new',
        'title' => 'Budidaya Lele Galon',
        'slug' => 'budidaya-lele-galon',
        'category_id' => test()->category->id,
        'price' => 150000,
        'compare_at_price' => 200000,
        'short_description' => 'Mulai dari satu galon.',
        'description' => "Paragraf satu.\n\nParagraf dua.",
        'level' => ' Pemula ',
        'badge' => 'Terlaris',
        'rating' => '4.8',
        'fish_type' => 'Ikan Lele',
        ...$overrides,
    ];
}

it('lists courses with category, prices, counts and status', function () {
    $course = Course::factory()->published()->for($this->category)->create(['title' => 'Lele Galon', 'price' => 125000, 'compare_at_price' => 175000]);
    CourseSegment::factory()->count(3)->for($course)->create();
    Enrollment::factory()->count(2)->for($course)->create();
    Course::factory()->for($this->category)->create(['title' => 'Nila Galon']);

    $this->actingAs($this->admin)->get('/admin/courses')
        ->assertOk()
        ->assertSeeText('Lele Galon')
        ->assertSeeText('Rp 125.000')
        ->assertSeeText('Rp 175.000')
        ->assertSeeText('Terbit')
        ->assertSeeText('Draf')
        ->assertSee('<td class="num">3</td>', false)
        ->assertSee('<td class="num">2</td>', false)
        ->assertSee('aria-label="Jadikan draf"', false)
        ->assertSee('href="'.route('admin.courses.edit', $course).'"', false)
        ->assertSeeText('Segmen video dan materi PDF ditambahkan setelah kursus tersimpan sebagai draf.')
        ->assertSeeText('Simpan draf');
});

it('marks inactive categories in the course form', function () {
    Category::factory()->create(['name' => 'Gurame', 'is_active' => false]);

    $this->actingAs($this->admin)->get('/admin/courses')->assertSeeText('Gurame (nonaktif)');
});

it('refuses non-admins', function () {
    $this->actingAs(User::factory()->create())->post('/admin/courses', validCourse())->assertForbidden();
});

it('creates a draft with a WebP thumbnail and opens its edit page', function () {
    $response = $this->actingAs($this->admin)->from('/admin/courses')
        ->post('/admin/courses', validCourse(['thumbnail' => thumbnailUpload()]));

    $course = Course::firstWhere('slug', 'budidaya-lele-galon');
    $response->assertRedirect(route('admin.courses.edit', $course))->assertSessionHas('status', 'Kursus disimpan sebagai draf.');
    expect($course)->status->toBe(CourseStatus::Draft)->published_at->toBeNull()->price->toBe(150000)->level->toBe('Pemula')
        ->badge->toBe('Terlaris')->rating->toBe(4.8)->fish_type->toBe('Ikan Lele')
        ->and($course->thumbnail_path)->toMatch('#^courses/[a-z0-9]{14}\.webp$#');
    Storage::disk('public')->assertExists($course->thumbnail_path);
});

it('shows the PRD messages inside the dialog that failed', function (array $input, string $field, string $message) {
    $html = $this->actingAs($this->admin)->from('/admin/courses')->followingRedirects()
        ->post('/admin/courses', validCourse($input))->getContent();

    expect($html)->toContain('id="course-new-'.$field.'-error" role="alert">'.$message)
        ->and(Course::query()->count())->toBe(0);
})->with([
    'short title' => [['title' => 'A'], 'title', 'Judul wajib diisi, minimal 2 karakter.'],
    'zero price' => [['price' => 0], 'price', 'Harga wajib lebih dari 0.'],
    'empty price' => [['price' => ''], 'price', 'Harga wajib lebih dari 0.'],
    'compare not higher' => [['compare_at_price' => 150000], 'compare_at_price', 'Harga coret harus lebih besar dari harga.'],
    'long short description' => [['short_description' => str_repeat('a', 301)], 'short_description', 'Deskripsi singkat maksimal 300 karakter.'],
    'missing category' => [['category_id' => ''], 'category_id', 'Pilih kategori kursus.'],
    'long level' => [['level' => str_repeat('a', 41)], 'level', 'Level maksimal 40 karakter.'],
    'long badge' => [['badge' => str_repeat('a', 31)], 'badge', 'Label sorotan maksimal 30 karakter.'],
    'rating above five' => [['rating' => '5.1'], 'rating', 'Rating harus angka 1 sampai 5, contoh 4.8.'],
    'rating below one' => [['rating' => '0.5'], 'rating', 'Rating harus angka 1 sampai 5, contoh 4.8.'],
    'rating not a number' => [['rating' => 'bagus'], 'rating', 'Rating harus angka 1 sampai 5, contoh 4.8.'],
    'long fish type' => [['fish_type' => str_repeat('a', 41)], 'fish_type', 'Jenis ikan maksimal 40 karakter.'],
    'long card text' => [['card_text' => str_repeat('a', 301)], 'card_text', 'Teks di kartu kursus maksimal 300 karakter.'],
    'long buy box note' => [['buy_box_note' => str_repeat('a', 201)], 'buy_box_note', 'Kalimat ajakan di kotak beli maksimal 200 karakter.'],
    'fake thumbnail' => [['thumbnail' => UploadedFile::fake()->create('sampul.jpg', 10, 'text/plain')], 'thumbnail', 'Gambar harus JPG, PNG, atau WebP.'],
]);

it('saves the card text and the buy box note of a course', function () {
    $this->actingAs($this->admin)->from('/admin/courses')->post('/admin/courses', validCourse([
        'card_text' => ' Mulai ternak lele di rumah dari galon bekas sampai panen pertama, cukup di teras rumah! ',
        'buy_box_note' => ' Belajar sebelum beli bibit lele, agar keuntungan maksimal sejak panen pertama! ',
    ]));

    $course = Course::firstWhere('slug', 'budidaya-lele-galon');
    expect($course)->card_text->toBe('Mulai ternak lele di rumah dari galon bekas sampai panen pertama, cukup di teras rumah!')
        ->buy_box_note->toBe('Belajar sebelum beli bibit lele, agar keuntungan maksimal sejak panen pertama!');

    $this->actingAs($this->admin)->get(route('admin.courses.edit', $course))
        ->assertSeeText('Teks di kartu kursus (opsional)')
        ->assertSeeText('Kalimat ajakan di kotak beli (opsional)')
        ->assertSeeText('Mulai ternak lele di rumah dari galon bekas sampai panen pertama, cukup di teras rumah!')
        ->assertSee('value="Belajar sebelum beli bibit lele, agar keuntungan maksimal sejak panen pertama!"', false);
});

it('stores a blank card text and buy box note as null', function () {
    $course = Course::factory()->for($this->category)->create(['card_text' => 'Lama', 'buy_box_note' => 'Lama']);

    $this->actingAs($this->admin)->from(route('admin.courses.edit', $course))
        ->put(route('admin.courses.update', $course), validCourse(['_modal' => null, 'slug' => $course->slug, 'card_text' => '   ', 'buy_box_note' => '']));

    expect($course->fresh())->card_text->toBeNull()->buy_box_note->toBeNull();
});

it('stores no file when the course fails validation', function () {
    $this->actingAs($this->admin)->from('/admin/courses')->post('/admin/courses', validCourse(['title' => '', 'thumbnail' => thumbnailUpload()]));

    expect(Storage::disk('public')->allFiles())->toBe([]);
});

it('shows the edit page with the current values', function () {
    $course = Course::factory()->for($this->category)->create(['title' => 'Lele Galon', 'price' => 99000]);

    $this->actingAs($this->admin)->get(route('admin.courses.edit', $course))
        ->assertOk()
        ->assertSee('value="Lele Galon"', false)
        ->assertSee('value="99000"', false)
        ->assertDontSeeText('Harus lebih besar dari harga.')
        ->assertSeeText('Simpan kursus');
});

it('replaces the thumbnail and removes the old file after saving', function () {
    Storage::disk('public')->put('courses/lama.webp', 'x');
    $course = Course::factory()->for($this->category)->create(['thumbnail_path' => 'courses/lama.webp']);

    $this->actingAs($this->admin)->from(route('admin.courses.edit', $course))
        ->put(route('admin.courses.update', $course), validCourse(['_modal' => null, 'slug' => $course->slug, 'thumbnail' => thumbnailUpload()]))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', 'Kursus disimpan.');

    Storage::disk('public')->assertMissing('courses/lama.webp');
    Storage::disk('public')->assertExists($course->fresh()->thumbnail_path);
});

it('keeps the old thumbnail when the update fails', function () {
    Storage::disk('public')->put('courses/lama.webp', 'x');
    $course = Course::factory()->for($this->category)->create(['thumbnail_path' => 'courses/lama.webp']);

    $this->actingAs($this->admin)->from(route('admin.courses.edit', $course))
        ->put(route('admin.courses.update', $course), validCourse(['_modal' => null, 'price' => 0, 'thumbnail' => thumbnailUpload()]));

    Storage::disk('public')->assertExists('courses/lama.webp');
    expect(Storage::disk('public')->allFiles())->toBe(['courses/lama.webp']);
});

it('refuses to publish a course without videos', function () {
    $course = Course::factory()->for($this->category)->create();

    $this->actingAs($this->admin)->from('/admin/courses')->post(route('admin.courses.publish', $course))
        ->assertSessionHas('error', 'Kursus belum punya segmen. Tambahkan minimal satu video sebelum diterbitkan.');

    expect($course->fresh()->status)->toBe(CourseStatus::Draft);
});

it('publishes once and keeps the first publish date', function () {
    $course = Course::factory()->for($this->category)->create(['title' => 'Lele Galon']);
    CourseSegment::factory()->for($course)->create();

    $this->travelTo(now()->subDays(3));
    $this->actingAs($this->admin)->from('/admin/courses')->post(route('admin.courses.publish', $course))
        ->assertSessionHas('status', 'Lele Galon diterbitkan.');
    $firstPublished = $course->fresh()->published_at;
    $this->travelBack();

    $this->post(route('admin.courses.publish', $course))
        ->assertSessionHas('status', 'Lele Galon dikembalikan ke draf. Pembeli lama tetap bisa belajar.');
    $this->post(route('admin.courses.publish', $course));

    expect($course->fresh())->status->toBe(CourseStatus::Published)
        ->and($course->fresh()->published_at->equalTo($firstPublished))->toBeTrue();
});

it('deletes a course with its videos, materials and files', function () {
    Storage::disk('public')->put('courses/sampul.webp', 'x');
    Storage::disk('local')->put('materials/panduan.pdf', 'x');
    $course = Course::factory()->for($this->category)->create(['thumbnail_path' => 'courses/sampul.webp']);
    CourseSegment::factory()->for($course)->create();
    CourseMaterial::factory()->for($course)->create(['file_path' => 'materials/panduan.pdf']);

    $this->actingAs($this->admin)->from('/admin/courses')->delete(route('admin.courses.destroy', $course))
        ->assertSessionHas('status', 'Kursus dihapus.');

    expect($course->fresh())->toBeNull()
        ->and(CourseSegment::query()->count())->toBe(0)
        ->and(CourseMaterial::query()->count())->toBe(0);
    Storage::disk('public')->assertMissing('courses/sampul.webp');
    Storage::disk('local')->assertMissing('materials/panduan.pdf');
});

it('refuses to delete a course that has orders and keeps its files', function () {
    Storage::disk('public')->put('courses/sampul.webp', 'x');
    $course = Course::factory()->for($this->category)->create(['thumbnail_path' => 'courses/sampul.webp']);
    Order::factory()->for($course)->create();

    $this->actingAs($this->admin)->from('/admin/courses')->delete(route('admin.courses.destroy', $course))
        ->assertSessionHas('error', 'Kursus sudah punya pesanan. Jadikan draf saja.');

    expect($course->fresh())->not->toBeNull();
    Storage::disk('public')->assertExists('courses/sampul.webp');
});

it('accepts a WebP thumbnail and stores it as WebP', function () {
    $image = imagecreatetruecolor(1600, 900);
    $path = tempnam(sys_get_temp_dir(), 'thumb');
    imagewebp($image, $path);
    $upload = new Illuminate\Http\UploadedFile($path, 'foto.webp', 'image/webp', null, true);

    $this->actingAs($this->admin)->from('/admin/courses')->post('/admin/courses', validCourse(['thumbnail' => $upload]))
        ->assertSessionHasNoErrors();

    $course = Course::firstWhere('slug', 'budidaya-lele-galon');
    expect($course->thumbnail_path)->toMatch('#^courses/[a-z0-9]{14}\.webp$#');
    Storage::disk('public')->assertExists($course->thumbnail_path);
});

it('saves the SEO fields of a course', function () {
    $course = Course::factory()->for($this->category)->create();

    $this->actingAs($this->admin)->from(route('admin.courses.edit', $course))
        ->put(route('admin.courses.update', $course), validCourse([
            '_modal' => null,
            'slug' => $course->slug,
            'seo_title' => '  Kursus Lele Galon untuk Pemula  ',
            'meta_description' => "Belajar budidaya lele\ndi galon dari nol.",
            'meta_keywords' => 'lele, galon, budidaya',
            'noindex' => '1',
            'og_image' => UploadedFile::fake()->image('og.jpg', 1200, 630),
        ]))
        ->assertSessionHasNoErrors();

    $course->refresh();
    expect($course)->seo_title->toBe('Kursus Lele Galon untuk Pemula')
        ->meta_description->toBe('Belajar budidaya lele di galon dari nol.')
        ->meta_keywords->toBe('lele, galon, budidaya')
        ->noindex->toBeTrue()
        ->and($course->og_image_path)->toStartWith('seo/')->toEndWith('.webp')
        ->and($course->ogImageUrl())->toBe(Storage::disk('public')->url($course->og_image_path));
    Storage::disk('public')->assertExists($course->og_image_path);
});

it('stores empty SEO fields as null and keeps the course indexed', function () {
    $course = Course::factory()->for($this->category)->create();

    $this->actingAs($this->admin)->from(route('admin.courses.edit', $course))
        ->put(route('admin.courses.update', $course), validCourse(['_modal' => null, 'slug' => $course->slug, 'seo_title' => '   ', 'meta_description' => '', 'noindex' => '0']))
        ->assertSessionHasNoErrors();

    expect($course->fresh())->seo_title->toBeNull()->meta_description->toBeNull()->noindex->toBeFalse()
        ->and($course->fresh()->ogImageUrl())->toBeNull();
});

it('replaces and removes the share image and deletes the old file', function () {
    Storage::disk('public')->put('seo/lama.webp', 'x');
    $course = Course::factory()->for($this->category)->create(['og_image_path' => 'seo/lama.webp']);
    $update = fn (array $input) => $this->actingAs($this->admin)->from(route('admin.courses.edit', $course))
        ->put(route('admin.courses.update', $course), validCourse(['_modal' => null, 'slug' => $course->slug, ...$input]))
        ->assertSessionHasNoErrors();

    $update(['og_image' => UploadedFile::fake()->image('baru.png', 1200, 630)]);
    $replaced = $course->fresh()->og_image_path;
    Storage::disk('public')->assertMissing('seo/lama.webp');
    Storage::disk('public')->assertExists($replaced);

    $update([]);
    expect($course->fresh()->og_image_path)->toBe($replaced);

    $update(['remove_og_image' => '1']);
    expect($course->fresh()->og_image_path)->toBeNull();
    Storage::disk('public')->assertMissing($replaced);
});

it('rejects SEO values that are too long', function () {
    $course = Course::factory()->for($this->category)->create();

    $this->actingAs($this->admin)->from(route('admin.courses.edit', $course))
        ->put(route('admin.courses.update', $course), validCourse([
            '_modal' => null,
            'slug' => $course->slug,
            'seo_title' => str_repeat('a', 71),
            'meta_description' => str_repeat('b', 161),
            'meta_keywords' => str_repeat('c', 256),
        ]))
        ->assertSessionHasErrors([
            'seo_title' => 'Judul SEO maksimal 70 karakter.',
            'meta_description' => 'Deskripsi SEO maksimal 160 karakter.',
            'meta_keywords' => 'Kata kunci maksimal 255 karakter.',
        ]);
});

it('shows the SEO fields on the course form', function () {
    $course = Course::factory()->for($this->category)->create(['og_image_path' => 'seo/ada.webp']);

    $this->actingAs($this->admin)->get(route('admin.courses.edit', $course))
        ->assertSeeInOrder(['SEO', 'Judul SEO', 'Kosongkan untuk memakai judul kursus.', 'Deskripsi SEO', 'Kosongkan untuk memakai deskripsi singkat.', 'Kata kunci', 'Pisahkan dengan koma.', 'Gambar untuk dibagikan', 'Ukuran ideal 1200 x 630 piksel.', 'Hapus gambar', 'Sembunyikan dari mesin pencari']);
});

it('deletes the share image together with the course', function () {
    Storage::disk('public')->put('seo/ikut.webp', 'x');
    $course = Course::factory()->for($this->category)->create(['og_image_path' => 'seo/ikut.webp']);

    $this->actingAs($this->admin)->from('/admin/courses')->delete(route('admin.courses.destroy', $course));

    Storage::disk('public')->assertMissing('seo/ikut.webp');
});

it('shows the SEO group on the course edit page only, not in the new course dialog', function () {
    $course = Course::factory()->create();

    $this->actingAs($this->admin)->get('/admin/courses')
        ->assertOk()
        ->assertDontSee('name="seo_title"', false)
        ->assertDontSee('name="og_image"', false);

    $this->actingAs($this->admin)->get(route('admin.courses.edit', $course))
        ->assertSee('name="seo_title"', false)
        ->assertSee('name="og_image"', false);
});
