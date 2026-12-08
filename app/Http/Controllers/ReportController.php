<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Claims\Models\Claim;
use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Reports\Actions\CloseReport;
use App\Domain\Reports\Actions\FlagReport;
use App\Domain\Reports\Actions\RenewReport;
use App\Domain\Reports\Enums\FlagReason;
use App\Domain\Reports\Models\Report;
use App\Http\Requests\Reports\FlagReportRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class ReportController extends Controller
{
    public function show(Request $request, Report $report, ?string $slug = null): View|RedirectResponse
    {
        Gate::authorize('view', $report);

        // One canonical URL per report (good for search engines and sharing).
        if ($slug !== $report->slug) {
            return redirect()->to($report->url(), 301);
        }

        $report->load(['category', 'location.parent', 'media', 'owner']);

        $user = $request->user();

        // 1. Fetch the user's claim first (if they have one)
        $myClaim = $user === null ? null : Claim::query()
            ->where('report_id', $report->id)
            ->where('claimant_id', $user->id)
            ->first();

        // 2. Can they claim? Only if they are logged in, DON'T already have a claim, and the Gate allows it.
        $canClaim = $user !== null && !$myClaim && Gate::forUser($user)->allows('claim', $report);

        return view('reports.show', [
            'report' => $report,
            'isOwner' => $user !== null && $report->isOwnedBy($user),
            'canClaim' => $canClaim,
            'canFlag' => $user !== null && Gate::forUser($user)->allows('flag', $report),
            'myClaim' => $myClaim,
            'activeClaims' => ($user !== null && $report->isOwnedBy($user))
                ? $report->claims()->whereIn('status', [ClaimStatus::Pending->value, ClaimStatus::Approved->value])->count()
                : 0,
            'flagReasons' => FlagReason::cases(),
        ]);
    }

    public function poster(Report $report): View
    {
        // Only the owner of a lost report prints its poster.
        Gate::authorize('viewMatches', $report);

        $report->load(['category', 'location.parent', 'media']);

        return view('reports.poster', ['report' => $report]);
    }

    public function mine(Request $request): View
    {
        $reports = Report::query()
            ->where('user_id', $request->user()->id)
            ->with(['category', 'location.parent', 'media'])
            ->withCount(['claims as active_claims_count' => fn($q) => $q->whereIn('status', [ClaimStatus::Pending->value, ClaimStatus::Approved->value])])
            ->latest('id')
            ->paginate(15);

        return view('reports.mine', ['reports' => $reports]);
    }

    public function close(Request $request, Report $report, CloseReport $close): RedirectResponse
    {
        Gate::authorize('close', $report);

        $close($request->user(), $report);

        return redirect()->route('reports.mine')->with('status', 'Report closed.');
    }

    public function renew(Request $request, Report $report, RenewReport $renew): RedirectResponse
    {
        Gate::authorize('renew', $report);

        $renew($request->user(), $report);

        return back()->with('status', 'Report renewed. It will stay visible for another ' . config('findback.reports.expires_after_days') . ' days.');
    }

    public function flag(FlagReportRequest $request, Report $report, FlagReport $flag): RedirectResponse
    {
        Gate::authorize('flag', $report);

        $flag(
            $request->user(),
            $report,
            FlagReason::from((string) $request->validated('reason')),
            $request->validated('details') !== null ? (string) $request->validated('details') : null,
        );

        return back()->with('status', 'Thank you. A moderator will take a look.');
    }
}
