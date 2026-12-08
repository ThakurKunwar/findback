<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Reports\Models\Report;
use App\Domain\Shared\Audit\Audit;
use Illuminate\Support\Facades\DB;

/** A moderator looked at the flags and decided the report is fine. */
final readonly class DismissFlags
{
    public function __construct(private Audit $audit) {}

    public function __invoke(User $moderator, Report $report): void
    {
        DB::transaction(function () use ($moderator, $report): void {
            $report->flags()->whereNull('resolved_at')->update([
                'resolved_at' => now(),
                'resolved_by' => $moderator->id,
            ]);

            $this->audit->record('report.flags_dismissed', $report, $moderator);
        });
    }
}
