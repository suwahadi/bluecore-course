<?php

use App\Models\Course;
use App\Models\Page;
use Illuminate\Support\Facades\Storage;

it('lists public pages, published courses and published pages in the sitemap', function () {
    $course = Course::factory()->published()->create(['slug' => 'lele-galon']);
    $course->forceFill(['updated_at' => '2026-11-20 10:00:00'])->saveQuietly();
    Course::factory()->create(['slug' => 'draf-kursus']);
    Page::factory()->create(['slug' => 'tentang-kami']);
    Page::factory()->create(['slug' => 'draf-halaman', 'is_published' => false]);

    $response = $this->get('/sitemap.xml')->assertOk();

    expect($response->headers->get('content-type'))->toContain('application/xml');
    $xml = simplexml_load_string($response->getContent());
    $locations = [];
    foreach ($xml->url as $url) {
        $locations[] = (string) $url->loc;
    }

    expect($locations)->toContain(url('/'), url('/courses'), url('/contact'), url('/courses/lele-galon'), url('/tentang-kami'))
        ->not->toContain(url('/free-video'))
        ->not->toContain(url('/courses/draf-kursus'))
        ->not->toContain(url('/draf-halaman'))
        ->and($response->getContent())->toContain('<lastmod>2026-11-20</lastmod>');
});

it('serves robots.txt from the app URL', function () {
    config(['app.url' => 'https://course.bluecore.co.id']);

    $response = $this->get('/robots.txt')->assertOk();

    expect($response->headers->get('content-type'))->toContain('text/plain')
        ->and($response->getContent())->toContain('User-agent: *')
        ->toContain("Disallow: /admin\n")
        ->toContain("Disallow: /account\n")
        ->toContain("Disallow: /orders\n")
        ->toContain("Disallow: /order/\n")
        ->toContain("Disallow: /learn/\n")
        ->toContain("Disallow: /my-courses\n")
        ->toContain("Disallow: /payments/\n")
        ->toContain("Disallow: /auth/\n")
        ->toContain('Sitemap: https://course.bluecore.co.id/sitemap.xml')
        ->and(file_exists(public_path('robots.txt')))->toBeFalse();
});

it('keeps the canonical URL free of query strings', function () {
    $this->get('/courses?q=lele&utm_source=wa')
        ->assertSee('<link rel="canonical" href="'.url('/courses').'">', false)
        ->assertSee('<meta property="og:url" content="'.url('/courses').'">', false);
});

it('uses the course SEO fields with fallbacks', function () {
    App\Support\Settings::set(['site_name' => 'Bluecore Course']);
    Course::factory()->published()->create([
        'slug' => 'lele-seo', 'title' => 'Lele Galon', 'short_description' => 'Ringkas.',
        'seo_title' => 'Belajar Lele Galon dari Nol', 'meta_description' => 'Deskripsi khusus mesin pencari.',
        'meta_keywords' => 'lele, galon', 'og_image_path' => 'seo/lele.webp', 'thumbnail_path' => 'courses/sampul.webp',
    ]);
    Course::factory()->published()->create(['slug' => 'lele-biasa', 'title' => 'Lele Biasa', 'short_description' => 'Deskripsi singkat biasa.', 'thumbnail_path' => 'courses/biasa.webp']);

    $this->get('/courses/lele-seo')
        ->assertSee('<title>Belajar Lele Galon dari Nol</title>', false)
        ->assertSee('<meta property="og:title" content="Belajar Lele Galon dari Nol">', false)
        ->assertSee('<meta name="description" content="Deskripsi khusus mesin pencari.">', false)
        ->assertSee('<meta property="og:image" content="'.Storage::disk('public')->url('seo/lele.webp').'">', false)
        ->assertSee('<meta name="keywords" content="lele, galon">', false);

    $this->get('/courses/lele-biasa')
        ->assertSee('<title>Lele Biasa: Bluecore Course</title>', false)
        ->assertSee('<meta name="description" content="Deskripsi singkat biasa.">', false)
        ->assertSee('<meta property="og:image" content="'.Storage::disk('public')->url('courses/biasa.webp').'">', false)
        ->assertDontSee('<meta name="keywords"', false);
});

it('uses the page SEO fields', function (array $attributes) {
    Page::factory()->create([
        'slug' => 'tentang-kami', 'title' => 'Tentang Kami', 'seo_title' => 'Tentang Bluecore Course',
        'meta_description' => 'Siapa kami.', 'meta_keywords' => 'bluecore', 'og_image_path' => 'seo/tentang.webp', ...$attributes,
    ]);

    $this->get('/tentang-kami')
        ->assertOk()
        ->assertSee('<title>Tentang Bluecore Course</title>', false)
        ->assertSee('<meta name="description" content="Siapa kami.">', false)
        ->assertSee('<meta name="keywords" content="bluecore">', false)
        ->assertSee('<meta property="og:image" content="'.Storage::disk('public')->url('seo/tentang.webp').'">', false);
})->with([
    'ordinary page' => [[]],
    'landing video' => [['youtube_url' => 'https://youtu.be/M7lc1UVf-VE']],
]);

