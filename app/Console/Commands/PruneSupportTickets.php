<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Support\Models\SupportTicket;
use Illuminate\Console\Command;

class PruneSupportTickets extends Command
{
    protected $signature = 'support:prune';

    protected $description = 'Delete unresolved guest tickets older than 14 days';

    public function handle()
    {
        SupportTicket::whereNull('user_id')
            ->where('status', 'open')
            ->where('created_at', '<', now()->subDays(14))
            ->delete();
    }
}
