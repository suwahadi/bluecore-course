<?php

use App\Enums\SignupSource;
use App\Models\Page;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Event;

function registrationInput(array $overrides = []): array
{
    return array_merge([
        'name' => 'Budi Santoso',
        'phone' => '+62 812-3456-789',
        'email' => 'budi@contoh.id',
        'password' => 'rahasia123',
    ], $overrides);
}

it('registers a user, cleans the phone, logs in and fires the registered event', function () {
    Event::fake([Registered::class]);

    $this->post('/register', registrationInput(['role' => 'admin', 'next' => '/courses/lele/checkout']))
        ->assertRedirect('/courses/lele/checkout');

    $user = User::firstWhere('email', 'budi@contoh.id');

    expect($user->phone)->toBe('+628123456789')
        ->and($user->isAdmin())->toBeFalse()
        ->and($user->signup_source)->toBe(SignupSource::Course)
        ->and($user->email_verified_at)->toBeNull();
    $this->assertAuthenticatedAs($user);
    Event::assertDispatched(Registered::class);
});

it('derives the signup source and landing page from next', function (?string $next, SignupSource $source, ?string $landing) {
    Page::factory()->create(['slug' => 'lele-pemula', 'youtube_url' => 'https://youtu.be/M7lc1UVf-VE']);
    Page::factory()->create(['slug' => 'tentang-kami']);

    $this->post('/register', registrationInput(['next' => $next]));

    $user = User::firstWhere('email', 'budi@contoh.id');
    expect($user->signup_source)->toBe($source)->and($user->signup_landing)->toBe($landing);
})->with([
    'landing page' => ['/lele-pemula', SignupSource::FreeVideo, '/lele-pemula'],
    'landing with tracking query' => ['/lele-pemula?utm_source=ig', SignupSource::FreeVideo, '/lele-pemula'],
    'page without video' => ['/tentang-kami', SignupSource::Direct, null],
    'course page' => ['/courses/lele', SignupSource::Course, null],
    'orders' => ['/orders', SignupSource::Direct, null],
    'outside url' => ['https://evil.com/lele-pemula', SignupSource::Direct, null],
    'protocol relative' => ['//evil.com/courses/x', SignupSource::Direct, null],
    'missing' => [null, SignupSource::Direct, null],
]);

it('ignores an outside next and lands on the home page', function () {
    $this->post('/register', registrationInput(['next' => '//evil.com']))->assertRedirect('/');
});

it('shows the Indonesian validation messages', function () {
    $this->post('/register', ['phone' => '0712', 'email' => 'salah', 'password' => 'pendek'])
        ->assertSessionHasErrors([
            'name' => 'Nama wajib diisi.',
            'phone' => 'Nomor telepon belum benar. Gunakan format 08xx atau 628xx.',
            'email' => 'Format email belum benar, contoh nama@domain.com.',
            'password' => 'Kata sandi minimal 8 karakter.',
        ]);
});

it('rejects a taken email', function () {
    User::factory()->create(['email' => 'budi@contoh.id']);

    $this->post('/register', registrationInput())
        ->assertSessionHasErrors(['email' => 'Email sudah terdaftar. Masuk dengan email itu.']);
});

it('treats the email case-insensitively', function () {
    User::factory()->create(['email' => 'budi@contoh.id']);

    $this->post('/register', registrationInput(['email' => 'BUDI@contoh.id']))
        ->assertSessionHasErrors(['email' => 'Email sudah terdaftar. Masuk dengan email itu.']);
});

it('renders the two-column form with helper texts and consent links', function () {
    Page::factory()->create(['title' => 'Syarat & Ketentuan', 'slug' => 'terms-and-condition', 'system_key' => 'terms']);
    Page::factory()->create(['title' => 'Kebijakan Privasi', 'slug' => 'privacy-policy', 'system_key' => 'privacy', 'is_published' => false]);

    $this->get('/register?next=/free-video')
        ->assertOk()
        ->assertSeeText('Buat akun')
        ->assertSee('class="form-grid form-grid--2"', false)
        ->assertDontSeeText('Format 08xx atau 628xx.')
        ->assertDontSeeText('Minimal 8 karakter.')
        ->assertSee('href="'.url('/terms-and-condition').'"', false)
        ->assertDontSee('href="'.url('/privacy-policy').'"', false)
        ->assertSeeText('Kebijakan Privasi')
        ->assertSee('name="next" value="/free-video"', false)
        ->assertSee('href="'.url('/login').'?next=%2Ffree-video"', false);
});

it('drops an outside next from the form', function () {
    $this->get('/register?next=https://evil.com')->assertOk()->assertDontSee('evil.com', false);
});

it('sends signed-in users away from the register page', function () {
    $this->actingAs(User::factory()->create())->get('/register')->assertRedirect();
});

it('survives array values where strings are expected', function () {
    $this->get('/register?next[]=x')->assertOk();
    $this->get('/login?next[]=x')->assertOk();

    $this->post('/register', ['name' => 'Budi', 'phone' => ['x'], 'email' => ['x'], 'password' => 'rahasia123', 'next' => ['x']])
        ->assertSessionHasErrors(['email']);

    User::factory()->create(['email' => 'ada@contoh.id']);
    $this->post('/login', ['email' => 'ada@contoh.id', 'password' => 'password', 'next' => ['x']])->assertRedirect('/');
});

it('accepts 628 numbers on sign up', function () {
    $this->post('/register', registrationInput(['phone' => '628123456789']))->assertSessionHasNoErrors();

    expect(User::firstWhere('email', 'budi@contoh.id')->phone)->toBe('628123456789');
});

it('registers without a password confirmation', function () {
    $this->post('/register', registrationInput())->assertSessionHasNoErrors()->assertRedirect('/');

    expect(User::firstWhere('email', 'budi@contoh.id'))->not->toBeNull();
});

it('registers without a phone number and stores null', function (?string $phone) {
    $this->post('/register', registrationInput(['phone' => $phone]))->assertSessionHasNoErrors()->assertRedirect('/');

    expect(User::firstWhere('email', 'budi@contoh.id')->phone)->toBeNull();
})->with(['empty' => [''], 'spaces' => ['   '], 'missing' => [null]]);

it('still rejects a malformed phone number', function () {
    $this->post('/register', registrationInput(['phone' => '12345']))
        ->assertSessionHasErrors(['phone' => 'Nomor telepon belum benar. Gunakan format 08xx atau 628xx.']);
});

it('shows the register fields in the new order', function () {
    $this->get('/register')
        ->assertOk()
        ->assertSeeInOrder(['Nama', 'Nomor telepon (opsional)', 'Email', 'Kata sandi'])
        ->assertDontSee('Ulangi kata sandi')
        ->assertDontSee('name="password_confirmation"', false);
});
