<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Identity\Models\User;
use App\Domain\Shared\Models\AuditLog;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class ActivityController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $logs = AuditLog::query()
            ->when($search !== '', fn ($q) => $q->where('action', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.activity', [
            'logs' => $logs,
            'search' => $search,
            'actors' => User::query()->whereIn('id', $logs->pluck('actor_id')->filter())->pluck('name', 'id'),
        ]);
    }
}
