<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Domain\Identity\Actions\RegisterUser;
use App\Domain\Identity\Data\RegisterData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

final class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request, RegisterUser $register): RedirectResponse
    {

        // THE TRAP SPRINGS
        if ($request->filled('website')) {
            // Pretend it worked. Give the bot a fake success response.
            // The bot thinks it registered successfully and moves on.
            // NO user is created in the database.
            return redirect()->route('home')->with('status', 'Welcome to FindBack!');
        }

        $user = $register(RegisterData::fromValidated($request->validated()));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('verification.notice');
    }
}
