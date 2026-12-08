<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Reports\Actions\ExpireDueReports;
use Illuminate\Console\Command;

final class ExpireReportsCommand extends Command
{
    protected $signature = 'reports:expire';

    protected $description = 'Mark open reports past their expiry date as expired';

    public function handle(ExpireDueReports $expire): int
    {
        $count = $expire();

        $this->info("{$count} report(s) expired.");

        return self::SUCCESS;
    }
}
