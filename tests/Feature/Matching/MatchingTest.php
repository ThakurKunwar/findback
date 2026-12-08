<?php

declare(strict_types=1);

use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Location;
use App\Domain\Matching\Actions\FindMatchesForReport;
use App\Domain\Matching\Contracts\MatchScorer;
use App\Domain\Matching\Models\ReportMatch;
use App\Domain\Matching\Notifications\PotentialMatchFound;
use App\Domain\Reports\Models\Report;
use Illuminate\Support\Facades\Notification;

function twoReports(array $lost = [], array $found = []): array
{
    $category = Category::factory()->create();
    $area = Location::factory()->area()->create();

    $lostReport = Report::factory()->lost()->create(array_merge([
        'category_id' => $category->id,
        'location_id' => $area->id,
        'title' => 'Black leather wallet',
        'slug' => 'black-leather-wallet',
        'description' => 'Black leather wallet with brass zip',
        'color' => 'black',
        'occurred_on' => now()->subDays(2)->toDateString(),
    ], $lost));

    $foundReport = Report::factory()->found()->create(array_merge([
        'category_id' => $category->id,
        'location_id' => $area->id,
        'title' => 'Wallet found near bus stop',
        'slug' => 'wallet-found',
        'description' => 'Black leather wallet, brass zip',
        'color' => 'black',
        'occurred_on' => now()->subDay()->toDateString(),
    ], $found));

    return [$lostReport->load('location'), $foundReport->load('location')];
}

it('scores a strong match highly and explains why', function (): void {
    [$lost, $found] = twoReports();

    $result = app(MatchScorer::class)->score($lost, $found);

    expect($result->score)->toBeGreaterThanOrEqual(70)
        ->and($result->reasons)->toContain('Same category', 'Same area', 'Same colour');
});

it('gives no score across categories or cities', function (): void {
    [$lost, $found] = twoReports();
    $otherCategory = Report::factory()->found()->create(['location_id' => $lost->location_id]);
    $otherCity = Report::factory()->found()->create(['category_id' => $lost->category_id]);

    expect(app(MatchScorer::class)->score($lost, $otherCategory->load('location'))->score)->toBe(0)
        ->and(app(MatchScorer::class)->score($lost, $otherCity->load('location'))->score)->toBe(0);
});

it('rejects an item found before it was lost', function (): void {
    [$lost, $found] = twoReports(found: ['occurred_on' => now()->subDays(10)->toDateString()]);

    expect(app(MatchScorer::class)->score($lost, $found)->score)->toBe(0);
});

it('creates one suggestion and notifies the owner of the lost item once', function (): void {
    Notification::fake();
    [$lost, $found] = twoReports();

    $created = app(FindMatchesForReport::class)($found->fresh());
    $again = app(FindMatchesForReport::class)($found->fresh());

    expect($created)->toBe(1)
        ->and($again)->toBe(0)
        ->and(ReportMatch::query()->count())->toBe(1)
        ->and(ReportMatch::query()->first()->lost_report_id)->toBe($lost->id);

    Notification::assertSentToTimes($lost->owner, PotentialMatchFound::class, 1);
});

it('finds matches from the lost side too', function (): void {
    Notification::fake();
    [$lost] = twoReports();

    expect(app(FindMatchesForReport::class)($lost->fresh()))->toBe(1);
});

it('shows suggestions only to the owner of the lost report and lets them dismiss', function (): void {
    Notification::fake();
    [$lost, $found] = twoReports();
    app(FindMatchesForReport::class)($found->fresh());
    $match = ReportMatch::query()->firstOrFail();

    $this->actingAs($found->owner)->get(route('reports.matches', $lost))->assertForbidden();

    $this->actingAs($lost->owner)->get(route('reports.matches', $lost))->assertOk()->assertSee('Same category');

    $this->actingAs($lost->owner)->post(route('matches.dismiss', $match), ['reason' => 'different_item']);
    $this->actingAs($lost->owner)->get(route('reports.matches', $lost))->assertDontSee('Same category');

    // A dismissed pair is never suggested again.
    expect(app(FindMatchesForReport::class)($found->fresh()))->toBe(0);
});
