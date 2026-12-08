<?php

declare(strict_types=1);

namespace App\Domain\Matching\Enums;

use App\Domain\Shared\Enums\Concerns\EnumHelpers;

enum MatchBand: string
{
    use EnumHelpers;

    case High = 'high';
    case Medium = 'medium';
    case Low = 'low';

    public static function fromScore(int $score, int $highFrom): self
    {
        return match (true) {
            $score >= $highFrom => self::High,
            $score >= 60 => self::Medium,
            default => self::Low,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::High => 'Strong match',
            self::Medium => 'Possible match',
            self::Low => 'Weak match',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::High => 'sage',
            self::Medium => 'amber',
            self::Low => 'ink',
        };
    }
}
