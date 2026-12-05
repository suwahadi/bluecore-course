<?php

use App\Models\Page;

function lockedLanding(): Page
{
    return Page::factory()->create([
        'title' => 'Lele untuk Pemula',
        'slug' => 'lele-pemula',
        'youtube_url' => 'https://youtu.be/M7lc1UVf-VE',
    ]);
}

function withGoogleCredentials(): void
{
    config(['services.google.client_id' => 'id-klien', 'services.google.client_secret' => 'rahasia-klien']);
}

it('shows the Google button on register, login and both landing tabs with the right next', function () {
    withGoogleCredentials();
    lockedLanding();
    $href = fn (string $next) => 'href="'.e(route('auth.google.redirect', ['next' => $next])).'"';

    $this->get('/register?next=/courses/lele')
        ->assertSee($href('/courses/lele'), false)
        ->assertSeeText('Lanjutkan dengan Google')
        ->assertSeeText('atau');
    $this->get('/login?next=/courses/lele')
        ->assertSee($href('/courses/lele'), false)
        ->assertSeeText('Lanjutkan dengan Google');

    $landing = $this->get('/lele-pemula')->assertOk()->getContent();

    expect(substr_count($landing, $href('/lele-pemula')))->toBe(2);
});

it('links to Google without next when the page has none', function () {
    withGoogleCredentials();

    $this->get('/login')->assertSee('href="'.route('auth.google.redirect').'"', false);
});

it('shows the Google consent line only on the login screens', function () {
    withGoogleCredentials();
    lockedLanding();
    Page::factory()->create(['title' => 'Syarat & Ketentuan', 'slug' => 'terms-and-condition', 'system_key' => 'terms']);

    $this->get('/login')
        ->assertSeeText('Dengan melanjutkan dengan Google, kamu menyetujui')
        ->assertSee('href="'.url('/terms-and-condition').'"', false);
    $this->get('/register')
        ->assertDontSeeText('Dengan melanjutkan dengan Google')
        ->assertSeeText('Dengan mendaftar, kamu menyetujui');

    $landing = $this->get('/lele-pemula')->getContent();
    $loginPanel = substr($landing, strpos($landing, 'id="lead-panel-login"'));
    $registerPanel = substr($landing, strpos($landing, 'id="lead-panel-register"'), strpos($landing, 'id="lead-panel-login"') - strpos($landing, 'id="lead-panel-register"'));

    expect($loginPanel)->toContain('Dengan melanjutkan dengan Google, kamu menyetujui')
        ->and($registerPanel)->not->toContain('Dengan melanjutkan dengan Google');
});

it('renders no Google button without credentials', function () {
    lockedLanding();

    $this->get('/register')->assertDontSeeText('Lanjutkan dengan Google')->assertDontSee('auth-divider', false);
    $this->get('/login')->assertDontSeeText('Lanjutkan dengan Google');
    $this->get('/lele-pemula')->assertDontSeeText('Lanjutkan dengan Google');
});
