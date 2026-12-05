<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\GoogleAuthFailed;
use App\Services\Auth\GoogleAuthService;
use App\Support\GoogleLogin;
use App\Support\NextPath;
use App\Support\Tracking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as BaseRedirectResponse;
use Throwable;

class GoogleController extends Controller
{
    public const NEXT_SESSION_KEY = 'auth.google.next';

    private const FAILED_MESSAGE = 'Gagal masuk dengan Google. Coba lagi.';

    public function redirect(Request $request): BaseRedirectResponse
    {
        abort_unless(GoogleLogin::enabled(), 404);

        $next = NextPath::sanitize($request->query('next'));

        if ($next === null) {
            $request->session()->forget(self::NEXT_SESSION_KEY);
        } else {
            $request->session()->put(self::NEXT_SESSION_KEY, $next);
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request, GoogleAuthService $service): RedirectResponse
    {
        abort_unless(GoogleLogin::enabled(), 404);

        $next = NextPath::sanitize($request->session()->pull(self::NEXT_SESSION_KEY));

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $exception) {
            Log::info('Google sign in did not complete', ['reason' => $exception::class]);

            return $this->backToLogin($next);
        }

        try {
            [$user, $created] = $service->resolve($googleUser, $next);
        } catch (GoogleAuthFailed) {
            return $this->backToLogin($next);
        }

        Auth::login($user, true);
        $request->session()->regenerate();
        Tracking::push($created ? 'sign_up' : 'login', ['method' => 'google']);

        if ($next !== null) {
            $request->session()->forget('url.intended');

            return redirect()->to($next);
        }

        return redirect()->intended($user->isAdmin() ? '/admin' : '/');
    }

    private function backToLogin(?string $next): RedirectResponse
    {
        return redirect()->to('/login'.($next === null ? '' : '?next='.urlencode($next)))
            ->with('error', self::FAILED_MESSAGE);
    }
}
