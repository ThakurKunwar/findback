<?php

declare(strict_types=1);

namespace App\Domain\Reports\Queries;

use App\Domain\Catalog\Models\Location;
use App\Domain\Reports\Data\ReportFilters;
use App\Domain\Reports\Models\Report;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Public browsing and search. Only publicly visible reports, never any
 * private verification data, with everything the cards need eager loaded.
 */
final readonly class ReportSearchQuery
{
    public function __construct(private ReportFilters $filters) {}

    /**
     * @return Builder<Report>
     */
    public function builder(): Builder
    {
        $query = Report::query()
            ->publiclyVisible()
            ->with(['category', 'location.parent', 'media'])
            ->latest('published_at')
            ->latest('id');

        if ($this->filters->type !== null) {
            $query->where('type', $this->filters->type->value);
        }

        if ($this->filters->categoryId !== null) {
            $query->where('category_id', $this->filters->categoryId);
        }

        if ($this->filters->locationId !== null) {
            $location = Location::query()->find($this->filters->locationId);

            if ($location instanceof Location) {
                $query->whereIn('location_id', $location->selfAndDescendantIds());
            }
        }

        if ($this->filters->from !== null) {
            $query->whereDate('occurred_on', '>=', $this->filters->from->toDateString());
        }

        if ($this->filters->to !== null) {
            $query->whereDate('occurred_on', '<=', $this->filters->to->toDateString());
        }

        if ($this->filters->search !== '') {
            $this->applySearch($query, $this->filters->search);
        }

        return $query;
    }

    /**
     * @param Builder<Report> $query
     */
    private function applySearch(Builder $query, string $term): void
    {
        $like = '%'.addcslashes($term, '%_\\').'%';

        // FULLTEXT ranks well but ignores very short words; the LIKE branch
        // keeps "key" or "id" searchable and works on every database.
        $query->where(function (Builder $q) use ($term, $like): void {
            if ($this->supportsFullText() && mb_strlen($term) >= 4) {
                $q->whereFullText(['title', 'description'], $term)
                    ->orWhere('brand', 'like', $like)
                    ->orWhere('color', 'like', $like);

                return;
            }

            $q->where('title', 'like', $like)
                ->orWhere('description', 'like', $like)
                ->orWhere('brand', 'like', $like)
                ->orWhere('color', 'like', $like);
        });
    }

    private function supportsFullText(): bool
    {
        return in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb', 'pgsql'], true);
    }
}
