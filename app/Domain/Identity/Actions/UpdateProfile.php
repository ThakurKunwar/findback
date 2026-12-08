<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Shared\Audit\Audit;
use App\Domain\Shared\Exceptions\BusinessRule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class UpdateProfile
{
    public function __construct(private Audit $audit) {}

    public function __invoke(User $user, string $name, string $email, ?string $phone): User
    {
        $email = Str::lower(trim($email));
        $emailChanged = $email !== $user->email;

        // Defense in depth: FormRequest covers the HTTP path, this covers
        // everything else (tinker, API, future admin tools).
        if ($emailChanged && $user->email_changed_at !== null) {
            $cooldownDays = config()->integer('findback.identity.email_cooldown_days');
            $daysSince = (int) $user->email_changed_at->diffInDays(now());

            if ($daysSince < $cooldownDays) {
                throw BusinessRule::because(
                    "You can only change your email once every {$cooldownDays} days.",
                );
            }
        }

        DB::transaction(function () use ($user, $name, $email, $phone, $emailChanged): void {
            $user->fill(['name' => $name, 'email' => $email, 'phone' => $phone]);

            if ($emailChanged) {
                $user->email_verified_at = null;
                $user->email_changed_at = now();
            }

            $user->save();

            $this->audit->record('user.profile_updated', $user, $user, [
                'email_changed' => $emailChanged,
            ]);
        });

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        return $user;
    }
}
