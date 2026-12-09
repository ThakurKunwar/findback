<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Identity\Models\User;
use App\Domain\Reports\Enums\ReportStatus;
use App\Domain\Reports\Models\Report;
use App\Domain\Shared\Audit\Audit;
use Illuminate\Support\Facades\DB;

/**
 * Moderator removal. The report leaves public view (status Rejected), its
 * open flags are resolved, and pending claims are dropped.
 */
final readonly class HideReport
{
    public function __construct(private Audit $audit) {}

    public function __invoke(User $moderator, Report $report, string $reason): Report
    {
        return DB::transaction(function () use ($moderator, $report, $reason): Report {
            $report->status->assertCanTransitionTo(ReportStatus::Rejected);

            $report->forceFill(['status' => ReportStatus::Rejected, 'closed_at' => now()])->save();

            $report->flags()->whereNull('resolved_at')->update([
                'resolved_at' => now(),
                'resolved_by' => $moderator->id,
            ]);

            $report->claims()
                ->whereIn('status', [ClaimStatus::Pending->value, ClaimStatus::Approved->value])
                ->update(['status' => ClaimStatus::Superseded->value]);

            $this->audit->record('report.hidden', $report, $moderator, ['reason' => $reason]);

            return $report;
        });
    }
}
