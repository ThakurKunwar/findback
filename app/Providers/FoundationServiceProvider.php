<?php

declare(strict_types=1);

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

/**
 * Project-wide safety defaults, kept out of AppServiceProvider so they are
 * easy to find, review and change in one place.
 */
final class FoundationServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $isProduction = $this->app->isProduction();

        // Outside production: lazy loading (N+1), silently discarded
        // attributes and missing attributes throw instead of hiding bugs.
        // In production they are tolerated so one slip never takes the site down.
        Model::shouldBeStrict(! $isProduction);

        // Immutable dates cannot be changed by accident in a shared variable.
        Date::use(CarbonImmutable::class);

        // `migrate:fresh`, `db:wipe` and friends refuse to run in production.
        DB::prohibitDestructiveCommands($isProduction);

        if ($isProduction) {
            URL::forceHttps();
        }

        Password::defaults(
            static fn (): ?Password => $isProduction
                ? Password::min(12)->uncompromised()
                : null
        );
    }
}
