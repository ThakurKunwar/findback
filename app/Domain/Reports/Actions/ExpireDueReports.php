<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Reports\Enums\ReportStatus;
use App\Domain\Reports\Models\Report;

/**
 * Moves open reports past their expiry date to Expired. Safe to run as often
 * as you like: it only touches rows that are due.
 */
final class ExpireDueReports
{
    public function __invoke(): int
    {
        return Report::query()
            ->where('status', ReportStatus::Open->value)
            ->where('expires_at', '<', now())
            ->update(['status' => ReportStatus::Expired->value]);
    }
}
