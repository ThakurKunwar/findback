<?php

declare(strict_types=1);

namespace App\Domain\Matching\Enums;

use App\Domain\Shared\Enums\Concerns\EnumHelpers;

enum ReviewOutcome: string
{
    use EnumHelpers;

    /** The dismissal was right; the score was too generous. */
    case ScorerWrong = 'scorer_wrong';
    /** The match was good; the user dismissed it for another reason. */
    case ScorerCorrect = 'scorer_correct';

    public function label(): string
    {
        return match ($this) {
            self::ScorerWrong => 'Score was wrong',
            self::ScorerCorrect => 'Score was right',
        };
    }
}
