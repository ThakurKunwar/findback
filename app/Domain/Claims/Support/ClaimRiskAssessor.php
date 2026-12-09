<?php

declare(strict_types=1);

namespace App\Domain\Claims\Support;

use App\Domain\Claims\Data\ClaimRisk;
use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Claims\Enums\RiskLevel;
use App\Domain\Claims\Models\Claim;
use App\Domain\Identity\Models\User;
use App\Domain\Shared\Settings\Settings;
use Illuminate\Support\Str;

/**
 * Scores how risky a claim looks, 0 (safe) to 100 (very suspicious).
 *
 * It never decides anything. It gives the finder a clear level and the reasons
 * behind it, and asks them to confirm before approving a high-risk claim.
 *
 * Signals that add risk: answers that differ from the finder's, brand-new
 * account, many claims in a day, earlier rejections, copy-pasted or empty
 * answers, links or phone numbers in the message.
 * Signals that lower it: the claimant's own lost report already matches strongly.
 */
final readonly class ClaimRiskAssessor
{
    public function __construct(private Settings $settings) {}

    /**
     * @param  list<array{text: string, similarity: int}>  $answers
     * @param  int|null  $matchScore  Best score between this item and a lost report owned by the claimant
     */
    public function assess(User $claimant, array $answers, ?string $message, ?int $matchScore): ClaimRisk
    {
        $score = 0;
        $signals = [];

        $similarities = array_column($answers, 'similarity');
        $average = $similarities === [] ? 0 : (int) round(array_sum($similarities) / count($similarities));

        if ($average < 40) {
            $score += 40;
            $signals[] = ['label' => "Answers are very different from yours ({$average}% alike)", 'good' => false];
        } elseif ($average < 60) {
            $score += 25;
            $signals[] = ['label' => "Answers only partly match ({$average}% alike)", 'good' => false];
        } elseif ($average < 75) {
            $score += 10;
            $signals[] = ['label' => "Answers are close but not exact ({$average}% alike)", 'good' => false];
        } else {
            $signals[] = ['label' => "Answers match well ({$average}% alike)", 'good' => true];
        }

        $zero = count(array_filter($similarities, static fn (int $s): bool => $s === 0));

        if ($zero > 0) {
            $score += min(15, $zero * 5);
            $signals[] = ['label' => $zero === 1 ? 'One answer does not match at all' : "{$zero} answers do not match at all", 'good' => false];
        }

        $texts = array_map(static fn (array $a): string => Str::lower(trim($a['text'])), $answers);

        if (count($texts) > 1 && count(array_unique($texts)) < count($texts)) {
            $score += 10;
            $signals[] = ['label' => 'The same answer was used more than once', 'good' => false];
        }

        if (array_filter($texts, static fn (string $t): bool => mb_strlen($t) < 3) !== []) {
            $score += 5;
            $signals[] = ['label' => 'Some answers are very short', 'good' => false];
        }

        $ageHours = (int) $claimant->created_at->diffInHours(now());

        if ($ageHours < 24) {
            $score += 15;
            $signals[] = ['label' => 'Account is less than a day old', 'good' => false];
        } elseif ($ageHours < 24 * 7) {
            $score += 5;
            $signals[] = ['label' => 'Account is less than a week old', 'good' => false];
        }

        $claimsToday = Claim::query()->where('claimant_id', $claimant->id)->where('created_at', '>=', now()->subDay())->count();

        if ($claimsToday >= 2) {
            $score += 15;
            $signals[] = ['label' => 'Several claims in one day', 'good' => false];
        } elseif ($claimsToday === 1) {
            $score += 8;
        }

        $rejected = Claim::query()
            ->where('claimant_id', $claimant->id)
            ->where('status', ClaimStatus::Rejected->value)
            ->where('decided_at', '>=', now()->subDays(30))
            ->count();

        if ($rejected >= 2) {
            $score += 15;
            $signals[] = ['label' => "{$rejected} recent claims were rejected", 'good' => false];
        }

        if ($message !== null && preg_match('~(https?://|www\.|\d[\d\s().\-]{7,}\d)~i', $message) === 1) {
            $score += 10;
            $signals[] = ['label' => 'Message contains a link or phone number', 'good' => false];
        }

        if ($matchScore !== null && $matchScore >= $this->settings->int('matching.high_confidence')) {
            $score -= 25;
            $signals[] = ['label' => "Their own lost report matches this item ({$matchScore}%)", 'good' => true];
        }

        $score = max(0, min(100, $score));

        $level = match (true) {
            $score >= $this->settings->int('claims.risk_high_from') => RiskLevel::High,
            $score >= $this->settings->int('claims.risk_medium_from') => RiskLevel::Medium,
            default => RiskLevel::Low,
        };

        return new ClaimRisk($score, $level, $signals);
    }
}
