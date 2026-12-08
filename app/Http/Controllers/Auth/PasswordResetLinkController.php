<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Domain\Identity\Actions\SendPasswordResetLink;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request, SendPasswordResetLink $send): RedirectResponse
    {
        $validated = $request->validate(['email' => ['required', 'string', 'email']]);

        $send($validated['email']);

        // Same answer whether or not the address has an account.
        return back()->with('status', 'If that address has an account, a reset link is on its way.');
    }
}
