<?php

use App\Models\Page;
use Database\Seeders\LegalPages;
use Database\Seeders\PageSeeder;

it('creates the two system pages with the appendix drafts', function () {
    $this->seed(PageSeeder::class);

    $terms = Page::systemPage('terms');
    $privacy = Page::systemPage('privacy');

    expect($terms)->title->toBe('Syarat & Ketentuan')->slug->toBe('terms-and-condition')
        ->is_published->toBeTrue()->show_in_footer->toBeTrue()->sort_order->toBe(4)
        ->and($terms->content)->toBe(LegalPages::TERMS)->toStartWith('Berlaku sejak: [tanggal situs live]')
        ->and($privacy)->title->toBe('Kebijakan Privasi')->slug->toBe('privacy-policy')->sort_order->toBe(3)
        ->and($privacy->content)->toContain('## Kontak');
});

it('never overwrites pages the admin already changed', function () {
    $this->seed(PageSeeder::class);
    Page::systemPage('terms')->update(['title' => 'Syarat Layanan', 'content' => 'Isi baru.']);

    $this->seed(PageSeeder::class);

    expect(Page::query()->count())->toBe(4)
        ->and(Page::systemPage('terms'))->title->toBe('Syarat Layanan')->content->toBe('Isi baru.');
});

it('runs from the default database seeder', function () {
    $this->seed();

    expect(Page::systemPage('privacy'))->not->toBeNull();
});

it('adds a published FAQ without a guarantee question and an about page kept as draft', function () {
    $this->seed(PageSeeder::class);

    $faq = Page::systemPage('faq');
    $about = Page::systemPage('about');

    expect($faq)->title->toBe('FAQ')->slug->toBe('faq')->is_published->toBeTrue()->show_in_footer->toBeTrue()
        ->and($faq->faqItems())->toHaveCount(14)
        ->and(collect($faq->faqItems())->pluck('question')->all())->toContain('Apa itu budikdamber?', 'Panen lele berapa bulan?', 'Apa bedanya ternak lele di galon dan kolam lele?')
        ->and($faq->content)->not->toContain('garansi')->not->toContain('refund')
        ->and($faq->faqItems()[0]['question'])->toBe('Apakah kursus ini cocok untuk pemula?')
        ->and($faq->content)->not->toContain('KONFIRMASI')
        ->and($about)->title->toBe('Tentang Bluecore')->slug->toBe('about')->is_published->toBeFalse()->show_in_footer->toBeTrue()
        ->and(substr_count($about->content, "\n\n"))->toBe(2)
        ->and($about->content)->toStartWith('Lorem ipsum dolor sit amet');
});

it('keeps the about page off the site until it is published', function () {
    $this->seed(PageSeeder::class);

    $this->get('/about')->assertNotFound();
    $this->get('/faq')->assertOk()->assertDontSee('href="'.url('/about').'"', false);
});

it('states that every purchase is final without a refund exception', function () {
    $this->seed(PageSeeder::class);

    expect(Page::systemPage('terms')->content)
        ->toContain("## Pengembalian dana\n\nSemua pembelian bersifat final dan dana tidak dapat dikembalikan.\n")
        ->not->toContain('Pengecualian')
        ->not->toContain('7 hari sejak kamu melaporkannya');
});

it('describes Google sign in and Tag Manager in the seeded privacy policy, without email verification', function () {
    expect(Database\Seeders\LegalPages::PRIVACY)
        ->not->toContain('verifikasi email')
        ->toContain('nomor telepon jika kamu mengisinya')
        ->toContain('- Data dari Google, jika kamu masuk atau mendaftar dengan Google:')
        ->toContain('- Memungkinkan kamu masuk dengan akun Google.')
        ->toContain('- Google, untuk masuk dan mendaftar dengan akun Google, jika kamu memilih cara itu.')
        ->toContain('- Google Tag Manager, Google Analytics, dan Meta Pixel,')
        ->toContain('- Google Analytics, Meta Pixel, dan alat ukur lain yang dimuat lewat Google Tag Manager')
        ->toContain('- Mencabut akses Bluecore Course dari akun Google-mu kapan saja');
});

it('keeps no translations for the removed email verification', function () {
    $lines = json_decode(file_get_contents(lang_path('id.json')), true, flags: JSON_THROW_ON_ERROR);

    expect($lines)->not->toHaveKeys(['Verify Email Address', 'Verify your email address', 'verification-link-sent', 'Please click the button below to verify your email address.']);
});
