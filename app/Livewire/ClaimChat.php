<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Domain\Claims\Actions\SendClaimMessage;
use App\Domain\Claims\Models\Claim;
use App\Domain\Shared\Exceptions\DomainRuleViolation;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Private chat between the two people on an approved claim.
 *
 * Messages are loaded in batches of PER_PAGE (default 50) to keep polls
 * cheap. "Load earlier" extends the window by one batch at a time.
 *
 * Authorization is re-checked on every request (mount + hydrate + send).
 * `$claim`, `$messageCount`, `$loadedCount`, `$readonly` are `#[Locked]`
 * so Livewire rejects any attempt to swap them from the client.
 */
final class ClaimChat extends Component
{
    public const PER_PAGE = 50;

    #[Locked]
    public Claim $claim;

    public string $body = '';

    /** Total message count in the claim — used by the auto-scroll watcher. */
    #[Locked]
    public int $messageCount = 0;

    /** How many messages are currently loaded into the view. */
    #[Locked]
    public int $loadedCount = self::PER_PAGE;

    /** True when the claim is closed: chat is read-only. */
    #[Locked]
    public bool $readonly = false;

    public function mount(Claim $claim): void
    {
        Gate::authorize('viewChat', $claim);

        $claim->markOtherPartyMessagesRead(auth()->user());

        $this->messageCount = $claim->messages()->count();
        $this->readonly = ! Gate::allows('message', $claim);
    }

    public function hydrate(): void
    {
        Gate::authorize('viewChat', $this->claim);

        $this->claim->markOtherPartyMessagesRead(auth()->user());

        $this->messageCount = $this->claim->messages()->count();
        $this->readonly = ! Gate::allows('message', $this->claim);
    }

    public function loadEarlier(): void
    {
        Gate::authorize('viewChat', $this->claim);

        $this->loadedCount += self::PER_PAGE;
    }

    public function send(SendClaimMessage $send): void
    {
        Gate::authorize('message', $this->claim);

        try {
            $send(auth()->user(), $this->claim, $this->body);
            $this->reset('body');
            $this->resetErrorBag();
            $this->messageCount = $this->claim->messages()->count();
        } catch (DomainRuleViolation $violation) {
            $this->addError('body', $violation->getMessage());
        }
    }

    public function render(): View
    {
        $messages = $this->claim->messages()
            ->reorder('id', 'desc')
            ->with('sender')
            ->limit($this->loadedCount)
            ->get()
            ->reverse()
            ->values();

        return view('livewire.claim-chat', [
            'messages' => $messages,
            'hasMore' => $this->messageCount > $this->loadedCount,
            'me' => (int) auth()->id(),
        ]);
    }
}
