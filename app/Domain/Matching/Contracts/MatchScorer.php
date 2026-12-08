<?php

declare(strict_types=1);

namespace App\Domain\Matching\Contracts;

use App\Domain\Matching\Data\MatchResult;
use App\Domain\Reports\Models\Report;

/**
 * Scores how likely a lost report and a found report describe the same item.
 *
 * An interface because this is the one place with a realistic second
 * implementation (embedding or image similarity) that must not leak into the
 * rest of the code.
 */
interface MatchScorer
{
    public function score(Report $lost, Report $found): MatchResult;
}
