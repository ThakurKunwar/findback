<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Support\Models\SupportTicket;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class SupportController extends Controller
{
    public function index(): View
    {
        $tickets = SupportTicket::with('user')->latest()->paginate(20);

        return view('admin.support.index', compact('tickets'));
    }

    public function update(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $request->validate([
            'status' => ['required', 'in:open,resolved'],
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $ticket->update([
            'status' => $request->input('status'),
            'admin_note' => $request->input('admin_note'),
            'resolved_at' => $request->input('status') === 'resolved' ? now() : null,
        ]);

        return back()->with('status', 'Ticket updated.');
    }
}
