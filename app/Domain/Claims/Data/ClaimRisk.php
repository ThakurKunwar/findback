<?php

declare(strict_types=1);

namespace App\Domain\Claims\Data;

use App\Domain\Claims\Enums\RiskLevel;

final readonly class ClaimRisk
{
    /**
     * @param  list<array{label: string, good: bool}>  $signals  Shown to the finder: warnings and reassurances
     */
    public function __construct(
        public int $score,
        public RiskLevel $level,
        public array $signals,
    ) {}
}
