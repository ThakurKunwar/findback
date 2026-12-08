<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exceptions;

use BackedEnum;

final class InvalidStateTransition extends DomainRuleViolation
{
    public function __construct(
        public readonly BackedEnum $from,
        public readonly BackedEnum $to,
    ) {
        parent::__construct('This action is not allowed in the current status.');
    }

    public function context(): array
    {
        return [
            'enum' => $this->from::class,
            'from' => $this->from->value,
            'to' => $this->to->value,
        ];
    }
}
