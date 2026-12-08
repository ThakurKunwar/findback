<?php

declare(strict_types=1);

use App\Domain\Catalog\Models\Category;
use App\Domain\Reports\Data\ReportFilters;
use App\Domain\Reports\Enums\ReportStatus;
use App\Domain\Reports\Models\Report;
use App\Domain\Reports\Queries\ReportSearchQuery;
use App\Livewire\ReportBrowser;
use Livewire\Livewire;

function runSearch(array $filters): array
{
    return (new ReportSearchQuery(ReportFilters::make(...$filters)))->builder()->pluck('id')->all();
}

it('only returns publicly visible reports', function (): void {
    $open = Report::factory()->create();
    Report::factory()->status(ReportStatus::Closed)->create();
    Report::factory()->status(ReportStatus::Rejected)->create();

    expect(runSearch([]))->toBe([$open->id]);
});

it('filters by type and category', function (): void {
    $category = Category::factory()->create();
    $lostInCategory = Report::factory()->lost()->create(['category_id' => $category->id]);
    Report::factory()->found()->create(['category_id' => $category->id]);
    Report::factory()->lost()->create();

    expect(runSearch(['type' => 'lost', 'categoryId' => $category->id]))->toBe([$lostInCategory->id]);
});

it('searches title and brand text', function (): void {
    $wallet = Report::factory()->create(['title' => 'Brown wallet', 'slug' => 'brown-wallet']);
    $phone = Report::factory()->create(['title' => 'Phone', 'slug' => 'phone', 'brand' => 'Samsung']);

    expect(runSearch(['search' => 'wallet']))->toBe([$wallet->id])
        ->and(runSearch(['search' => 'sam']))->toBe([$phone->id]);
});

it('treats SQL wildcards in the search as plain text', function (): void {
    Report::factory()->create(['title' => 'Keys', 'slug' => 'keys']);

    expect(runSearch(['search' => '%']))->toBe([]);
});

it('ignores garbage filter values instead of failing', function (): void {
    Report::factory()->create();

    expect(runSearch(['type' => 'banana', 'categoryId' => 'abc', 'from' => 'not-a-date']))->toHaveCount(1);
});

it('renders the browse page with filters in the URL', function (): void {
    Report::factory()->create(['title' => 'Green scarf', 'slug' => 'green-scarf']);

    Livewire::withQueryParams(['q' => 'scarf'])
        ->test(ReportBrowser::class)
        ->assertSee('Green scarf');
});
