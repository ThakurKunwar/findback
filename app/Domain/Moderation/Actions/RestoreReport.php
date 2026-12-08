<?php

declare(strict_types=1);

namespace App\Domain\Moderation\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Reports\Enums\ReportStatus;
use App\Domain\Reports\Models\Report;
use App\Domain\Shared\Audit\Audit;
use App\Domain\Shared\Settings\Settings;
use Illuminate\Support\Facades\DB;

/** Undo a removal: the report goes live again for a full period. */
final readonly class RestoreReport
{
    public function __construct(private Audit $audit, private Settings $settings) {}

    public function __invoke(User $moderator, Report $report): Report
    {
        return DB::transaction(function () use ($moderator, $report): Report {
            $report->status->assertCanTransitionTo(ReportStatus::Open);

            $report->forceFill([
                'status' => ReportStatus::Open,
                'closed_at' => null,
                'expires_at' => now()->addDays($this->settings->int('reports.expires_after_days')),
                'needs_review' => false,
            ])->save();

            $this->audit->record('report.restored', $report, $moderator);

            return $report;
        });
    }
}
