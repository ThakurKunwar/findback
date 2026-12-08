<?php

declare(strict_types=1);

namespace App\Domain\Matching\Notifications;

use App\Domain\Matching\Models\ReportMatch;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class PotentialMatchFound extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public ReportMatch $match) {}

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
            ->subject('A found item may be yours')
            ->line('Someone reported an item that looks like the one you lost.')
            ->action('Review possible matches', $this->matchesUrl())
            ->line('You decide whether it is yours. The finder will ask you to prove it.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'A found item may be yours',
            'body' => 'We found a possible match for one of your lost items.',
            'url' => $this->matchesUrl(),
        ];
    }

    private function matchesUrl(): string
    {
        return route('reports.matches', ['report' => $this->match->loadMissing('lost')->lost->public_id]);
    }
}
