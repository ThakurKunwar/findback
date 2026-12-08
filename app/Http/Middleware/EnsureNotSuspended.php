<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Signs out an account the moment it is suspended, on its very next request. */
final class EnsureNotSuspended
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->isSuspended()) {
            $reason = $user->suspension_reason ?? 'Violation of community guidelines.';

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            // Send them to the dedicated page, passing the reason in the session
            return redirect()->route('suspended')->with('reason', $reason);
        }

        return $next($request);
    }
}
