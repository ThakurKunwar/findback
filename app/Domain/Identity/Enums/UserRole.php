<?php

declare(strict_types=1);

namespace App\Domain\Identity\Enums;

use App\Domain\Shared\Enums\Concerns\EnumHelpers;

enum UserRole: string
{
    use EnumHelpers;

    case User = 'user';
    case Moderator = 'moderator';
    case Admin = 'admin';

    public function canModerate(): bool
    {
        return $this !== self::User;
    }
}
