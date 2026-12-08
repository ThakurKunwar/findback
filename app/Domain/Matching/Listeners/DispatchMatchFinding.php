<?php

declare(strict_types=1);

namespace App\Domain\Matching\Listeners;

use App\Domain\Matching\Jobs\FindMatchesJob;
use App\Domain\Reports\Events\ReportPublished;

final class DispatchMatchFinding
{
    public function handle(ReportPublished $event): void
    {
        FindMatchesJob::dispatch($event->report);
    }
}
