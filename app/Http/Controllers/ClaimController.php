<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Claims\Actions\ApproveClaim;
use App\Domain\Claims\Actions\CompleteHandover;
use App\Domain\Claims\Actions\RejectClaim;
use App\Domain\Claims\Actions\SubmitClaim;
use App\Domain\Claims\Actions\WithdrawClaim;
use App\Domain\Claims\Data\ClaimData;
use App\Domain\Claims\Models\Claim;
use App\Domain\Reports\Models\Report;
use App\Http\Requests\Claims\CompleteHandoverRequest;
use App\Http\Requests\Claims\RejectClaimRequest;
use App\Http\Requests\Claims\SubmitClaimRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class ClaimController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $mine = Claim::query()
            ->where('claimant_id', $user->id)
            ->with(['report.category', 'report.location.parent', 'report.media'])
            ->latest('id')
            ->get();

        $onMyFinds = Claim::query()
            ->whereHas('report', fn ($q) => $q->where('user_id', $user->id))
            ->with(['claimant', 'report.category', 'report.location.parent', 'report.media'])
            ->latest('id')
            ->get();

        return view('claims.index', ['mine' => $mine, 'onMyFinds' => $onMyFinds]);
    }

    public function create(Report $report): View
    {
        Gate::authorize('claim', $report);

        $report->load(['category', 'location.parent', 'media']);

        return view('claims.create', [
            'report' => $report,
            // Prompts only. The finder's answers are never sent to a claimant.
            'questions' => $report->questions()->get(['id', 'prompt']),
        ]);
    }

    public function store(SubmitClaimRequest $request, Report $report, SubmitClaim $submit): RedirectResponse
    {
        Gate::authorize('claim', $report);

        /** @var array<int|string, string> $answers */
        $answers = $request->validated('answers');

        $claim = $submit($request->user(), $report, new ClaimData(
            answers: array_combine(array_map('intval', array_keys($answers)), array_values($answers)),
            message: $request->validated('message') !== null ? (string) $request->validated('message') : null,
        ));

        return redirect()->route('claims.show', $claim)->with('status', 'Claim sent. The finder will review your answers.');
    }

    public function show(Request $request, Claim $claim): View
    {
        Gate::authorize('view', $claim);

        $claim->load(['report.category', 'report.location.parent', 'report.media', 'claimant']);

        $user = $request->user();
        $isFinder = $claim->report->isOwnedBy($user);

        if ($isFinder) {
            // The only place the finder's own answers sit next to the claimant's.
            $claim->load(['answers.question']);
        }

        return view('claims.show', [
            'claim' => $claim,
            'isFinder' => $isFinder,
            'hintPercent' => config()->integer('findback.claims.similarity_hint_percent'),
        ]);
    }

    public function approve(Request $request, Claim $claim, ApproveClaim $approve): RedirectResponse
    {
        Gate::authorize('decide', $claim);

        $approve($request->user(), $claim, $request->boolean('acknowledge_risk'));

        return back()->with('status', 'Claim approved. You can now message the claimant to arrange the handover.');
    }

    public function reject(RejectClaimRequest $request, Claim $claim, RejectClaim $reject): RedirectResponse
    {
        Gate::authorize('decide', $claim);

        $reject(
            $request->user(),
            $claim,
            $request->validated('note') !== null ? (string) $request->validated('note') : null,
        );

        return redirect()->route('claims.index')->with('status', 'Claim rejected.');
    }

    public function withdraw(Request $request, Claim $claim, WithdrawClaim $withdraw): RedirectResponse
    {
        Gate::authorize('withdraw', $claim);

        $withdraw($request->user(), $claim);

        return redirect()->route('claims.index')->with('status', 'Claim withdrawn.');
    }

    public function complete(CompleteHandoverRequest $request, Claim $claim, CompleteHandover $complete): RedirectResponse
    {
        Gate::authorize('complete', $claim);

        $complete($request->user(), $claim, (string) $request->validated('code'));

        return redirect()->route('claims.show', $claim)->with('status', 'Handover confirmed. The case is closed. Thank you!');
    }
}
