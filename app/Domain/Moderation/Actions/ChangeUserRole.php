<?php

declare(strict_types=1);

namespace App\Domain\Moderation\Actions;

use App\Domain\Identity\Enums\UserRole;
use App\Domain\Identity\Models\User;
use App\Domain\Shared\Audit\Audit;
use App\Domain\Shared\Exceptions\BusinessRule;
use Illuminate\Support\Facades\DB;

final readonly class ChangeUserRole
{
    public function __construct(private Audit $audit) {}

    public function __invoke(User $admin, User $target, UserRole $role): void
    {
        if ($target->is($admin)) {
            throw BusinessRule::because('You cannot change your own role.');
        }

        DB::transaction(function () use ($admin, $target, $role): void {
            $previous = $target->role;
            $target->forceFill(['role' => $role])->save();

            $this->audit->record('user.role_changed', $target, $admin, ['from' => $previous->value, 'to' => $role->value]);
        });
    }
}
