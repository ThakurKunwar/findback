<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Claims\Enums\RiskLevel;
use App\Domain\Claims\Models\Claim;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Oversight only. Moderators see who claimed what and why it looks risky, but
 * never the private answers; deciding stays with the finder.
 */
final class ClaimsController extends Controller
{
    public function index(Request $request): View
    {
        $status = ClaimStatus::tryFrom((string) $request->query('status', ''));
        $risk = RiskLevel::tryFrom((string) $request->query('risk', ''));

        $claims = Claim::query()
            ->with(['claimant', 'report.owner'])
            ->when($status, fn ($q) => $q->where('status', $status->value))
            ->when($risk, fn ($q) => $q->where('risk_level', $risk->value))
            ->orderByDesc('risk_score')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.claims', ['claims' => $claims, 'status' => $status, 'risk' => $risk]);
    }
}
