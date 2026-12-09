<?php

declare(strict_types=1);

namespace App\Domain\Claims\Policies;

use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Claims\Models\Claim;
use App\Domain\Identity\Models\User;
use App\Domain\Reports\Models\Report;

/**
 * A claim has exactly two participants: the claimant and the owner of the
 * found-item report. Nobody else (including other claimants) can see it.
 */
final class ClaimPolicy
{
    public function view(User $user, Claim $claim): bool
    {
        return $this->isParticipant($user, $claim);
    }

    /**
     * Can the user see the chat history? Any participant, any status —
     * once the chat has ever been opened, history stays visible as evidence,
     * even if the claim is later rejected or withdrawn.
     */
    public function viewChat(User $user, Claim $claim): bool
    {
        return $this->isParticipant($user, $claim);
    }

    /**
     * Can the user send a new message? Only while the claim is approved —
     * once the handover completes, the chat becomes read-only.
     */
    public function message(User $user, Claim $claim): bool
    {
        return $this->isParticipant($user, $claim)
            && $claim->status === ClaimStatus::Approved;
    }

    /** The finder decides. */
    public function decide(User $user, Claim $claim): bool
    {
        return $this->report($claim)->isOwnedBy($user) && $claim->status->isActive();
    }

    public function withdraw(User $user, Claim $claim): bool
    {
        return $claim->isClaimedBy($user) && $claim->status->isActive();
    }

    public function complete(User $user, Claim $claim): bool
    {
        return $this->report($claim)->isOwnedBy($user) && $claim->status === ClaimStatus::Approved;
    }

    public function seeHandoverCode(User $user, Claim $claim): bool
    {
        return $claim->isClaimedBy($user) && $claim->status === ClaimStatus::Approved;
    }

    private function isParticipant(User $user, Claim $claim): bool
    {
        return $claim->isClaimedBy($user) || $this->report($claim)->isOwnedBy($user);
    }

    private function report(Claim $claim): Report
    {
        return $claim->loadMissing('report')->report;
    }
}
