<?php

declare(strict_types=1);

namespace App\Domain\Matching\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Matching\Enums\DismissReason;
use App\Domain\Matching\Enums\MatchStatus;
use App\Domain\Matching\Models\ReportMatch;
use App\Domain\Shared\Audit\Audit;
use App\Domain\Shared\Settings\Settings;
use Illuminate\Support\Facades\DB;

/**
 * The owner says "not mine". We always keep the reason. If the match was strong,
 * it also lands in the admin review queue: either the scorer was too generous,
 * or something else is going on, and a human should look.
 */
final readonly class DismissMatch
{
    public function __construct(private Audit $audit, private Settings $settings) {}

    public function __invoke(User $owner, ReportMatch $match, DismissReason $reason): void
    {
        DB::transaction(function () use ($owner, $match, $reason): void {
            $strong = $match->score >= $this->settings->int('matching.high_confidence');

            $match->forceFill([
                'status' => MatchStatus::Dismissed,
                'dismiss_reason' => $reason,
                'needs_review' => $strong,
            ])->save();

            $this->audit->record('match.dismissed', $match, $owner, ['reason' => $reason->value, 'score' => $match->score, 'strong' => $strong]);
        });
    }
}
