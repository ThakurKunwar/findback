<?php

declare(strict_types=1);

namespace App\Domain\Matching\Enums;

use App\Domain\Shared\Enums\Concerns\EnumHelpers;

enum MatchStatus: string
{
    use EnumHelpers;

    case Suggested = 'suggested';
    case Dismissed = 'dismissed';
}
