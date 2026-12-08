<?php

declare(strict_types=1);

namespace App\Domain\Reports\Enums;

use App\Domain\Shared\Enums\Concerns\EnumHelpers;

enum FlagReason: string
{
    use EnumHelpers;

    case Spam = 'spam';
    case Inappropriate = 'inappropriate';
    case Fraudulent = 'fraudulent';
    case Duplicate = 'duplicate';
    case SensitiveInformation = 'sensitive_information';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::SensitiveInformation => 'Shows private information (ID numbers, names)',
            default => ucfirst($this->value),
        };
    }
}
