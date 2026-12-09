<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Moderation\Actions\ClearReportReview;
use App\Domain\Moderation\Actions\RestoreReport;
use App\Domain\Reports\Actions\DismissFlags;
use App\Domain\Reports\Actions\HideReport;
use App\Domain\Reports\Enums\ReportStatus;
use App\Domain\Reports\Enums\ReportType;
use App\Domain\Reports\Models\Report;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class ReportsController extends Controller
{
    public function index(Request $request): View
    {
        $filter = (string) $request->query('filter', '');
        $status = ReportStatus::tryFrom((string) $request->query('status', ''));
        $type = ReportType::tryFrom((string) $request->query('type', ''));
        $search = trim((string) $request->query('q', ''));

        $reports = Report::query()
            ->with(['owner', 'category', 'location.parent'])
            ->withCount(['flags as open_flags_count' => fn ($f) => $f->whereNull('resolved_at')])
            ->when($status, fn ($q) => $q->where('status', $status->value))
            ->when($type, fn ($q) => $q->where('type', $type->value))
            ->when($filter === 'flagged', fn ($q) => $q->whereHas('flags', fn ($f) => $f->whereNull('resolved_at')))
            ->when($filter === 'review', fn ($q) => $q->where('needs_review', true))
            ->when($search !== '', fn ($q) => $q->where('title', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.reports', [
            'reports' => $reports,
            'filter' => $filter,
            'status' => $status,
            'type' => $type,
            'search' => $search,
        ]);
    }

    public function hide(Request $request, Report $report, HideReport $hide): RedirectResponse
    {
        // Force the admin to type a reason (we can wire this to an Alpine modal later)
        $validated = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $hide($request->user(), $report, $validated['reason']);

        return back()->with('status', 'Report taken down.');
    }

    public function restore(Request $request, Report $report, RestoreReport $restore): RedirectResponse
    {
        $restore($request->user(), $report);

        return back()->with('status', 'Report restored.');
    }

    public function dismiss(Request $request, Report $report, DismissFlags $dismiss): RedirectResponse
    {
        $dismiss($request->user(), $report);

        return back()->with('status', 'Flags dismissed.');
    }

    public function clear(Request $request, Report $report, ClearReportReview $clear): RedirectResponse
    {
        $clear($request->user(), $report);

        return back()->with('status', 'Marked as checked.');
    }
}
