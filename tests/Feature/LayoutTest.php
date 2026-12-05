<?php

use App\Models\Page;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;

beforeEach(function () {
    View::addLocation(base_path('tests/fixtures/views'));
    Route::middleware('web')->get('/_layout-probe', fn () => view('layout-probe'));
    Route::middleware('web')->get('/_noindex-probe', fn () => view('layout-probe', ['noindex' => true]));
});

it('shows guest links and the brand', function () {
    $this->get('/_layout-probe')
        ->assertOk()
        ->assertSeeText('Bluecore Course')
        ->assertSeeText('Naik Kelas Bersama Bluecore')
        ->assertSeeText('Masuk')
        ->assertSee('href="'.url('/register').'" class="btn btn--brand btn--small">Daftar</a>', false)
        ->assertDontSeeText('Keluar')
        ->assertSee(asset('images/logo.webp'), false);
});

it('shows the account menu for members without the admin link', function () {
    $this->actingAs(User::factory()->create(['name' => 'Budi Santoso', 'email' => 'budi@contoh.id']))
        ->get('/_layout-probe')
        ->assertOk()
        ->assertSeeText('Budi Santoso')
        ->assertSeeText('budi@contoh.id')
        ->assertSeeText('Keluar')
        ->assertSee('href="'.url('/my-courses').'"', false)
        ->assertDontSee('href="'.url('/admin').'"', false);
});

it('shows the admin link to admins', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get('/_layout-probe')
        ->assertSee('href="'.url('/admin').'"', false);
});

it('lists only published footer pages in order', function () {
    Page::factory()->create(['title' => 'Kebijakan Privasi', 'sort_order' => 2]);
    Page::factory()->create(['title' => 'Syarat & Ketentuan', 'sort_order' => 1]);
    Page::factory()->create(['title' => 'Draf Rahasia', 'is_published' => false]);
    Page::factory()->create(['title' => 'Tidak di Footer', 'show_in_footer' => false]);

    $this->get('/_layout-probe')
        ->assertOk()
        ->assertSeeTextInOrder(['Kursus', 'Hubungi Kami', 'Syarat & Ketentuan', 'Kebijakan Privasi'])
        ->assertDontSeeText('Draf Rahasia')
        ->assertDontSeeText('Tidak di Footer');
});

it('refreshes footer pages after a page changes', function () {
    $page = Page::factory()->create(['title' => 'Tentang Kami']);
    $this->get('/_layout-probe')->assertSeeText('Tentang Kami');

    $page->update(['title' => 'Profil Bluecore']);

    $this->get('/_layout-probe')->assertSeeText('Profil Bluecore')->assertDontSeeText('Tentang Kami');
});

it('lists Shopee under social media with its icon', function () {
    Settings::set(['shopee_url' => 'https://s.shopee.co.id/8KY53OpaiL']);

    $html = $this->get('/_layout-probe')
        ->assertOk()
        ->assertSeeInOrder(['Sosial Media', 'Shopee Bluecore'])
        ->assertDontSeeText('Marketplace')
        ->assertDontSee('images/marketplace', false)
        ->getContent();

    expect($html)->toMatch('#<a href="https://s\.shopee\.co\.id/8KY53OpaiL"\s+rel="noopener"\s+target="_blank"\s*>#')
        ->toContain('<span class="sr-only">Shopee: </span>');
});

it('leaves Shopee out when its link is empty', function () {
    Settings::set(['instagram_url' => 'https://instagram.com/bluecore']);

    $this->get('/_layout-probe')
        ->assertOk()
        ->assertSeeText('Sosial Media')
        ->assertDontSeeText('Shopee Bluecore')
        ->assertDontSeeText('Marketplace');
});

it('lists every store after the social networks, in a fixed order', function () {
    Settings::set([
        'tiktokshop_url' => 'https://shop.tiktok.com/bluecore',
        'tokopedia_url' => 'https://tokopedia.com/bluecore',
        'shopee_url' => 'https://s.shopee.co.id/8KY53OpaiL',
        'instagram_url' => 'https://instagram.com/bluecore',
    ]);

    $this->get('/_layout-probe')
        ->assertSeeInOrder(['@bluecore', 'Shopee Bluecore', 'Tokopedia Bluecore', 'TikTok Shop Bluecore']);
});

