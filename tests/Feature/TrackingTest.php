<?php

use App\Models\User;
use App\Support\Settings;

it('loads no tracker when no ID is set', function () {
    $html = $this->get('/')->getContent();

    expect($html)->not->toContain('googletagmanager')->not->toContain('fbq(');
});

it('loads GA4 and Meta Pixel with a page view when the IDs are set', function () {
    Settings::set(['ga4_measurement_id' => 'G-ABC123', 'meta_pixel_id' => '1234567890']);

    $this->get('/')
        ->assertSee('https://www.googletagmanager.com/gtag/js?id=G-ABC123', false)
        ->assertSee("gtag('config', 'G-ABC123')", false)
        ->assertSee("fbq('init', '1234567890')", false)
        ->assertSee("fbq('track', 'PageView')", false);
});

it('never loads trackers in the admin panel or for admins', function () {
    Settings::set(['ga4_measurement_id' => 'G-ABC123', 'meta_pixel_id' => '1234567890']);
    $admin = User::factory()->admin()->create();

    expect($this->actingAs($admin)->get('/admin')->getContent())->not->toContain('googletagmanager')->not->toContain('fbq(')
        ->and($this->actingAs($admin)->get('/')->getContent())->not->toContain('googletagmanager')->not->toContain('fbq(');
});

it('sends sign_up and CompleteRegistration once after registering, without personal data', function () {
    Settings::set(['ga4_measurement_id' => 'G-ABC123', 'meta_pixel_id' => '1234567890']);

    $this->post('/register', [
        'name' => 'Sari Lestari', 'phone' => '08123456789', 'email' => 'sari@contoh.id',
        'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
    ])->assertRedirect('/');

    $first = $this->get('/')->getContent();
    $second = $this->get('/')->getContent();

    expect($first)->toContain("gtag('event', 'sign_up', {\"method\":\"email\"})")
        ->toContain("fbq('track', 'CompleteRegistration')")
        ->and($second)->not->toContain('sign_up')->not->toContain('CompleteRegistration');

    preg_match_all('#<script[^>]*>(.*?)</script>#s', $first, $scripts);
    expect(implode("\n", $scripts[1]))->not->toContain('Sari Lestari')->not->toContain('sari@contoh.id')->not->toContain('08123456789');
});

it('keeps trackers off pages whose URL carries a reset token', function () {
    Settings::set(['ga4_measurement_id' => 'G-ABC123', 'meta_pixel_id' => '1234567890']);

    $reset = $this->get('/reset-password/token-rahasia?email=sari@contoh.id')->assertOk()->getContent();

    expect($reset)->not->toContain('googletagmanager')->not->toContain('fbq(');
});

it('keeps the sign_up event until a page with the layout renders, even after redirects', function () {
    Settings::set(['ga4_measurement_id' => 'G-ABC123']);

    $html = $this->followingRedirects()->post('/register', [
        'name' => 'Sari Lestari', 'phone' => '08123456789', 'email' => 'sari@contoh.id',
        'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'next' => '/forgot-password',
    ])->getContent();

    expect($html)->toContain("gtag('event', 'sign_up', {\"method\":\"email\"})")
        ->and($this->get('/')->getContent())->not->toContain('sign_up');
});

it('queues login with the email method after signing in, without a Pixel call', function () {
    Settings::set(['ga4_measurement_id' => 'G-ABC123', 'meta_pixel_id' => '1234567890']);
    App\Models\User::factory()->create(['email' => 'sari@contoh.id']);

    $html = $this->followingRedirects()->post('/login', ['email' => 'sari@contoh.id', 'password' => 'password'])->getContent();

    expect($html)->toContain("gtag('event', 'login', {\"method\":\"email\"})")
        ->not->toContain("fbq('track', 'Login'")
        ->not->toMatch('/^\s*;\s*$/m');
});

it('loads GTM in head and noscript body only when the ID is set', function () {
    $without = $this->get('/')->getContent();
    expect($without)->not->toContain('gtm.js')->not->toContain('ns.html');

    Settings::set(['gtm_container_id' => 'GTM-ABC1234']);
    $html = $this->get('/')->getContent();

    expect($html)->toContain("j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl")
        ->toContain("(window,document,'script','dataLayer','GTM-ABC1234')")
        ->toContain('<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-ABC1234" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>')
        ->and(strpos($html, 'gtm.js'))->toBeLessThan(strpos($html, '</head>'))
        ->and(strpos($html, 'ns.html'))->toBeGreaterThan(strpos($html, '<body'));
});

