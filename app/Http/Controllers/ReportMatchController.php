<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Matching\Actions\DismissMatch;
use App\Domain\Matching\Enums\DismissReason;
use App\Domain\Matching\Enums\MatchStatus;
use App\Domain\Matching\Models\ReportMatch;
use App\Domain\Reports\Models\Report;
use App\Domain\Shared\Settings\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class ReportMatchController extends Controller
{
    public function index(Report $report, Settings $settings): View
    {
        Gate::authorize('viewMatches', $report);

        $isLost = $report->type === \App\Domain\Reports\Enums\ReportType::Lost;

        $matches = ReportMatch::query()
            // If I lost something, find matches where my report is the LOST one.
            // If I found something, find matches where my report is the FOUND one.
            ->when(
                $isLost,
                fn($q) => $q->where('lost_report_id', $report->id),
                fn($q) => $q->where('found_report_id', $report->id)
            )
            ->where('status', MatchStatus::Suggested->value)
            // Ensure the *other* report is publicly visible
            ->whereHas($isLost ? 'found' : 'lost', fn($q) => $q->publiclyVisible())
            // Eager load the *other* report's relations
            ->with([
                ($isLost ? 'found' : 'lost') . '.category',
                ($isLost ? 'found' : 'lost') . '.location.parent',
                ($isLost ? 'found' : 'lost') . '.media',
            ])
            ->orderByDesc('score')
            ->get();

        return view('reports.matches', [
            'report' => $report,
            'matches' => $matches,
            'isLost' => $isLost,
            'highFrom' => $settings->int('matching.high_confidence'),
        ]);
    }

    public function dismiss(Request $request, ReportMatch $reportMatch, DismissMatch $dismiss): RedirectResponse
    {
        Gate::authorize('viewMatches', $reportMatch->loadMissing('lost')->lost);

        $validated = $request->validate(['reason' => ['required', DismissReason::rule()]]);

        $dismiss($request->user(), $reportMatch, DismissReason::from($validated['reason']));

        return back()->with('status', 'Match dismissed.');
    }
}
