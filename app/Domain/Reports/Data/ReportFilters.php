<?php

declare(strict_types=1);

namespace App\Domain\Reports\Data;

use App\Domain\Reports\Enums\ReportType;
use Carbon\CarbonImmutable;

/**
 * What a visitor asked for when browsing. Every field is optional; garbage in
 * the URL becomes "no filter" instead of an error.
 */
final readonly class ReportFilters
{
    public function __construct(
        public ?ReportType $type = null,
        public ?int $categoryId = null,
        public ?int $locationId = null,
        public ?CarbonImmutable $from = null,
        public ?CarbonImmutable $to = null,
        public string $search = '',
    ) {}

    public static function make(
        string $type = '',
        mixed $categoryId = null,
        mixed $locationId = null,
        string $from = '',
        string $to = '',
        string $search = '',
    ): self {
        return new self(
            type: ReportType::tryFrom($type),
            categoryId: is_numeric($categoryId) ? (int) $categoryId : null,
            locationId: is_numeric($locationId) ? (int) $locationId : null,
            from: self::date($from),
            to: self::date($to),
            search: trim($search),
        );
    }

    private static function date(string $value): ?CarbonImmutable
    {
        if ($value === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }
}
