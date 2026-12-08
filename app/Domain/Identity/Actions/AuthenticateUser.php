<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Signs a user in, with a per-email-and-IP attempt limit so one address
 * cannot be brute-forced from one place.
 */
final class AuthenticateUser
{
    private const MAX_ATTEMPTS = 5;

    public function __invoke(Request $request, string $email, string $password, bool $remember): void
    {
        $key = $this->throttleKey($request, $email);

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'email' => __('auth.throttle', ['seconds' => $seconds, 'minutes' => (int) ceil($seconds / 60)]),
            ]);
        }

        if (! Auth::attempt(['email' => Str::lower($email), 'password' => $password], $remember)) {
            RateLimiter::hit($key);

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        if (($user = Auth::user())?->isSuspended()) {
            Auth::logout();

            $reason = $user->suspension_reason ?? 'Violation of community guidelines.';

            throw ValidationException::withMessages([
                'email' => "This account is suspended. Reason: {$reason}"
            ]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
    }

    private function throttleKey(Request $request, string $email): string
    {
        return Str::transliterate(Str::lower($email) . '|' . $request->ip());
    }
}
