<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exceptions;

/**
 * The general-purpose "a business rule said no" exception. Use it for rules
 * that do not deserve their own class; give frequent rules a named subclass.
 */
final class BusinessRule extends DomainRuleViolation
{
    private function __construct(string $message, private readonly int $httpStatus)
    {
        parent::__construct($message);
    }

    public static function because(string $userMessage, int $status = 422): self
    {
        return new self($userMessage, $status);
    }

    public function status(): int
    {
        return $this->httpStatus;
    }
}
