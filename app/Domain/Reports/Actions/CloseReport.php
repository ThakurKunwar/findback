<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Identity\Models\User;
use App\Domain\Reports\Enums\ReportStatus;
use App\Domain\Reports\Models\Report;
use App\Domain\Shared\Audit\Audit;
use Illuminate\Support\Facades\DB;

final readonly class CloseReport
{
    public function __construct(private Audit $audit) {}

    public function __invoke(User $actor, Report $report): Report
    {
        return DB::transaction(function () use ($actor, $report): Report {
            $report->status->assertCanTransitionTo(ReportStatus::Closed);

            $report->forceFill(['status' => ReportStatus::Closed, 'closed_at' => now()])->save();

            // Nobody is waiting on a closed report.
            $report->claims()
                ->whereIn('status', [ClaimStatus::Pending->value, ClaimStatus::Approved->value])
                ->update(['status' => ClaimStatus::Superseded->value]);

            $this->audit->record('report.closed', $report, $actor);

            return $report;
        });
    }
}
