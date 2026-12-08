<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Sends the link if the address exists and says nothing either way, so the
 * form cannot be used to discover which emails have accounts.
 */
final class SendPasswordResetLink
{
    public function __invoke(string $email): void
    {
        Password::sendResetLink(['email' => Str::lower(trim($email))]);
    }
}
