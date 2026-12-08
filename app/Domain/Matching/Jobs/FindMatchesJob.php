<?php

declare(strict_types=1);

namespace App\Domain\Matching\Jobs;

use App\Domain\Matching\Actions\FindMatchesForReport;
use App\Domain\Reports\Models\Report;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\SerializesModels;

/**
 * Runs matching off the request. Idempotent: running it twice creates no
 * duplicate suggestions because of the unique (lost, found) pair.
 */
final class FindMatchesJob implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120];

    /** A report deleted before the job runs is dropped, not retried forever. */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public Report $report) {}

    public function handle(FindMatchesForReport $findMatches): void
    {
        $findMatches($this->report);
    }
}
