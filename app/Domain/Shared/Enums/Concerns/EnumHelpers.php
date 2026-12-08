<?php

declare(strict_types=1);

namespace App\Domain\Shared\Enums\Concerns;

use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

/**
 * Small helpers shared by backed enums.
 *
 * Override label() in an enum when the default (the case name, headlined)
 * is not what users should read.
 *
 * @mixin \BackedEnum
 */
trait EnumHelpers
{
    public function label(): string
    {
        return Str::headline($this->name);
    }

    /**
     * @return list<int|string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): int|string => $case->value, self::cases());
    }

    /**
     * Shaped for selects: [['value' => 'lost', 'label' => 'Lost'], ...].
     *
     * @return list<array{value: int|string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $case): array => ['value' => $case->value, 'label' => $case->label()],
            self::cases()
        );
    }

    public static function rule(): Enum
    {
        return Rule::enum(self::class);
    }
}
