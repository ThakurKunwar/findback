<?php

declare(strict_types=1);

namespace App\Domain\Claims\Support;

use Illuminate\Support\Str;

/**
 * Scores how close a claimant's answer is to the finder's answer, 0 to 100.
 *
 * It exists to help the finder decide, never to decide for them: people spell
 * brands differently ("Samsung" / "samsung galaxy"), mix scripts, or add words.
 * The score blends character similarity with word overlap so both a typo and a
 * longer phrasing still score well.
 */
final class AnswerSimilarity
{
    public static function score(string $expected, string $given): int
    {
        $a = self::normalize($expected);
        $b = self::normalize($given);

        if ($a === '' || $b === '') {
            return 0;
        }

        if ($a === $b) {
            return 100;
        }

        similar_text($a, $b, $percent);

        $wordsA = array_unique(explode(' ', $a));
        $wordsB = array_unique(explode(' ', $b));
        $shared = count(array_intersect($wordsA, $wordsB));
        $union = count(array_unique([...$wordsA, ...$wordsB]));
        $overlap = $union === 0 ? 0.0 : ($shared / $union) * 100;

        return (int) round(max($percent, $overlap));
    }

    private static function normalize(string $value): string
    {
        $value = Str::of($value)->lower()->ascii()->replaceMatches('/[^a-z0-9\s]/', ' ')
            ->replaceMatches('/\s+/', ' ')->trim();

        return (string) $value;
    }
}
