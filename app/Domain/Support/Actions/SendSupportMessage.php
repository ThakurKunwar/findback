<?php

declare(strict_types=1);

namespace App\Domain\Support\Actions;

use App\Domain\Support\Models\SupportTicket;
use App\Mail\SupportTicketMail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

final readonly class SendSupportMessage
{
    public function __invoke(array $data, string $ipAddress): void
    {
        // 1. Save to DB instantly
        $ticket = SupportTicket::create([
            'id' => (string) Str::ulid(),
            'user_id' => Auth::id(),
            'name' => $data['name'],
            'email' => $data['email'],
            'message' => $data['message'],
            'ip_address' => $ipAddress,
        ]);

        // 2. Queue the email. The user doesn't wait for SMTP.
        Mail::to(config('mail.from.address'))->queue(new SupportTicketMail($ticket));
    }
}
