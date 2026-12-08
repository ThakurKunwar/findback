<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Claims\Models\Claim;
use App\Domain\Identity\Models\User;
use App\Domain\Moderation\Queries\AttentionQueue;
use App\Domain\Reports\Enums\ReportStatus;
use App\Domain\Reports\Enums\ReportType;
use App\Domain\Reports\Models\Report;
use App\Domain\Shared\Models\AuditLog;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

final class DashboardController extends Controller
{
    public function __invoke(AttentionQueue $queue): View
    {
        $found = Report::query()->where('type', ReportType::Found->value)->count();
        $returned = Report::query()->where('type', ReportType::Found->value)->where('status', ReportStatus::Resolved->value)->count();

        $logs = AuditLog::query()->latest('id')->limit(8)->get();
        $rate = $found === 0 ? 0 : min(100, round(($returned / $found) * 100));

        return view('admin.dashboard', [
            'attention' => collect($queue->items())->sortByDesc('count')->values(),
            'stats' => [
                ['People', User::query()->count()],
                ['Live reports', Report::query()->publiclyVisible()->count()],
                ['Pending claims', Claim::query()->where('status', ClaimStatus::Pending->value)->count()],
                ['Return rate', $rate . '%'],
            ],
            'logs' => $logs,
            'actors' => User::query()->whereIn('id', $logs->pluck('actor_id')->filter())->pluck('name', 'id'),
        ]);
    }
}
