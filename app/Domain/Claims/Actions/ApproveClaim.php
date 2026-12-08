<?php

declare(strict_types=1);

namespace App\Domain\Claims\Actions;

use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Claims\Enums\RiskLevel;
use App\Domain\Claims\Events\ClaimDecided;
use App\Domain\Claims\Models\Claim;
use App\Domain\Identity\Models\User;
use App\Domain\Reports\Enums\ReportStatus;
use App\Domain\Reports\Models\Report;
use App\Domain\Shared\Audit\Audit;
use App\Domain\Shared\Exceptions\BusinessRule;
use Illuminate\Support\Facades\DB;

/**
 * The finder accepts one claim. The item moves to "claim in progress", the
 * other waiting claims are closed as superseded, and the claimant receives a
 * one-time handover code to show when the item changes hands.
 */
final readonly class ApproveClaim
{
    public function __construct(private Audit $audit) {}

    public function __invoke(User $finder, Claim $claim, bool $acknowledgedRisk = false): Claim
    {
        return DB::transaction(function () use ($finder, $claim, $acknowledgedRisk): Claim {
            $report = Report::query()->whereKey($claim->report_id)->lockForUpdate()->firstOrFail();
            $claim = Claim::query()->whereKey($claim->id)->lockForUpdate()->firstOrFail();

            $claim->status->assertCanTransitionTo(ClaimStatus::Approved);

            if ($claim->risk_level === RiskLevel::High && ! $acknowledgedRisk) {
                throw BusinessRule::because('This claim has warning signs. Tick the box to confirm you have reviewed them.');
            }

            if ($report->status !== ReportStatus::Open) {
                throw BusinessRule::because('Another claim has already been approved for this item.');
            }

            $claim->forceFill([
                'status' => ClaimStatus::Approved,
                'handover_code' => $this->generateCode(),
                'decided_at' => now(),
            ])->save();

            $report->forceFill(['status' => ReportStatus::ClaimInProgress])->save();

            Claim::query()
                ->where('report_id', $report->id)
                ->where('status', ClaimStatus::Pending->value)
                ->update(['status' => ClaimStatus::Superseded->value]);

            $this->audit->record('claim.approved', $claim, $finder, ['report_id' => $report->id]);

            ClaimDecided::dispatch($claim);

            return $claim;
        });
    }

    private function generateCode(): string
    {
        $length = config()->integer('findback.claims.handover_code_length');

        return str_pad((string) random_int(0, (10 ** $length) - 1), $length, '0', STR_PAD_LEFT);
    }
}
