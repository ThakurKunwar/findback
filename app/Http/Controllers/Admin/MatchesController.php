<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Matching\Enums\ReviewOutcome;
use App\Domain\Matching\Models\ReportMatch;
use App\Domain\Moderation\Actions\ReopenMatch;
use App\Domain\Moderation\Actions\ReviewMatch;
use App\Domain\Shared\Settings\Settings;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class MatchesController extends Controller
{
    public function index(Request $request, Settings $settings): View
    {
        $tab = in_array($request->query('tab'), ['review', 'strong', 'all'], true) ? (string) $request->query('tab') : 'review';
        $high = $settings->int('matching.high_confidence');

        $matches = ReportMatch::query()
            ->with(['lost.owner', 'found.owner'])
            ->when($tab === 'review', fn ($q) => $q->where('needs_review', true))
            ->when($tab === 'strong', fn ($q) => $q->where('score', '>=', $high))
            ->orderByDesc('needs_review')
            ->orderByDesc('score')
            ->paginate(15)
            ->withQueryString();

        return view('admin.matches', [
            'matches' => $matches,
            'tab' => $tab,
            'high' => $high,
            'counts' => [
                'review' => ReportMatch::query()->where('needs_review', true)->count(),
                'strong' => ReportMatch::query()->where('score', '>=', $high)->count(),
                'all' => ReportMatch::query()->count(),
            ],
        ]);
    }

    public function review(Request $request, ReportMatch $reportMatch, ReviewMatch $review): RedirectResponse
    {
        $validated = $request->validate(['outcome' => ['required', ReviewOutcome::rule()]]);

        $review($request->user(), $reportMatch, ReviewOutcome::from($validated['outcome']));

        return back()->with('status', 'Review saved.');
    }

    public function reopen(Request $request, ReportMatch $reportMatch, ReopenMatch $reopen): RedirectResponse
    {
        $reopen($request->user(), $reportMatch);

        return back()->with('status', 'Match shown to the owner again.');
    }
}
