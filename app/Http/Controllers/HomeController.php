<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Catalog\Models\Category;
use App\Domain\Reports\Enums\ReportStatus;
use App\Domain\Reports\Enums\ReportType;
use App\Domain\Reports\Models\Report;
use Illuminate\Contracts\View\View;

final class HomeController extends Controller
{
    public function __invoke(): View
    {
        $user = auth()->user();

        $latest = Report::query()
            ->publiclyVisible()
            ->when($user, fn ($q) => $q->where('user_id', '!=', $user->id))
            ->with(['category', 'location.parent', 'media'])
            ->latest('published_at')->latest('id')->limit(6)->get();

        $myLatest = $user
            ? Report::query()->publiclyVisible()->where('user_id', $user->id)
                ->with(['category', 'location.parent', 'media'])->latest('id')->limit(5)->get()
            : collect();

        // We only look at the last 100 posts to see what is hot RIGHT NOW.
        $recentLimit = 100;

        $recentLostIds = Report::query()->publiclyVisible()->where('type', ReportType::Lost->value)->latest('id')->limit($recentLimit)->pluck('id');
        $recentFoundIds = Report::query()->publiclyVisible()->where('type', ReportType::Found->value)->latest('id')->limit($recentLimit)->pluck('id');

        // Find which categories those IDs belong to
        $trendingLost = Category::query()
            ->whereHas('reports', fn ($q) => $q->whereIn('id', $recentLostIds))
            ->withCount(['reports as recent_count' => fn ($q) => $q->whereIn('id', $recentLostIds)])
            ->orderByDesc('recent_count')
            ->limit(3)
            ->get();

        $trendingFound = Category::query()
            ->whereHas('reports', fn ($q) => $q->whereIn('id', $recentFoundIds))
            ->withCount(['reports as recent_count' => fn ($q) => $q->whereIn('id', $recentFoundIds)])
            ->orderByDesc('recent_count')
            ->limit(3)
            ->get();

        return view('home', [
            'latest' => $latest,
            'myLatest' => $myLatest,
            'trendingLost' => $trendingLost,
            'trendingFound' => $trendingFound,
            'stats' => [
                'lost' => Report::query()->publiclyVisible()->where('type', ReportType::Lost->value)->count(),
                'found' => Report::query()->publiclyVisible()->where('type', ReportType::Found->value)->count(),
                'returned' => Report::query()->where('status', ReportStatus::Resolved->value)->count(),
            ],
        ]);
    }
}
