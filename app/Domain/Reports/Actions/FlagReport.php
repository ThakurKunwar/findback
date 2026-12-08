<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Reports\Enums\FlagReason;
use App\Domain\Reports\Models\Report;
use App\Domain\Reports\Models\ReportFlag;
use App\Domain\Shared\Audit\Audit;
use App\Domain\Shared\Exceptions\BusinessRule;
use Illuminate\Support\Facades\DB;

final readonly class FlagReport
{
    public function __construct(private Audit $audit) {}

    public function __invoke(User $reporter, Report $report, FlagReason $reason, ?string $details): void
    {
        DB::transaction(function () use ($reporter, $report, $reason, $details): void {
            $alreadyFlagged = ReportFlag::query()
                ->where('report_id', $report->id)
                ->where('user_id', $reporter->id)
                ->exists();

            if ($alreadyFlagged) {
                throw BusinessRule::because('You have already reported this listing. Thank you.');
            }

            ReportFlag::query()->create([
                'report_id' => $report->id,
                'user_id' => $reporter->id,
                'reason' => $reason,
                'details' => $details,
            ]);

            $report->increment('flags_count');

            $this->audit->record('report.flagged', $report, $reporter, ['reason' => $reason->value]);
        });
    }
}