it('links contact details from settings', function () {
    $this->get('/_layout-probe')
        ->assertOk()
        ->assertSee('https://wa.me/6281818182878?text='.rawurlencode('Halo Bluecore Course, saya ingin bertanya.'), false)
        ->assertSee('mailto:support@bluecore.co.id', false)
        ->assertSeeText('@bluecore.official');
});

it('builds the page title and meta tags', function () {
    $this->get('/_layout-probe')
        ->assertOk()
        ->assertSee('<title>Uji: Bluecore Course</title>', false)
        ->assertSee('<meta name="description" content="Deskripsi halaman uji">', false)
        ->assertSee('<meta property="og:title" content="Uji: Bluecore Course">', false)
        ->assertSee('<link rel="canonical" href="'.url('/_layout-probe').'">', false)
        ->assertDontSee('noindex', false);
});

it('adds noindex when asked', function () {
    $this->get('/_noindex-probe')->assertOk()->assertSee('<meta name="robots" content="noindex">', false);
});

it('starts the page with a skip link to the main content', function () {
    $html = $this->get('/_layout-probe')->assertOk()->getContent();

    expect($html)->toMatch('/<body>\s*<a class="skip-link" href="#main">Langsung ke konten<\/a>/');
});

it('injects toasts after load so screen readers announce them', function () {
    $html = $this->withSession(['status' => 'Data berhasil disimpan.'])->get('/_layout-probe')->getContent();

    expect($html)->toContain('Data berhasil disimpan.')
        ->and($html)->not->toContain('<span>Data berhasil disimpan.</span>')
        ->and($html)->toContain('x-text="message.text"');
});

it('returns focus to the account button when its menu closes with Escape', function () {
    $this->actingAs(User::factory()->create())->get('/_layout-probe')->assertSee('x-ref="toggle"', false)->assertSee('$refs.toggle.focus()', false);
});

it('shows the WhatsApp number in the WhatsApp row, not the phone number', function () {
    Settings::set(['whatsapp' => '6281211112222', 'phone' => '0215550000']);

    $this->get('/')->assertSee('href="https://wa.me/6281211112222?text='.rawurlencode('Halo Bluecore Course, saya ingin bertanya.').'"', false)->assertSeeText('0812-1111-2222')->assertDontSeeText('0215550000');
});

it('shows social handles without query strings or fragments', function () {
    Settings::set(['instagram_url' => 'https://www.instagram.com/bluecore.official/?igsh=abc123#bio']);

    $this->get('/')->assertSeeText('@bluecore.official')->assertDontSeeText('igsh');
});

it('keeps the footer headings in order after the page heading', function () {
    $html = $this->get('/')->getContent();

    expect($html)->toContain('<h2 class="site-footer__title">Navigasi</h2>')->not->toContain('<h4');
});

it('lists social accounts in their own footer column after the contact column', function () {
    Settings::set([
        'instagram_url' => 'https://instagram.com/bluecore.official',
        'youtube_url' => 'https://youtube.com/@BlueCore.official',
        'tiktok_url' => 'https://tiktok.com/@bluecore.id',
    ]);

    $html = $this->get('/')->assertOk()->getContent();
    $contact = substr($html, strpos($html, 'Kontak</h2>'), strpos($html, 'Sosial Media</h2>') - strpos($html, 'Kontak</h2>'));

    expect($html)->toContain('<h2 class="site-footer__title">Sosial Media</h2>')
        ->and($contact)->toContain('wa.me')->not->toContain('instagram.com')
        ->and(substr($html, strpos($html, 'Sosial Media</h2>')))->toContain('instagram.com/bluecore.official')->toContain('@BlueCore.official')->toContain('@bluecore.id');
});

it('drops the social column when no social links are set', function () {
    Settings::set(['instagram_url' => null, 'youtube_url' => null, 'tiktok_url' => null]);

    $this->get('/')->assertOk()->assertDontSeeText('Sosial Media')->assertSee('<h2 class="site-footer__title">Kontak</h2>', false);
});

it('ships a real favicon and an apple touch icon', function () {
    $this->get('/_layout-probe')
        ->assertOk()
        ->assertSee('<link rel="icon" href="'.asset('favicon.ico').'" sizes="any">', false)
        ->assertSee('<link rel="apple-touch-icon" href="'.asset('apple-touch-icon.png').'">', false);

    expect(filesize(public_path('favicon.ico')))->toBeGreaterThan(0)
        ->and(getimagesize(public_path('apple-touch-icon.png'))[0])->toBe(180);
});

