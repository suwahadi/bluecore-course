<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Support\PersonName;
use App\Support\SignupOrigin;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as GoogleUser;

class GoogleAuthService
{
    public function resolve(GoogleUser $googleUser, ?string $next): array
    {
        $googleId = trim((string) $googleUser->getId());
        $email = Str::lower(trim((string) $googleUser->getEmail()));
        $raw = method_exists($googleUser, 'getRaw') ? $googleUser->getRaw() : [];

        if ($googleId === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || ($raw['email_verified'] ?? null) !== true) {
            throw new GoogleAuthFailed('Google did not confirm this email address.');
        }

        return DB::transaction(function () use ($googleUser, $googleId, $email, $next) {
            $user = User::query()->where('google_id', $googleId)->first()
                ?? User::query()->where('email', $email)->first();

            if ($user !== null) {
                $googleProvesEmail = Str::lower((string) $user->email) === $email;

                $user->forceFill([
                    'google_id' => $googleId,
                    'email_verified_at' => $user->email_verified_at ?? ($googleProvesEmail ? now() : null),
                ])->save();

                return [$user, false];
            }

            [$source, $landing] = SignupOrigin::fromNext($next);

            $user = User::create([
                'name' => PersonName::fromExternal($googleUser->getName(), $email),
                'email' => $email,
                'signup_source' => $source,
                'signup_landing' => $landing,
            ]);
            $user->forceFill(['google_id' => $googleId, 'email_verified_at' => now()])->save();

            return [$user, true];
        });
    }
}
