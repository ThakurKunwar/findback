<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Location;
use App\Domain\Reports\Data\ReportFilters;
use App\Domain\Reports\Queries\ReportSearchQuery;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Public browse + search. Filters live in the URL so a search can be shared
 * or bookmarked, and the page updates without a full reload.
 */
#[Layout('components.layouts.app', ['title' => 'Browse'])]
final class ReportBrowser extends Component
{
    use WithPagination;

    #[Url(as: 'type', except: '')]
    public string $type = '';

    #[Url(as: 'category', except: '')]
    public string $categoryId = '';

    #[Url(as: 'place', except: '')]
    public string $locationId = '';

    #[Url(as: 'from', except: '')]
    public string $from = '';

    #[Url(as: 'to', except: '')]
    public string $to = '';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    /** Any filter change goes back to page one. */
    public function updated(): void
    {
        $this->resetPage();
    }

    public function clear(): void
    {
        $this->reset(['type', 'categoryId', 'locationId', 'from', 'to', 'search']);
        $this->resetPage();
    }

    public function render(): View
    {
        $filters = ReportFilters::make(
            type: $this->type,
            categoryId: $this->categoryId,
            locationId: $this->locationId,
            from: $this->from,
            to: $this->to,
            search: $this->search,
        );

        return view('livewire.report-browser', [
            'reports' => (new ReportSearchQuery($filters))->builder()->paginate(12),
            'categories' => Category::query()->active()->get(),
            'cities' => Location::query()->whereNull('parent_id')->with(['children' => fn ($q) => $q->orderBy('name')])->orderBy('name')->get(),
        ]);
    }
}
