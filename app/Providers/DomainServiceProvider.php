<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Claims\Events\ClaimDecided;
use App\Domain\Claims\Events\ClaimSubmitted;
use App\Domain\Claims\Events\HandoverCompleted;
use App\Domain\Claims\Listeners\NotifyClaimantOfDecision;
use App\Domain\Claims\Listeners\NotifyFinderOfClaim;
use App\Domain\Claims\Listeners\NotifyHandoverCompleted;
use App\Domain\Identity\Models\User;
use App\Domain\Matching\Contracts\MatchScorer;
use App\Domain\Matching\Listeners\DispatchMatchFinding;
use App\Domain\Matching\Scoring\RuleBasedMatchScorer;
use App\Domain\Reports\Events\ReportPublished;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Wires the domain together: which implementation answers an interface, which
 * listener reacts to which event, and the few global gates. Everything here is
 * explicit on purpose, so "what happens when X?" has one place to look.
 */
final class DomainServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(MatchScorer::class, RuleBasedMatchScorer::class);
    }

    public function boot(): void
    {
        Event::listen(ReportPublished::class, [DispatchMatchFinding::class, 'handle']);
        Event::listen(ClaimSubmitted::class, [NotifyFinderOfClaim::class, 'handle']);
        Event::listen(ClaimDecided::class, [NotifyClaimantOfDecision::class, 'handle']);
        Event::listen(HandoverCompleted::class, [NotifyHandoverCompleted::class, 'handle']);

        Gate::define('access-admin', static fn (User $user): bool => $user->canModerate());
        Gate::define('manage-settings', static fn (User $user): bool => $user->isAdmin());
    }
}
