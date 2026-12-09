<?php

declare(strict_types=1);

namespace App\Domain\Claims\Listeners;

use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Claims\Events\ClaimDecided;
use App\Domain\Claims\Notifications\ClaimDecisionMade;

final class NotifyClaimantOfDecision
{
    public function handle(ClaimDecided $event): void
    {
        $claim = $event->claim->loadMissing('claimant');

        $claim->claimant->notify(new ClaimDecisionMade($claim, $claim->status === ClaimStatus::Approved));
    }
}