it('never loads GTM in admin or for admins', function () {
    Settings::set(['gtm_container_id' => 'GTM-ABC1234']);
    $admin = User::factory()->admin()->create();

    expect($this->actingAs($admin)->get('/admin')->getContent())->not->toContain('GTM-ABC1234')
        ->and($this->actingAs($admin)->get('/')->getContent())->not->toContain('GTM-ABC1234');
});

it('pushes sign_up and login to the dataLayer with the method', function () {
    Settings::set(['gtm_container_id' => 'GTM-ABC1234']);

    $signUp = $this->followingRedirects()->post('/register', ['name' => 'Sari Lestari', 'email' => 'sari@contoh.id', 'password' => 'rahasia123'])->getContent();
    auth()->logout();
    $login = $this->followingRedirects()->post('/login', ['email' => 'sari@contoh.id', 'password' => 'rahasia123'])->getContent();

    expect($signUp)->toContain('dataLayer.push({"event":"sign_up","method":"email"})')
        ->and($login)->toContain('dataLayer.push({"event":"login","method":"email"})');
});

it('pushes view_item on a published course page with GA4 ecommerce items', function () {
    Settings::set(['gtm_container_id' => 'GTM-ABC1234', 'ga4_measurement_id' => 'G-ABC123', 'meta_pixel_id' => '1234567890']);
    $course = App\Models\Course::factory()->published()->create(['slug' => 'lele-galon', 'title' => 'Lele Galon', 'price' => 35000]);

    $html = $this->get('/courses/lele-galon')->getContent();

    expect($html)->toContain('dataLayer.push({"ecommerce":null});dataLayer.push({"event":"view_item","ecommerce":{"currency":"IDR","value":35000,"items":[{"item_id":"'.$course->id.'","item_name":"Lele Galon","price":35000,"quantity":1}]}})')
        ->toContain("gtag('event', 'view_item'")
        ->toContain("fbq('track', 'ViewContent', {\"currency\":\"IDR\",\"value\":35000})")
        ->and($this->get('/')->getContent())->not->toContain('view_item');
});

it('skips view_item on a draft course seen by an admin', function () {
    Settings::set(['gtm_container_id' => 'GTM-ABC1234']);
    App\Models\Course::factory()->create(['slug' => 'draf']);

    expect($this->actingAs(User::factory()->admin()->create())->get('/courses/draf')->getContent())->not->toContain('view_item');
});

it('pushes begin_checkout and purchase to the dataLayer with a cleared ecommerce object first', function () {
    Settings::set(['gtm_container_id' => 'GTM-ABC1234']);
    $buyer = User::factory()->create();
    $course = App\Models\Course::factory()->published()->create(['slug' => 'lele-galon', 'title' => 'Lele Galon', 'price' => 150000]);
    $order = App\Models\Order::factory()->for($buyer)->for($course)->create(['status' => App\Enums\OrderStatus::Paid, 'paid_at' => now(), 'subtotal' => 140000, 'amount' => 142500]);

    $checkout = $this->actingAs($buyer)->get('/courses/lele-galon/checkout')->getContent();
    $purchase = $this->actingAs($buyer)->get('/order/'.$order->uuid)->getContent();

    expect($checkout)->toContain('dataLayer.push({"ecommerce":null});dataLayer.push({"event":"begin_checkout","ecommerce":{"currency":"IDR"')
        ->toContain('"items":[{"item_id":"'.$course->id.'","item_name":"Lele Galon","price":150000,"quantity":1}]')
        ->and($purchase)->toContain('dataLayer.push({"ecommerce":null});dataLayer.push({"event":"purchase","ecommerce":{"transaction_id":"'.$order->order_number.'"')
        ->toContain('"value":142500')
        ->toContain('"item_name":"Lele Galon","price":140000,"quantity":1');
});

it('keeps personal data out of the dataLayer', function () {
    Settings::set(['gtm_container_id' => 'GTM-ABC1234']);

    $html = $this->followingRedirects()->post('/register', ['name' => 'Sari Lestari', 'phone' => '08123456789', 'email' => 'sari@contoh.id', 'password' => 'rahasia123'])->getContent();

    preg_match_all('#<script[^>]*>(.*?)</script>#s', $html, $scripts);
    expect(implode("\n", $scripts[1]))->toContain('sign_up')
        ->not->toContain('Sari Lestari')->not->toContain('sari@contoh.id')->not->toContain('08123456789');
});

it('keeps GTM off pages whose URL carries a reset token', function () {
    Settings::set(['gtm_container_id' => 'GTM-ABC1234']);

    $reset = $this->get('/reset-password/token-rahasia?email=sari@contoh.id')->assertOk()->getContent();

    expect($reset)->not->toContain('GTM-ABC1234')->not->toContain('gtm.js')->not->toContain('ns.html');
});
