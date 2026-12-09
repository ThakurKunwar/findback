<?php

declare(strict_types=1);

namespace App\Domain\Moderation\Queries;

use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Claims\Enums\RiskLevel;
use App\Domain\Claims\Models\Claim;
use App\Domain\Matching\Models\ReportMatch;
use App\Domain\Reports\Models\Report;
use Illuminate\Support\Facades\Cache;

/**
 * Everything that needs a human, in priority order. The admin overview shows
 * the non-empty ones first, so "what should I look at now?" always has an answer.
 */
final class AttentionQueue
{
    /**
     * @return list<array{key: string, label: string, hint: string, count: int, tone: string, url: string}>
     */
    public function items(): array
    {
        return Cache::remember('attention_queue_items', 300, function () {
            return [
                [
                    'key' => 'matches',
                    'label' => 'Strong matches that were rejected',
                    'hint' => 'Check whether the score was wrong or something is off.',
                    'count' => ReportMatch::query()->where('needs_review', true)->count(),
                    'tone' => 'danger',
                    'url' => route('admin.matches.index', ['tab' => 'review']),
                ],
                [
                    'key' => 'claims',
                    'label' => 'High-risk claims waiting',
                    'hint' => 'The finder sees a warning, but you may want to step in.',
                    'count' => Claim::query()->where('status', ClaimStatus::Pending->value)->where('risk_level', RiskLevel::High->value)->count(),
                    'tone' => 'danger',
                    'url' => route('admin.claims.index', ['risk' => 'high', 'status' => 'pending']),
                ],
                [
                    'key' => 'flags',
                    'label' => 'Listings reported by users',
                    'hint' => 'Dismiss the flags or take the listing down.',
                    'count' => Report::query()->whereHas('flags', fn ($q) => $q->whereNull('resolved_at'))->count(),
                    'tone' => 'warn',
                    'url' => route('admin.reports.index', ['filter' => 'flagged']),
                ],
                [
                    'key' => 'risky_reports',
                    'label' => 'Listings with warning signs',
                    'hint' => 'Links or shouting found in the text.',
                    'count' => Report::query()->where('needs_review', true)->count(),
                    'tone' => 'warn',
                    'url' => route('admin.reports.index', ['filter' => 'review']),
                ],
                [
                    'key' => 'stuck',
                    'label' => 'Handovers stuck for over 7 days',
                    'hint' => 'Approved, but nobody confirmed the handover.',
                    'count' => Claim::query()->where('status', ClaimStatus::Approved->value)->where('decided_at', '<', now()->subDays(7))->count(),
                    'tone' => 'warn',
                    'url' => route('admin.claims.index', ['status' => 'approved']),
                ],
            ];
        });
    }

    public function total(): int
    {
        return array_sum(array_column($this->items(), 'count'));
    }
}
