<?php

declare(strict_types=1);

namespace App\Domain\Claims\Notifications;

use App\Domain\Claims\Models\Claim;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class HandoverCompletedNotice extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Claim $claim) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject('Item returned. Thank you!')
            ->line('The handover was confirmed and the case is closed.')
            ->action('View details', route('claims.show', ['claim' => $this->claim]));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Item returned. Thank you!',
            'body' => 'The handover was confirmed and the case is closed.',
            'url' => route('claims.show', ['claim' => $this->claim]),
        ];
    }
}
