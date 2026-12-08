<?php

declare(strict_types=1);

namespace App\Domain\Matching\Enums;

use App\Domain\Shared\Enums\Concerns\EnumHelpers;

enum DismissReason: string
{
    use EnumHelpers;

    case DifferentItem = 'different_item';
    case WrongColour = 'wrong_colour';
    case WrongBrand = 'wrong_brand';
    case AlreadyRecovered = 'already_recovered';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::DifferentItem => 'It is a different item',
            self::WrongColour => 'Wrong colour',
            self::WrongBrand => 'Wrong brand or model',
            self::AlreadyRecovered => 'I already got mine back',
            self::Other => 'Something else',
        };
    }
}
