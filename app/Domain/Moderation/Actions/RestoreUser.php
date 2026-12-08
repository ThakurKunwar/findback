<?php

declare(strict_types=1);

namespace App\Domain\Moderation\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Shared\Audit\Audit;
use Illuminate\Support\Facades\DB;

final readonly class RestoreUser
{
    public function __construct(private Audit $audit) {}

    public function __invoke(User $admin, User $target): void
    {
        DB::transaction(function () use ($admin, $target): void {
            $target->forceFill(['suspended_at' => null, 'suspension_reason' => null])->save();

            $this->audit->record('user.restored', $target, $admin);
        });
    }
}
