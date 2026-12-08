<?php

declare(strict_types=1);

namespace App\Domain\Matching\Notifications;

use App\Domain\Matching\Models\ReportMatch;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class PotentialMatchFoundForFinder extends Notification implements ShouldQueue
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
            ->subject('Someone may be looking for the item you found')
            ->line('We found a lost report that looks like the item you found.')
            ->action('Review the possible match', $this->matchesUrl())
            ->line('If it matches, keep your verification questions secret — the owner will claim it through them.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Someone may be looking for your found item',
            'body' => 'We found a lost report that may match something you found.',
            'url' => $this->matchesUrl(),
        ];
    }

    private function matchesUrl(): string
    {
        return route('reports.matches', [
            'report' => $this->match->loadMissing('found')->found->public_id,
        ]);
    }
}