it('uses the static SEO settings on home, catalog and contact', function (string $page, string $url) {
    App\Support\Settings::set([
        "seo_{$page}_title" => 'Judul Khusus '.$page,
        "seo_{$page}_description" => 'Deskripsi khusus '.$page.'.',
        "seo_{$page}_keywords" => 'kata, kunci',
        "seo_{$page}_image" => "seo/{$page}.webp",
    ]);

    $this->get($url)
        ->assertOk()
        ->assertSee('<title>Judul Khusus '.$page.'</title>', false)
        ->assertSee('<meta name="description" content="Deskripsi khusus '.$page.'.">', false)
        ->assertSee('<meta name="keywords" content="kata, kunci">', false)
        ->assertSee('<meta property="og:image" content="'.Storage::disk('public')->url("seo/{$page}.webp").'">', false);
})->with([
    'home' => ['home', '/'],
    'catalog' => ['courses', '/courses'],
    'contact' => ['contact', '/contact'],
]);

it('keeps the old titles when the static SEO settings are empty', function () {
    App\Support\Settings::set(['site_name' => 'Bluecore Course', 'site_description' => 'Deskripsi situs.']);

    $this->get('/')->assertSee('<title>Bluecore Course</title>', false)->assertSee('<meta name="description" content="Deskripsi situs.">', false);
    $this->get('/courses')->assertSee('<title>Kursus: Bluecore Course</title>', false);
    $this->get('/contact')->assertSee('<title>Kontak: Bluecore Course</title>', false)->assertDontSee('<meta name="keywords"', false);
});

it('marks noindex from the SEO checkbox and drops it from the sitemap', function () {
    Course::factory()->published()->create(['slug' => 'tersembunyi', 'noindex' => true]);
    Page::factory()->create(['slug' => 'rahasia', 'noindex' => true]);
    Course::factory()->published()->create(['slug' => 'terbuka']);

    $this->get('/courses/tersembunyi')->assertSee('<meta name="robots" content="noindex">', false);
    $this->get('/rahasia')->assertSee('<meta name="robots" content="noindex">', false);
    $this->get('/courses/terbuka')->assertDontSee('<meta name="robots"', false);

    $sitemap = $this->get('/sitemap.xml')->getContent();
    expect($sitemap)->not->toContain(url('/courses/tersembunyi'))
        ->not->toContain(url('/rahasia'))
        ->toContain(url('/courses/terbuka'));
});

function courseJsonLd(string $html): ?array
{
    if (! preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $match)) {
        return null;
    }

    return json_decode($match[1], true, flags: JSON_THROW_ON_ERROR);
}

it('adds Course structured data to published courses only', function () {
    App\Support\Settings::set(['site_name' => 'Bluecore Course']);
    Course::factory()->published()->create(['slug' => 'lele-galon', 'title' => 'Lele Galon', 'short_description' => 'Mulai dari satu galon.', 'price' => 150000]);
    Course::factory()->create(['slug' => 'draf']);

    $data = courseJsonLd($this->get('/courses/lele-galon')->getContent());

    expect($data)->toMatchArray([
        '@context' => 'https://schema.org',
        '@type' => 'Course',
        'name' => 'Lele Galon',
        'description' => 'Mulai dari satu galon.',
        'url' => url('/courses/lele-galon'),
    ])->and($data['provider'])->toBe(['@type' => 'Organization', 'name' => 'Bluecore Course', 'sameAs' => url('/')])
        ->and($data['offers'])->toMatchArray(['@type' => 'Offer', 'price' => 150000, 'priceCurrency' => 'IDR', 'category' => 'Paid']);

    $draft = $this->actingAs(App\Models\User::factory()->admin()->create())->get('/courses/draf')->assertOk()->getContent();
    expect(courseJsonLd($draft))->toBeNull();
});

it('escapes SEO text in meta tags and structured data', function () {
    $hostile = 'Lele "Galon" </script><b>tebal</b> & co';
    Course::factory()->published()->create(['slug' => 'lele-jahat', 'seo_title' => $hostile, 'meta_description' => $hostile, 'meta_keywords' => $hostile]);

    $html = $this->get('/courses/lele-jahat')->getContent();

    expect($html)->not->toContain('</script><b>')
        ->not->toContain('<b>tebal</b>')
        ->toContain('<meta name="keywords" content="Lele &quot;Galon&quot; &lt;/script&gt;&lt;b&gt;tebal&lt;/b&gt; &amp; co">')
        ->and(courseJsonLd($html)['description'])->toBe($hostile);
});

it('adds site name, locale and twitter card tags on every page', function () {
    App\Support\Settings::set(['site_name' => 'Bluecore Course']);

    $this->get('/')
        ->assertSee('<meta property="og:site_name" content="Bluecore Course">', false)
        ->assertSee('<meta property="og:locale" content="id_ID">', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);
});