it('sends guests to the free video from the header instead of the sign-up button', function () {
    $landing = Page::factory()->create(['slug' => 'lele-pemula', 'youtube_url' => 'https://youtu.be/M7lc1UVf-VE', 'show_in_footer' => false]);
    Settings::set(['free_video_page_id' => $landing->id]);

    $this->get('/_layout-probe')
        ->assertOk()
        ->assertSee('<a href="'.url('/lele-pemula').'" class="btn btn--brand btn--small">TONTON VIDEO GRATIS</a>', false)
        ->assertDontSee('class="btn btn--brand btn--small">Daftar</a>', false);

    $this->actingAs(User::factory()->create())->get('/_layout-probe')->assertDontSeeText('TONTON VIDEO GRATIS')->assertSee('>Kursus Saya</a>', false);
});

it('adds the about page to the menu only once it is published', function () {
    $about = Page::factory()->create(['system_key' => 'about', 'title' => 'Tentang Bluecore', 'slug' => 'tentang-bluecore', 'is_published' => false, 'show_in_footer' => false]);

    $this->get('/_layout-probe')->assertDontSee('href="'.url('/tentang-bluecore').'"', false);

    $about->update(['is_published' => true]);

    $this->get('/_layout-probe')
        ->assertSeeInOrder(['>Kursus</a>', 'href="'.url('/tentang-bluecore').'"'], false)
        ->assertSeeText('Tentang Bluecore');
});

it('closes the footer with the tagline, disclaimer and company copyright but keeps the site description for meta only', function () {
    Settings::set([
        'site_slogan' => 'Naik Kelas Bersama Bluecore',
        'site_description' => 'Belajar budidaya lebih terarah.',
        'footer_disclaimer' => 'Hasil budidaya setiap peserta dapat berbeda.',
        'company_name' => 'PT Bluecore Akuakultur Indonesia',
    ]);

    $footer = strstr($this->get('/_layout-probe')->assertOk()->getContent(), '<footer');

    expect($footer)->toContain('<p class="site-footer__tagline">Naik Kelas Bersama Bluecore</p>')
        ->not->toContain('Belajar budidaya lebih terarah.')
        ->toContain('<p class="site-footer__disclaimer">Hasil budidaya setiap peserta dapat berbeda.</p>')
        ->toContain('<p class="site-footer__bottom">Copyright &copy; '.now()->year.' PT Bluecore Akuakultur Indonesia. Hak cipta dilindungi.</p>')->not->toContain('Duitku');
});

it('falls back to the site name in the copyright without a company name and shows no disclaimer by default', function () {
    Settings::set(['company_name' => null]);

    $footer = strstr($this->get('/_layout-probe')->getContent(), '<footer');

    expect($footer)->toContain('<p class="site-footer__bottom">Copyright &copy; '.now()->year.' Bluecore Course. Hak cipta dilindungi.</p>')
        ->not->toContain('site-footer__disclaimer');
});

it('orders the footer navigation like the copy brief', function () {
    Page::factory()->create(['title' => 'Syarat & Ketentuan', 'system_key' => 'terms', 'sort_order' => 4]);
    Page::factory()->create(['title' => 'Kebijakan Privasi', 'system_key' => 'privacy', 'sort_order' => 3]);
    Page::factory()->create(['title' => 'FAQ', 'slug' => 'faq', 'system_key' => 'faq', 'sort_order' => 2]);
    Page::factory()->create(['title' => 'Tentang Bluecore', 'slug' => 'about', 'system_key' => 'about', 'sort_order' => 1]);

    $footer = strstr($this->get('/_layout-probe')->assertOk()->getContent(), '<footer');

    expect($footer)->toContain('<h2 class="site-footer__title">Navigasi</h2>')
        ->toMatch('#Tentang Bluecore</a>.*>Kursus</a>.*>FAQ</a>.*>Hubungi Kami</a>.*>Kebijakan Privasi</a>.*>Syarat &amp; Ketentuan</a>#s')
        ->toContain('href="'.url('/about').'"');
});

it('leaves Beranda out of the menu because the logo already links home', function () {
    $html = $this->get('/_layout-probe')->assertOk()->getContent();
    $header = substr($html, strpos($html, '<header'), strpos($html, '</header>') - strpos($html, '<header'));

    expect($header)->not->toContain('>Beranda</a>')
        ->toContain('<a class="brand" href="'.url('/').'"');
});
