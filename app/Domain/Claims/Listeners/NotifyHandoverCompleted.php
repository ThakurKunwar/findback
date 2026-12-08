<?php

declare(strict_types=1);

namespace App\Domain\Claims\Listeners;

use App\Domain\Claims\Events\HandoverCompleted;
use App\Domain\Claims\Notifications\HandoverCompletedNotice;

final class NotifyHandoverCompleted
{
    public function handle(HandoverCompleted $event): void
    {
        $claim = $event->claim->loadMissing(['claimant', 'report.owner']);

        $claim->claimant->notify(new HandoverCompletedNotice($claim));
        $claim->report->owner->notify(new HandoverCompletedNotice($claim));
    }
}
