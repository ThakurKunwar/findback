<?php

declare(strict_types=1);

namespace App\Domain\Reports\Enums;

use App\Domain\Shared\Enums\Concerns\EnumHelpers;

enum ReportType: string
{
    use EnumHelpers;

    case Lost = 'lost';
    case Found = 'found';

    /** The type a report of this type can be matched against. */
    public function counterpart(): self
    {
        return match ($this) {
            self::Lost => self::Found,
            self::Found => self::Lost,
        };
    }
}
