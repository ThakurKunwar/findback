<?php

declare(strict_types=1);

namespace App\Domain\Support\Actions;

use Illuminate\Support\Facades\Mail;

final readonly class SendSupportMessage
{
    public function __invoke(array $data): void
    {
        // In a real app, you'd use a Mailable class here.
        // For now, we'll send a simple raw email to the admin.

        $adminEmail = config('mail.from.address'); // or your specific support email

        Mail::raw("From: {$data['name']} ({$data['email']})\n\nMessage:\n{$data['message']}", function ($message) use ($adminEmail, $data) {
            $message->to($adminEmail)
                ->subject("Support Request from {$data['name']}")
                ->replyTo($data['email'], $data['name']);
        });
    }
}
