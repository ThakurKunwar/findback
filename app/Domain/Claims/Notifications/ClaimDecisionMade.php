<?php

declare(strict_types=1);

namespace App\Domain\Claims\Notifications;

use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Claims\Models\Claim;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Sent to the claimant when the finder approves or rejects their claim. */
final class ClaimDecisionMade extends Notification implements ShouldQueue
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
        $mail = (new MailMessage())->subject($this->title());

        return $this->approved()
            ? $mail->line('You can now message the finder and arrange the handover.')
                ->line('Show your handover code in person when you collect the item.')
                ->action('Open your claim', route('claims.show', ['claim' => $this->claim]))
            : $mail->line('The finder could not confirm that this item is yours.')
                ->action('View claim', route('claims.show', ['claim' => $this->claim]));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title(),
            'body' => $this->approved() ? 'Open the claim to chat and see your handover code.' : 'Open the claim for details.',
            'url' => route('claims.show', ['claim' => $this->claim]),
        ];
    }

    private function approved(): bool
    {
        return $this->claim->status === ClaimStatus::Approved;
    }

    private function title(): string
    {
        return $this->approved() ? 'Your claim was approved' : 'Your claim was not approved';
    }
}
