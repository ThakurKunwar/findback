<?php

declare(strict_types=1);

namespace App\Domain\Moderation\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Matching\Enums\MatchStatus;
use App\Domain\Matching\Models\ReportMatch;
use App\Domain\Shared\Audit\Audit;
use Illuminate\Support\Facades\DB;

/** Puts a dismissed match back in front of the owner. */
final readonly class ReopenMatch
{
    public function __construct(private Audit $audit) {}

    public function __invoke(User $moderator, ReportMatch $match): void
    {
        DB::transaction(function () use ($moderator, $match): void {
            $match->forceFill([
                'status' => MatchStatus::Suggested,
                'dismiss_reason' => null,
                'needs_review' => false,
            ])->save();

            $this->audit->record('match.reopened', $match, $moderator);
        });
    }
}
