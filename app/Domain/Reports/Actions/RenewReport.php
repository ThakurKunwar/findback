<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Reports\Enums\ReportStatus;
use App\Domain\Reports\Models\Report;
use App\Domain\Shared\Audit\Audit;
use App\Domain\Shared\Settings\Settings;
use Illuminate\Support\Facades\DB;

final readonly class RenewReport
{
    public function __construct(private Audit $audit, private Settings $settings) {}

    public function __invoke(User $actor, Report $report): Report
    {
        return DB::transaction(function () use ($actor, $report): Report {
            if ($report->status === ReportStatus::Expired) {
                $report->status->assertCanTransitionTo(ReportStatus::Open);
                $report->status = ReportStatus::Open;
            }

            $report->expires_at = now()->addDays($this->settings->int('reports.expires_after_days'));
            $report->save();

            $this->audit->record('report.renewed', $report, $actor);

            return $report;
        });
    }
}
