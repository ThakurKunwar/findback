<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        // What was unread when the page opened stays highlighted for this visit only.
        $unreadIds = $user->unreadNotifications()->pluck('id')->all();

        $notifications = $user->notifications()->paginate(20);

        // Only mark the notifications on THIS page as read — future pages stay unread.
        $pageIds = $notifications->getCollection()->pluck('id')->all();

        $user->unreadNotifications()
            ->whereKey($pageIds)
            ->update(['read_at' => now()]);

        return view('notifications.index', [
            'notifications' => $notifications,
            'unreadIds' => $unreadIds,
        ]);
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        // One UPDATE query, not a collection walk.
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }
}
