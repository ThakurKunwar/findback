<?php

declare(strict_types=1);

use App\Domain\Matching\Actions\DismissMatch;
use App\Domain\Matching\Actions\FindMatchesForReport;
use App\Domain\Matching\Contracts\MatchScorer;
use App\Domain\Matching\Enums\DismissReason;
use App\Domain\Matching\Enums\MatchBand;
use App\Domain\Matching\Models\ReportMatch;
use App\Domain\Reports\Models\Report;
use Illuminate\Support\Facades\Notification;

function matchPair(array $lost = [], array $found = []): array
{
    $area = \App\Domain\Catalog\Models\Location::factory()->area()->create();
    $category = \App\Domain\Catalog\Models\Category::factory()->create();

    $lostReport = Report::factory()->lost()->create(array_merge([
        'category_id' => $category->id, 'location_id' => $area->id,
        'title' => 'Black phone', 'slug' => 'black-phone', 'description' => 'Black phone with a cracked screen',
        'color' => 'black', 'brand' => 'Samsung', 'occurred_on' => now()->subDays(2)->toDateString(),
    ], $lost));

    $foundReport = Report::factory()->found()->create(array_merge([
        'category_id' => $category->id, 'location_id' => $area->id,
        'title' => 'Black phone found', 'slug' => 'black-phone-found', 'description' => 'Black phone, cracked screen',
        'color' => 'black', 'brand' => 'Samsung', 'occurred_on' => now()->subDay()->toDateString(),
    ], $found));

    return [$lostReport->load('location'), $foundReport->load('location')];
}

it('gives a clearly matching pair a strong score without conflicts', function (): void {
    [$lost, $found] = matchPair();

    $result = app(MatchScorer::class)->score($lost, $found);

    expect($result->score)->toBeGreaterThanOrEqual(85)
        ->and($result->conflicts)->toBe([])
        ->and($result->reasons)->toContain('Same brand', 'Same colour');
});

it('treats colour families as the same colour', function (): void {
    [$lost, $found] = matchPair(['color' => 'navy'], ['color' => 'dark blue']);

    expect(app(MatchScorer::class)->score($lost, $found)->reasons)->toContain('Same colour');
});

it('lowers the score and explains a colour conflict', function (): void {
    [$lost, $found] = matchPair(found: ['color' => 'red']);

    $result = app(MatchScorer::class)->score($lost, $found);

    expect($result->conflicts[0])->toContain('Different colours')
        ->and($result->score)->toBeLessThan(app(MatchScorer::class)->score(...matchPair())->score);
});

it('lowers the score and explains a brand conflict', function (): void {
    [$lost, $found] = matchPair(found: ['brand' => 'Apple']);

    expect(app(MatchScorer::class)->score($lost, $found)->conflicts[0])->toContain('Different brands');
});

it('does not penalize a missing colour or brand', function (): void {
    [$lost, $found] = matchPair(found: ['color' => null, 'brand' => null]);

    expect(app(MatchScorer::class)->score($lost, $found)->conflicts)->toBe([]);
});

it('bands scores into strong, possible and weak', function (): void {
    expect(MatchBand::fromScore(92, 80))->toBe(MatchBand::High)
        ->and(MatchBand::fromScore(70, 80))->toBe(MatchBand::Medium)
        ->and(MatchBand::fromScore(45, 80))->toBe(MatchBand::Low);
});

it('sends a dismissed strong match to admin review and remembers why', function (): void {
    Notification::fake();
    [$lost, $found] = matchPair();
    app(FindMatchesForReport::class)($found->fresh());
    $match = ReportMatch::query()->firstOrFail();
    $match->update(['score' => 95]);

    app(DismissMatch::class)($lost->owner, $match->fresh(), DismissReason::WrongColour);

    $match = $match->fresh();

    expect($match->needs_review)->toBeTrue()
        ->and($match->dismiss_reason)->toBe(DismissReason::WrongColour);
});

it('does not queue a weak dismissed match for review', function (): void {
    Notification::fake();
    [$lost, $found] = matchPair();
    app(FindMatchesForReport::class)($found->fresh());
    $match = ReportMatch::query()->firstOrFail();
    $match->update(['score' => 50]);

    app(DismissMatch::class)($lost->owner, $match->fresh(), DismissReason::DifferentItem);

    expect($match->fresh()->needs_review)->toBeFalse();
});

it('requires a reason to dismiss a match', function (): void {
    Notification::fake();
    [$lost, $found] = matchPair();
    app(FindMatchesForReport::class)($found->fresh());
    $match = ReportMatch::query()->firstOrFail();

    $this->actingAs($lost->owner)->post(route('matches.dismiss', $match), [])->assertSessionHasErrors('reason');
});
