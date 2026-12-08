<?php

declare(strict_types=1);

namespace App\Domain\Moderation\Actions;

use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Identity\Models\User;
use App\Domain\Reports\Enums\ReportStatus;
use App\Domain\Shared\Audit\Audit;
use App\Domain\Shared\Exceptions\BusinessRule;
use Illuminate\Support\Facades\DB;

/**
 * Suspends an account: they are signed out everywhere, their live reports are
 * taken down and their open claims are withdrawn. Restoring the account does
 * not bring the reports back; a moderator restores those one by one.
 */
final readonly class SuspendUser
{
    public function __construct(private Audit $audit) {}

    public function __invoke(User $admin, User $target, string $reason): void
    {
        if ($target->is($admin)) {
            throw BusinessRule::because('You cannot suspend your own account.');
        }

        if ($target->isAdmin()) {
            throw BusinessRule::because('Administrators cannot be suspended. Change their role first.');
        }

        DB::transaction(function () use ($admin, $target, $reason): void {
            $target->forceFill(['suspended_at' => now(), 'suspension_reason' => $reason])->save();

            $target->reports()
                ->whereIn('status', [ReportStatus::Open->value, ReportStatus::ClaimInProgress->value])
                ->update(['status' => ReportStatus::Rejected->value, 'closed_at' => now()]);

            $target->claims()
                ->whereIn('status', [ClaimStatus::Pending->value, ClaimStatus::Approved->value])
                ->update(['status' => ClaimStatus::Withdrawn->value, 'handover_code' => null]);

            DB::table('sessions')->where('user_id', $target->id)->delete();

            $this->audit->record('user.suspended', $target, $admin, ['reason' => $reason]);
        });
    }
}
