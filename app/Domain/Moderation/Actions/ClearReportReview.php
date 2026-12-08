<?php

declare(strict_types=1);

namespace App\Domain\Moderation\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Reports\Models\Report;
use App\Domain\Shared\Audit\Audit;
use Illuminate\Support\Facades\DB;

/** The moderator checked the automatic warning flags and the report is fine. */
final readonly class ClearReportReview
{
    public function __construct(private Audit $audit) {}

    public function __invoke(User $moderator, Report $report): void
    {
        DB::transaction(function () use ($moderator, $report): void {
            $report->forceFill(['needs_review' => false, 'risk_flags' => null])->save();

            $this->audit->record('report.review_cleared', $report, $moderator);
        });
    }
}
