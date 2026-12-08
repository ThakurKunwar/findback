<?php

declare(strict_types=1);

namespace App\Domain\Claims\Actions;

use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Claims\Events\ClaimDecided;
use App\Domain\Claims\Models\Claim;
use App\Domain\Identity\Models\User;
use App\Domain\Matching\Models\ReportMatch;
use App\Domain\Reports\Enums\ReportStatus;
use App\Domain\Reports\Models\Report;
use App\Domain\Shared\Audit\Audit;
use App\Domain\Shared\Settings\Settings;
use Illuminate\Support\Facades\DB;

/**
 * Rejects a claim. If it had already been approved, the item goes back to
 * "open" so other people can claim it.
 */
final readonly class RejectClaim
{
    public function __construct(private Audit $audit, private Settings $settings) {}

    public function __invoke(User $finder, Claim $claim, ?string $note = null): Claim
    {
        return DB::transaction(function () use ($finder, $claim, $note): Claim {
            $report = Report::query()->whereKey($claim->report_id)->lockForUpdate()->firstOrFail();
            $claim = Claim::query()->whereKey($claim->id)->lockForUpdate()->firstOrFail();

            $claim->status->assertCanTransitionTo(ClaimStatus::Rejected);
            $wasApproved = $claim->status === ClaimStatus::Approved;

            $claim->forceFill([
                'status' => ClaimStatus::Rejected,
                'decision_note' => $note,
                'handover_code' => null,
                'decided_at' => now(),
            ])->save();

            if ($wasApproved && $report->status === ReportStatus::ClaimInProgress) {
                $report->forceFill(['status' => ReportStatus::Open])->save();
            }

            // A strong match that the finder rejects at claim stage deserves a second look.
            ReportMatch::query()
                ->where('found_report_id', $report->id)
                ->whereHas('lost', fn ($q) => $q->where('user_id', $claim->claimant_id))
                ->where('score', '>=', $this->settings->int('matching.high_confidence'))
                ->update(['needs_review' => true]);

            $this->audit->record('claim.rejected', $claim, $finder, ['report_id' => $report->id]);

            ClaimDecided::dispatch($claim);

            return $claim;
        });
    }
}
