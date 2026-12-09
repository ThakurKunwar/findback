<?php

declare(strict_types=1);

namespace App\Domain\Matching\Data;

final readonly class MatchResult
{
    /**
     * @param  list<string>  $reasons  Why it matched, in plain words
     * @param  list<string>  $conflicts  Where the two reports disagree (shown as warnings)
     */
    public function __construct(
        public int $score,
        public array $reasons,
        public array $conflicts = [],
    ) {}

    public static function none(): self
    {
        return new self(0, []);
    }
}
