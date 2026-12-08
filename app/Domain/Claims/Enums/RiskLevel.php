<?php

declare(strict_types=1);

namespace App\Domain\Claims\Enums;

use App\Domain\Shared\Enums\Concerns\EnumHelpers;

enum RiskLevel: string
{
    use EnumHelpers;

    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';

    public function label(): string
    {
        return match ($this) {
            self::Low => 'Low risk',
            self::Medium => 'Check carefully',
            self::High => 'High risk',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Low => 'sage',
            self::Medium => 'amber',
            self::High => 'danger',
        };
    }
}
