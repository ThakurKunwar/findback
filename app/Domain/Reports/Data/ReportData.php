<?php

declare(strict_types=1);

namespace App\Domain\Reports\Data;

use Carbon\CarbonImmutable;

final readonly class ReportData
{
    /**
     * @param  list<array{prompt: string, answer: string}>  $questions  Private verification questions (found reports only)
     */
    public function __construct(
        public int $categoryId,
        public int $locationId,
        public string $title,
        public string $description,
        public CarbonImmutable $occurredOn,
        public ?string $color = null,
        public ?string $brand = null,
        public ?string $locationHint = null,
        public array $questions = [],
    ) {}
}
