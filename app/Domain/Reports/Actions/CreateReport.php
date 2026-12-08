<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Reports\Data\ReportData;
use App\Domain\Reports\Enums\ReportStatus;
use App\Domain\Reports\Enums\ReportType;
use App\Domain\Reports\Events\ReportPublished;
use App\Domain\Reports\Models\Report;
use App\Domain\Shared\Audit\Audit;
use App\Domain\Reports\Support\ReportRiskAssessor;
use App\Domain\Shared\Exceptions\BusinessRule;
use App\Domain\Shared\Settings\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class CreateReport
{
    public function __construct(private Audit $audit, private ReportRiskAssessor $risk, private Settings $settings) {}

    public function __invoke(User $owner, ReportType $type, ReportData $data): Report
    {
        $this->assertVerificationQuestions($type, $data);
        $flags = $this->risk->inspect($owner, $type, $data);

        return DB::transaction(function () use ($owner, $type, $data, $flags): Report {
            $report = new Report([
                'category_id' => $data->categoryId,
                'location_id' => $data->locationId,
                'title' => $data->title,
                'description' => $data->description,
                'color' => $data->color,
                'brand' => $data->brand,
                'location_hint' => $data->locationHint,
                'occurred_on' => $data->occurredOn,
            ]);

            $report->forceFill([
                'user_id' => $owner->id,
                'type' => $type,
                'status' => ReportStatus::Open,
                'slug' => Str::limit(Str::slug($data->title), 150, ''),
                'published_at' => now(),
                'expires_at' => now()->addDays($this->settings->int('reports.expires_after_days')),
                'needs_review' => $flags !== [],
                'risk_flags' => $flags === [] ? null : $flags,
            ])->save();

            foreach (array_values($data->questions) as $position => $question) {
                $report->questions()->create([
                    'prompt' => $question['prompt'],
                    'answer' => $question['answer'],
                    'position' => $position,
                ]);
            }

            $this->audit->record('report.created', $report, $owner, ['type' => $type->value]);

            ReportPublished::dispatch($report);

            return $report;
        });
    }

    private function assertVerificationQuestions(ReportType $type, ReportData $data): void
    {
        $count = count($data->questions);

        if ($type === ReportType::Lost && $count > 0) {
            throw BusinessRule::because('Lost reports do not have verification questions.');
        }

        if ($type === ReportType::Found) {
            $min = config()->integer('findback.verification.min_questions');
            $max = config()->integer('findback.verification.max_questions');

            if ($count < $min || $count > $max) {
                throw BusinessRule::because("A found item needs between {$min} and {$max} verification questions.");
            }
        }
    }
}
