<?php

declare(strict_types=1);

namespace App\Domain\Matching\Scoring;

use App\Domain\Matching\Contracts\MatchScorer;
use App\Domain\Matching\Data\MatchResult;
use App\Domain\Reports\Models\Report;
use App\Domain\Shared\Settings\Settings;
use Illuminate\Support\Str;

/**
 * Transparent, deterministic scoring out of 100. Every point is explained, and
 * disagreements are called out as warnings instead of being hidden in a number.
 *
 *   category   20   must match, otherwise no match at all
 *   place      25   same area; 10 same city; a different city is no match
 *   time       15   found on/after the loss date, fading over the window
 *   wording    15   shared words, title overlap weighted higher
 *   colour     10   same colour family; -15 if both are given and differ
 *   brand      10   same brand; -20 if both are given and differ
 *   marks       5   a shared distinguishing mark (sticker, crack, strap…)
 *
 * Penalties matter: two black phones in the same area are a weak match when one
 * is a Samsung and the other an iPhone.
 */
final class RuleBasedMatchScorer implements MatchScorer
{
    public function __construct(private readonly Settings $settings) {}

    private const STOP_WORDS = [
        'the', 'and', 'for', 'with', 'was', 'has', 'had', 'its', 'this', 'that', 'from', 'near',
        'lost', 'found', 'have', 'there', 'were', 'are', 'but', 'not', 'you', 'your', 'inside',
    ];

    private const MARK_WORDS = [
        'sticker', 'scratch', 'scratches', 'crack', 'cracked', 'dent', 'keychain', 'keyring',
        'engraved', 'initials', 'case', 'cover', 'strap', 'tag', 'zip', 'zipper', 'charm',
        'torn', 'stain', 'logo', 'lanyard', 'sim',
    ];

    /** @var array<string, list<string>> */
    private const COLOUR_FAMILIES = [
        'black' => ['black', 'charcoal', 'jet', 'dark'],
        'white' => ['white', 'ivory', 'cream', 'offwhite'],
        'grey' => ['grey', 'gray', 'silver', 'ash', 'steel'],
        'red' => ['red', 'maroon', 'crimson', 'burgundy', 'scarlet'],
        'blue' => ['blue', 'navy', 'teal', 'cyan', 'sky', 'turquoise'],
        'green' => ['green', 'olive', 'lime', 'mint'],
        'yellow' => ['yellow', 'gold', 'golden', 'mustard'],
        'orange' => ['orange', 'peach', 'coral'],
        'brown' => ['brown', 'tan', 'beige', 'khaki', 'chocolate', 'camel', 'coffee'],
        'pink' => ['pink', 'rose', 'magenta'],
        'purple' => ['purple', 'violet', 'lavender', 'lilac'],
    ];

    public function score(Report $lost, Report $found): MatchResult
    {
        if ((int) $lost->category_id !== (int) $found->category_id) {
            return MatchResult::none();
        }

        if ($lost->location->cityId() !== $found->location->cityId()) {
            return MatchResult::none();
        }

        $days = (int) round($lost->occurred_on->diffInDays($found->occurred_on, false));
        $window = max(1, $this->settings->int('matching.window_days'));

        if ($days < -1 || $days > $window) {
            return MatchResult::none();
        }

        $score = 20;
        $reasons = ['Same category'];
        $conflicts = [];

        if ((int) $lost->location_id === (int) $found->location_id) {
            $score += 25;
            $reasons[] = 'Same area';
        } else {
            $score += 10;
            $reasons[] = 'Same city';
        }

        $afterLoss = max(0, $days);
        $score += (int) round(15 * (1 - ($afterLoss / $window)));
        $reasons[] = $afterLoss === 0 ? 'Found on the same day it was lost' : "Found {$afterLoss} day(s) after it was lost";

        [$points, $shared] = $this->wording($lost, $found);
        $score += $points;

        if ($shared !== []) {
            $reasons[] = 'Both mention: '.implode(', ', array_slice($shared, 0, 4));
        }

        $marks = array_values(array_intersect($this->marks($lost), $this->marks($found)));

        if ($marks !== []) {
            $score += 5;
            $reasons[] = 'Same mark: '.$marks[0];
        }

        [$colourDelta, $colourNote, $colourConflict] = $this->colour($lost->color, $found->color);
        $score += $colourDelta;

        if ($colourNote !== null) {
            $reasons[] = $colourNote;
        }

        if ($colourConflict !== null) {
            $conflicts[] = $colourConflict;
        }

        [$brandDelta, $brandNote, $brandConflict] = $this->brand($lost->brand, $found->brand);
        $score += $brandDelta;

        if ($brandNote !== null) {
            $reasons[] = $brandNote;
        }

        if ($brandConflict !== null) {
            $conflicts[] = $brandConflict;
        }

        return new MatchResult(max(0, min(100, $score)), $reasons, $conflicts);
    }

