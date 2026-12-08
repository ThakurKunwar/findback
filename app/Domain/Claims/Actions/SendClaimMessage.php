<?php

declare(strict_types=1);

namespace App\Domain\Claims\Actions;

use App\Domain\Claims\Models\Claim;
use App\Domain\Claims\Models\ClaimMessage;
use App\Domain\Claims\Notifications\NewChatMessage;
use App\Domain\Identity\Models\User;
use App\Domain\Shared\Casts\PlainText;
use App\Domain\Shared\Exceptions\BusinessRule;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

final class SendClaimMessage
{
    private const PER_MINUTE = 20;
    private const MAX_LENGTH = 1000;
    private const PREVIEW_LENGTH = 80;

    public function __invoke(User $sender, Claim $claim, string $body): ClaimMessage
    {
        $clean = PlainText::clean($body);

        if ($clean === null) {
            throw BusinessRule::because('Write a message first.');
        }

        if (mb_strlen($clean) > self::MAX_LENGTH) {
            throw BusinessRule::because(
                'Messages must be ' . self::MAX_LENGTH . ' characters or fewer.',
            );
        }

        $key = "claim-message:{$sender->id}:{$claim->id}";

        if (RateLimiter::tooManyAttempts($key, self::PER_MINUTE)) {
            throw BusinessRule::because('You are sending messages too quickly. Please wait a moment.', 429);
        }

        RateLimiter::hit($key, 60);

        $message = ClaimMessage::query()->create([
            'claim_id' => $claim->id,
            'sender_id' => $sender->id,
            'body' => $clean,
        ]);

        $this->notifyRecipient($claim, $sender, $clean);

        return $message;
    }

    /**
     * Notify the OTHER party (never the sender). Debounced: if the recipient
     * already has an unread NewChatMessage for this claim, we UPDATE it with
     * the latest preview instead of stacking a second notification.
     *
     * Race note: two simultaneous sends may both pass the `first()` check
     * before either writes. Result: recipient gets one extra notification.
     * Acceptable — a DB lock costs more than it saves at this scale.
     */
    private function notifyRecipient(Claim $claim, User $sender, string $body): void
    {
        try {
            $claim->loadMissing('report');

            $recipient = $claim->isClaimedBy($sender)
                ? $claim->report->owner
                : $claim->claimant;

            if (! $recipient instanceof User) {
                return;
            }

            $preview = Str::limit($body, self::PREVIEW_LENGTH);
            $title = 'New message from ' . Str::before($sender->name, ' ');

            $existing = $recipient->unreadNotifications()
                ->where('type', NewChatMessage::class)
                ->where('data->claim_id', $claim->id)
                ->first();

            if ($existing instanceof \Illuminate\Notifications\DatabaseNotification) {
                // Update the preview in place — the notification stays in its
                // original position in the list (sorted by created_at), but
                // its body reflects the latest message.
                $existing->update([
                    'data' => array_merge($existing->data, [
                        'title' => $title,
                        'body' => $preview,
                    ]),
                ]);

                return;
            }

            $recipient->notify(new NewChatMessage(
                $claim,
                Str::before($sender->name, ' '),
                $preview,
            ));
        } catch (\Throwable $e) {
            Log::warning('Failed to dispatch chat notification', [
                'claim_id' => $claim->id,
                'sender_id' => $sender->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
