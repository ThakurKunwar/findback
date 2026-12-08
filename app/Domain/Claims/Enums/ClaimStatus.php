<?php

declare(strict_types=1);

namespace App\Domain\Claims\Enums;

use App\Domain\Shared\Enums\Concerns\EnumHelpers;
use App\Domain\Shared\Exceptions\InvalidStateTransition;

enum ClaimStatus: string
{
    use EnumHelpers;

    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';
    /** Another claim on the same item was approved first. */
    case Superseded = 'superseded';
    case Completed = 'completed';

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Approved, self::Rejected, self::Withdrawn, self::Superseded],
            self::Approved => [self::Completed, self::Rejected, self::Withdrawn],
            self::Rejected, self::Withdrawn, self::Superseded, self::Completed => [],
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

    public function isActive(): bool
    {
        return in_array($this, [self::Pending, self::Approved], true);
    }

    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Approved => 'sage',
            self::Completed => 'forest',
            self::Rejected => 'danger',
            self::Withdrawn, self::Superseded => 'ink',
        };
    }
}
