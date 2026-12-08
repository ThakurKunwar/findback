<?php

declare(strict_types=1);

namespace App\Domain\Claims\Actions;

use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Claims\Events\HandoverCompleted;
use App\Domain\Claims\Models\Claim;
use App\Domain\Identity\Models\User;
use App\Domain\Reports\Enums\ReportStatus;
use App\Domain\Reports\Models\Report;
use App\Domain\Shared\Audit\Audit;
use App\Domain\Shared\Exceptions\BusinessRule;
use Illuminate\Support\Facades\DB;

/**
 * The finder types the code the claimant shows in person. A correct code
 * proves the claimant is standing there and closes the whole case.
 *
 * Wrong attempts are counted outside the transaction so the count survives the
 * exception, and the claim locks after a few misses.
 */
final readonly class CompleteHandover
{
    public function __construct(private Audit $audit) {}

    public function __invoke(User $finder, Claim $claim, string $code): Claim
    {
        $claim = Claim::query()->whereKey($claim->id)->firstOrFail();

        if ($claim->status !== ClaimStatus::Approved || $claim->handover_code === null) {
            throw BusinessRule::because('This claim is not waiting for a handover.');
        }

        if ($claim->handover_attempts >= config()->integer('findback.claims.max_handover_attempts')) {
            throw BusinessRule::because('Too many wrong codes. Please contact support before handing the item over.', 429);
        }

        if (! hash_equals($claim->handover_code, trim($code))) {
            $claim->increment('handover_attempts');

            throw BusinessRule::because('That code is not correct. Ask the claimant to show it again.');
        }

        return DB::transaction(function () use ($finder, $claim): Claim {
            $report = Report::query()->whereKey($claim->report_id)->lockForUpdate()->firstOrFail();

            $report->status->assertCanTransitionTo(ReportStatus::Resolved);

            $claim->forceFill(['status' => ClaimStatus::Completed, 'completed_at' => now(), 'handover_code' => null])->save();
            $report->forceFill(['status' => ReportStatus::Resolved, 'closed_at' => now()])->save();

            $this->audit->record('claim.handover_completed', $claim, $finder, ['report_id' => $report->id]);

            HandoverCompleted::dispatch($claim);

            return $claim;
        });
    }
}
