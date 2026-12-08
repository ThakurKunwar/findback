<?php

declare(strict_types=1);

namespace App\Domain\Claims\Actions;

use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Claims\Models\Claim;
use App\Domain\Identity\Models\User;
use App\Domain\Reports\Enums\ReportStatus;
use App\Domain\Reports\Models\Report;
use App\Domain\Shared\Audit\Audit;
use Illuminate\Support\Facades\DB;

final readonly class WithdrawClaim
{
    public function __construct(private Audit $audit) {}

    public function __invoke(User $claimant, Claim $claim): Claim
    {
        return DB::transaction(function () use ($claimant, $claim): Claim {
            $report = Report::query()->whereKey($claim->report_id)->lockForUpdate()->firstOrFail();
            $claim = Claim::query()->whereKey($claim->id)->lockForUpdate()->firstOrFail();

            $claim->status->assertCanTransitionTo(ClaimStatus::Withdrawn);
            $wasApproved = $claim->status === ClaimStatus::Approved;

            $claim->forceFill(['status' => ClaimStatus::Withdrawn, 'handover_code' => null])->save();

            if ($wasApproved && $report->status === ReportStatus::ClaimInProgress) {
                $report->forceFill(['status' => ReportStatus::Open])->save();
            }

            $this->audit->record('claim.withdrawn', $claim, $claimant, ['report_id' => $report->id]);

            return $claim;
        });
    }
}
