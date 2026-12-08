<?php

declare(strict_types=1);

namespace App\Domain\Claims\Notifications;

use App\Domain\Claims\Models\Claim;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Sent to the finder when someone claims their found item. */
final class ClaimReceived extends Notification implements ShouldQueue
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
            ->subject('Someone claimed an item you found')
            ->line('Review their answers to your verification questions and decide.')
            ->action('Review claim', route('claims.show', ['claim' => $this->claim]));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'New claim on an item you found',
            'body' => 'Review the answers and decide whether to approve.',
            'url' => route('claims.show', ['claim' => $this->claim]),
        ];
    }
}
