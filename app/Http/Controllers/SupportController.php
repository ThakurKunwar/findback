<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Support\Actions\SendSupportMessage;
use App\Http\Requests\Support\SendSupportMessageRequest;
use Illuminate\Http\RedirectResponse;

final class SupportController extends Controller
{
    public function store(SendSupportMessageRequest $request, SendSupportMessage $send): RedirectResponse
    {
        // 1. The FormRequest has already validated the data.
        // 2. The Action handles the logic.
        $send($request->validated());

        return back()->with('status', 'Your message has been sent. We will reply shortly!');
    }
}
