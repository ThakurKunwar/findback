<?php

declare(strict_types=1);

namespace App\Domain\Claims\Notifications;

use App\Domain\Claims\Models\Claim;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Sent to the OTHER party when a new chat message arrives on a claim.
 *
 * Database-only — chat is too noisy for email. If you later want email,
 * add a digest (one email per hour) rather than per-message.
 */
final class NewChatMessage extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Claim $claim,
        public string $senderName,
        public string $preview,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'New message from ' . $this->senderName,
            'body' => $this->preview,
            'url' => route('claims.show', ['claim' => $this->claim]),
            'claim_id' => $this->claim->id,
        ];
    }
}
