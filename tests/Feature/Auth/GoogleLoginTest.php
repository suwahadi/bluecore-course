<?php

use App\Enums\SignupSource;
use App\Models\Page;
use App\Models\User;
use App\Support\PersonName;
use App\Support\Settings;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;

beforeEach(function () {
    config(['services.google.client_id' => 'id-klien', 'services.google.client_secret' => 'rahasia-klien']);
});

function googleUser(array $overrides = [], mixed $verified = true): SocialiteUser
{
    return (new SocialiteUser)
        ->map(array_merge(['id' => 'google-123', 'name' => 'Sari Lestari', 'email' => 'sari@contoh.id'], $overrides))
        ->setRaw(['email_verified' => $verified]);
}

function fakeGoogle(SocialiteUser $user): void
{
    Socialite::shouldReceive('driver->user')->andReturn($user);
}

it('redirects to Google and remembers a safe next path', function () {
    $response = $this->get('/auth/google/redirect?next=/free-video');

    expect(parse_url($response->headers->get('Location'), PHP_URL_HOST))->toBe('accounts.google.com');
    $response->assertSessionHas('auth.google.next', '/free-video');

    $this->get('/auth/google/redirect?next=//evil.com')->assertSessionMissing('auth.google.next');
});

it('creates a verified user without phone or password from a new Google account', function () {
    Page::factory()->create(['slug' => 'free-video', 'youtube_url' => 'https://youtu.be/M7lc1UVf-VE']);
    fakeGoogle(googleUser());

    $response = $this->withSession(['auth.google.next' => '/free-video'])->get('/auth/google/callback')
        ->assertRedirect('/free-video')
        ->assertCookie(Auth::guard()->getRecallerName());

    $user = User::sole();
    expect($user)->google_id->toBe('google-123')->email->toBe('sari@contoh.id')->name->toBe('Sari Lestari')
        ->phone->toBeNull()->password->toBeNull()
        ->signup_source->toBe(SignupSource::FreeVideo)->signup_landing->toBe('/free-video')
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->hasPassword())->toBeFalse();
    $this->assertAuthenticatedAs($user);
    $response->assertSessionMissing('auth.google.next');
});

it('links Google to an existing account with the same email without touching its password', function () {
    $user = User::factory()->unverified()->create(['email' => 'sari@contoh.id', 'password' => Hash::make('rahasia123')]);
    fakeGoogle(googleUser(['email' => ' Sari@Contoh.ID ']));

    $this->get('/auth/google/callback')->assertRedirect('/');

    expect(User::count())->toBe(1)
        ->and($user->fresh()->google_id)->toBe('google-123')
        ->and($user->fresh()->email_verified_at)->not->toBeNull()
        ->and(Hash::check('rahasia123', $user->fresh()->password))->toBeTrue();
    $this->assertAuthenticatedAs($user);
});

it('finds a linked user by Google id even after the email changed', function () {
    $user = User::factory()->create(['email' => 'lama@contoh.id']);
    $user->forceFill(['google_id' => 'google-123'])->save();
    fakeGoogle(googleUser(['email' => 'baru@contoh.id']));

    $this->get('/auth/google/callback')->assertRedirect('/');

    expect(User::count())->toBe(1);
    $this->assertAuthenticatedAs($user);
});

it('builds a valid name when Google sends none or an unusable one', function (?string $name) {
    fakeGoogle(googleUser(['name' => $name]));

    $this->get('/auth/google/callback');

    $stored = User::sole()->name;
    expect(Validator::make(['name' => $stored], ['name' => PersonName::rules()])->passes())->toBeTrue()
        ->and($stored)->not->toContain("\u{200B}");
})->with([
    'missing' => [null],
    'empty' => [''],
    'one letter' => ['A'],
    'zero width space' => ["Sari\u{200B}"],
    'two lines' => ["Sari\nLestari"],
    'too long' => [str_repeat('Panjang ', 20)],
]);

it('rejects an email Google has not verified', function (mixed $verified) {
    fakeGoogle(googleUser(verified: $verified));

    $this->get('/auth/google/callback')
        ->assertRedirect('/login')
        ->assertSessionHas('error', 'Gagal masuk dengan Google. Coba lagi.');

    expect(User::count())->toBe(0);
    $this->assertGuest();
})->with(['false' => [false], 'missing' => [null], 'text' => ['no']]);

it('returns to login with the next path when Google fails', function () {
    Socialite::shouldReceive('driver->user')->andThrow(new InvalidStateException);

    $this->withSession(['auth.google.next' => '/free-video'])->get('/auth/google/callback')
        ->assertRedirect('/login?next=%2Ffree-video')
        ->assertSessionHas('error', 'Gagal masuk dengan Google. Coba lagi.');

    $this->assertGuest();
});

it('hides Google login when credentials are missing', function () {
    config(['services.google.client_id' => null]);

    $this->get('/auth/google/redirect')->assertNotFound();
    $this->get('/auth/google/callback')->assertNotFound();
});

it('queues sign_up for new and login for returning Google users', function () {
    Settings::set(['ga4_measurement_id' => 'G-ABC123']);
    fakeGoogle(googleUser());

    $first = $this->followingRedirects()->get('/auth/google/callback')->getContent();
    Auth::logout();
    $second = $this->followingRedirects()->get('/auth/google/callback')->getContent();

    expect($first)->toContain("gtag('event', 'sign_up', {\"method\":\"google\"})")
        ->and($second)->toContain("gtag('event', 'login', {\"method\":\"google\"})")
        ->not->toContain("'sign_up'");
});

it('never logs in a password-less account with a password', function (string $password, array $errors) {
    $user = User::factory()->create(['email' => 'sari@contoh.id']);
    $user->forceFill(['password' => null, 'google_id' => 'google-123'])->save();

    $this->post('/login', ['email' => 'sari@contoh.id', 'password' => $password])
        ->assertSessionHasErrors($errors);

    $this->assertGuest();
})->with([
    'typed' => ['rahasia123', ['email' => 'Email atau kata sandi salah.']],
    'blank' => ['', ['password' => 'Kata sandi wajib diisi.']],
]);

it('throttles and guards both Google routes', function (string $name) {
    expect(Illuminate\Support\Facades\Route::getRoutes()->getByName($name)?->gatherMiddleware())
        ->toContain('guest')->toContain('throttle:10,1,google-auth');
})->with(['auth.google.redirect', 'auth.google.callback']);

it('does not mark a changed email as verified when signing in through a linked Google account', function () {
    $user = User::factory()->unverified()->create(['email' => 'alamat-baru@contoh.id', 'google_id' => 'google-123', 'password' => null]);
    fakeGoogle(googleUser(['email' => 'sari@gmail.com']));

    $this->get('/auth/google/callback')->assertRedirect();

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->email_verified_at)->toBeNull()
        ->and($user->fresh()->email)->toBe('alamat-baru@contoh.id');
});

it('still marks the email verified when the linked Google account proves the same address', function () {
    $user = User::factory()->unverified()->create(['email' => 'sari@contoh.id', 'google_id' => 'google-123', 'password' => null]);
    fakeGoogle(googleUser(['email' => 'Sari@Contoh.id']));

    $this->get('/auth/google/callback')->assertRedirect();

    expect($user->fresh()->email_verified_at)->not->toBeNull();
});
