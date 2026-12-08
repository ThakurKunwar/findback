<?php

declare(strict_types=1);

namespace App\Domain\Claims\Listeners;

use App\Domain\Claims\Events\ClaimSubmitted;
use App\Domain\Claims\Notifications\ClaimReceived;

final class NotifyFinderOfClaim
{
    public function handle(ClaimSubmitted $event): void
    {
        $claim = $event->claim->loadMissing('report.owner');

        $claim->report->owner->notify(new ClaimReceived($claim));
    }
}
