<?php

declare(strict_types=1);

namespace App\Domain\Moderation\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Matching\Enums\ReviewOutcome;
use App\Domain\Matching\Models\ReportMatch;
use App\Domain\Shared\Audit\Audit;
use Illuminate\Support\Facades\DB;

/**
 * A moderator looked at a strong match that was dismissed or rejected and says
 * whether the score was right. The verdicts are kept so the scoring weights can
 * be tuned from real decisions instead of guesses.
 */
final readonly class ReviewMatch
{
    public function __construct(private Audit $audit) {}

    public function __invoke(User $moderator, ReportMatch $match, ReviewOutcome $outcome): void
    {
        DB::transaction(function () use ($moderator, $match, $outcome): void {
            $match->forceFill([
                'needs_review' => false,
                'reviewed_at' => now(),
                'reviewed_by' => $moderator->id,
                'review_outcome' => $outcome,
            ])->save();

            $this->audit->record('match.reviewed', $match, $moderator, ['outcome' => $outcome->value, 'score' => $match->score]);
        });
    }
}
