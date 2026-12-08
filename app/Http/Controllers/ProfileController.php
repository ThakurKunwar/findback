<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Identity\Actions\ChangePassword;
use App\Domain\Identity\Actions\UpdateProfile;
use App\Http\Requests\Profile\ChangePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(UpdateProfileRequest $request, UpdateProfile $update): RedirectResponse
    {
        $update(
            $request->user(),
            (string) $request->validated('name'),
            (string) $request->validated('email'),
            $request->validated('phone') !== null ? (string) $request->validated('phone') : null,
        );

        return back()->with('status', 'Profile updated.');
    }

    public function updatePassword(ChangePasswordRequest $request, ChangePassword $change): RedirectResponse
    {
        $change(
            $request->user(),
            (string) $request->validated('current_password'),
            (string) $request->validated('password'),
        );

        return back()->with('status', 'Password changed.');
    }
}
