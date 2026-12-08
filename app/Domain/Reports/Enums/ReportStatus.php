<?php

declare(strict_types=1);

namespace App\Domain\Reports\Enums;

use App\Domain\Shared\Enums\Concerns\EnumHelpers;
use App\Domain\Shared\Exceptions\InvalidStateTransition;

/**
 * The lifecycle of a report lives here, next to the states, so no controller
 * or component can invent its own transition.
 *
 * PendingReview is kept for organizations that want pre-moderation later; the
 * public product publishes straight to Open.
 */
enum ReportStatus: string
{
    use EnumHelpers;

    case Draft = 'draft';
    case PendingReview = 'pending_review';
    case Open = 'open';
    case ClaimInProgress = 'claim_in_progress';
    case Resolved = 'resolved';
    case Expired = 'expired';
    case Closed = 'closed';
    case Rejected = 'rejected';

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::PendingReview, self::Open, self::Closed],
            self::PendingReview => [self::Open, self::Rejected],
            self::Open => [self::ClaimInProgress, self::Resolved, self::Expired, self::Closed, self::Rejected],
            self::ClaimInProgress => [self::Open, self::Resolved, self::Closed, self::Rejected],
            self::Expired => [self::Open, self::Closed],
            self::Rejected => [self::Open],
            self::Resolved, self::Closed => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    /**
     * @throws InvalidStateTransition
     */
    public function assertCanTransitionTo(self $next): void
    {
        if (! $this->canTransitionTo($next)) {
            throw new InvalidStateTransition($this, $next);
        }
    }

    public function isTerminal(): bool
    {
        return $this->allowedTransitions() === [];
    }

    /** Whether strangers browsing the site may see the report. */
    public function isPubliclyVisible(): bool
    {
        return in_array($this, [self::Open, self::ClaimInProgress], true);
    }

    /** Semantic colour name used by the status badge component. */
    public function tone(): string
    {
        return match ($this) {
            self::Open => 'sage',
            self::ClaimInProgress => 'amber',
            self::Resolved => 'forest',
            self::Draft, self::PendingReview, self::Expired => 'ink',
            self::Closed, self::Rejected => 'danger',
        };
    }
}
