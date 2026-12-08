<?php

declare(strict_types=1);

use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Location;
use App\Domain\Identity\Models\User;
use App\Domain\Reports\Models\Report;
use App\Domain\Reports\Support\ReportRiskAssessor;
use App\Domain\Shared\Settings\Settings;
use App\Livewire\ReportForm;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

function fillLost(mixed $component, Category $category, Location $area, array $overrides = []): mixed
{
    $fields = array_merge([
        'title' => 'Blue umbrella',
        'categoryId' => (string) $category->id,
        'locationId' => (string) $area->id,
        'description' => 'Large blue umbrella with a wooden handle.',
        'occurredOn' => now()->toDateString(),
    ], $overrides);

    foreach ($fields as $field => $value) {
        $component->set($field, $value);
    }

    return $component;
}

it('detects phone numbers and emails but not dates', function (): void {
    expect(ReportRiskAssessor::containsContactDetails('call me on 9841234567'))->toBeTrue()
        ->and(ReportRiskAssessor::containsContactDetails('call +977 984-123-4567'))->toBeTrue()
        ->and(ReportRiskAssessor::containsContactDetails('mail me: someone@example.com'))->toBeTrue()
        ->and(ReportRiskAssessor::containsContactDetails('lost on 2026-12-04 near gate 4'))->toBeFalse()
        ->and(ReportRiskAssessor::containsContactDetails('black wallet, brass zip'))->toBeFalse();
});

it('blocks a report that leaks contact details', function (): void {
    Queue::fake();
    [$category, $area] = [Category::factory()->create(), Location::factory()->area()->create()];
    $component = fillLost(Livewire::actingAs(User::factory()->create())->test(ReportForm::class, ['type' => 'lost']), $category, $area, [
        'description' => 'Black wallet. Call me on 9841234567 if found.',
    ]);

    $component->call('save')->assertHasErrors('form');

    expect(Report::query()->count())->toBe(0);
});

it('blocks a near-duplicate report from the same person', function (): void {
    Queue::fake();
    $user = User::factory()->create();
    [$category, $area] = [Category::factory()->create(), Location::factory()->area()->create()];

    fillLost(Livewire::actingAs($user)->test(ReportForm::class, ['type' => 'lost']), $category, $area)->call('save')->assertHasNoErrors();
    fillLost(Livewire::actingAs($user)->test(ReportForm::class, ['type' => 'lost']), $category, $area)->call('save')->assertHasErrors('form');

    expect(Report::query()->count())->toBe(1);
});

it('slows down someone posting too fast', function (): void {
    Queue::fake();
    app(Settings::class)->set('reports.max_per_hour', 1);
    $user = User::factory()->create();
    [$category, $area] = [Category::factory()->create(), Location::factory()->area()->create()];

    fillLost(Livewire::actingAs($user)->test(ReportForm::class, ['type' => 'lost']), $category, $area)->call('save')->assertHasNoErrors();
    fillLost(Livewire::actingAs($user)->test(ReportForm::class, ['type' => 'lost']), $category, $area, ['title' => 'Green scarf'])->call('save')->assertHasErrors('form');
});

it('flags links for a moderator without blocking the report', function (): void {
    Queue::fake();
    [$category, $area] = [Category::factory()->create(), Location::factory()->area()->create()];
    fillLost(Livewire::actingAs(User::factory()->create())->test(ReportForm::class, ['type' => 'lost']), $category, $area, [
        'description' => 'Reward details at https://example.com/reward please read.',
    ])->call('save')->assertHasNoErrors();

    $report = Report::query()->firstOrFail();

    expect($report->needs_review)->toBeTrue()
        ->and($report->risk_flags)->toContain('contains_link');
});
