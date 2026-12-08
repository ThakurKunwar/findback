<?php

declare(strict_types=1);

namespace App\Domain\Reports\Events;

use App\Domain\Reports\Models\Report;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

final class ReportPublished implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public readonly Report $report) {}
}