    /**
     * @return array{0: int, 1: list<string>}
     */
    private function wording(Report $lost, Report $found): array
    {
        $a = $this->tokens($lost->title.' '.$lost->brand.' '.$lost->color.' '.$lost->description);
        $b = $this->tokens($found->title.' '.$found->brand.' '.$found->color.' '.$found->description);

        $shared = array_values(array_intersect($a, $b));
        $union = count(array_unique([...$a, ...$b]));

        if ($union === 0 || $shared === []) {
            return [0, []];
        }

        $jaccard = count($shared) / $union;

        $titleA = $this->tokens($lost->title);
        $titleB = $this->tokens($found->title);
        $titleOverlap = ($titleA === [] || $titleB === [])
            ? 0.0
            : count(array_intersect($titleA, $titleB)) / min(count($titleA), count($titleB));

        $blend = (0.6 * min(1.0, $jaccard * 2.5)) + (0.4 * $titleOverlap);

        return [(int) round(15 * min(1.0, $blend)), $shared];
    }

    /**
     * @return array{0: int, 1: ?string, 2: ?string}
     */
    private function colour(?string $a, ?string $b): array
    {
        $familiesA = $this->colourFamilies($a);
        $familiesB = $this->colourFamilies($b);

        if ($familiesA === [] || $familiesB === []) {
            return [0, null, null];
        }

        if (array_intersect($familiesA, $familiesB) !== []) {
            return [10, 'Same colour', null];
        }

        return [-15, null, 'Different colours ('.implode('/', $familiesA).' vs '.implode('/', $familiesB).')'];
    }

    /**
     * @return array{0: int, 1: ?string, 2: ?string}
     */
    private function brand(?string $a, ?string $b): array
    {
        $keyA = $this->brandKey($a);
        $keyB = $this->brandKey($b);

        if ($keyA === '' || $keyB === '') {
            return [0, null, null];
        }

        if ($keyA === $keyB || str_contains($keyA, $keyB) || str_contains($keyB, $keyA)) {
            return [10, 'Same brand', null];
        }

        return [-20, null, "Different brands ({$a} vs {$b})"];
    }

    /**
     * @return list<string>
     */
    private function colourFamilies(?string $text): array
    {
        if ($text === null) {
            return [];
        }

        $words = $this->tokens($text, 3);
        $families = [];

        foreach (self::COLOUR_FAMILIES as $family => $names) {
            if (array_intersect($names, $words) !== []) {
                $families[] = $family;
            }
        }

        return $families;
    }

    private function brandKey(?string $brand): string
    {
        return $brand === null ? '' : (string) preg_replace('/[^a-z0-9]/', '', Str::lower(Str::ascii($brand)));
    }

    /**
     * @return list<string>
     */
    private function marks(Report $report): array
    {
        return array_values(array_intersect($this->tokens($report->title.' '.$report->description), self::MARK_WORDS));
    }

    /**
     * @return list<string>
     */
    private function tokens(string $text, int $minLength = 3): array
    {
        $clean = (string) Str::of($text)->lower()->ascii()->replaceMatches('/[^a-z0-9\s]/', ' ');

        $words = array_filter(
            explode(' ', $clean),
            static fn (string $word): bool => strlen($word) >= $minLength && ! in_array($word, self::STOP_WORDS, true)
        );

        return array_values(array_unique($words));
    }
}
