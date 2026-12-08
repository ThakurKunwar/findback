<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Reports\Data\ReportData;
use App\Domain\Reports\Models\Report;
use App\Domain\Reports\Support\ReportRiskAssessor;
use App\Domain\Shared\Audit\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Edits the public fields. Verification questions are fixed at creation: once
 * claims exist, changing them would invalidate answers already given.
 */
final readonly class UpdateReport
{
    public function __construct(private Audit $audit, private ReportRiskAssessor $risk) {}

    public function __invoke(User $actor, Report $report, ReportData $data): Report
    {
        $flags = $this->risk->inspect($actor, $report->type, $data, $report);

        return DB::transaction(function () use ($actor, $report, $data, $flags): Report {
            $report->fill([
                'category_id' => $data->categoryId,
                'location_id' => $data->locationId,
                'title' => $data->title,
                'description' => $data->description,
                'color' => $data->color,
                'brand' => $data->brand,
                'location_hint' => $data->locationHint,
                'occurred_on' => $data->occurredOn,
            ]);
            $report->slug = Str::limit(Str::slug($data->title), 150, '');

            if ($flags !== []) {
                $report->forceFill(['needs_review' => true, 'risk_flags' => $flags]);
            }

            $report->save();

            $this->audit->record('report.updated', $report, $actor);

            return $report;
        });
    }
}
