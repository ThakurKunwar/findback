<?php

declare(strict_types=1);

/*
 * Architecture rules. They fail the build when the structure drifts, so the
 * conventions in docs/conventions.md do not depend on every reviewer
 * remembering them.
 *
 * Ratchet gradually: add a rule when a convention is settled, never delete one
 * to make a build pass.
 */

arch('PHP basics')->preset()->php();

arch('security basics')->preset()->security();

arch('domain code declares strict types')
    ->expect('App\Domain')
    ->toUseStrictTypes();

arch('domain code does not depend on the delivery layer')
    ->expect('App\Domain')
    ->not->toUse(['App\Http', 'Livewire']);

arch('controllers do not talk to the database directly')
    ->expect('App\Http\Controllers')
    ->not->toUse(['Illuminate\Support\Facades\DB']);

arch('enums are backed enums')
    ->expect('App\Domain\Reports\Enums')
    ->toBeStringBackedEnums();

arch('domain exceptions extend the domain base')
    ->expect('App\Domain\Shared\Exceptions')
    ->classes()
    ->toExtend('App\Domain\Shared\Exceptions\DomainRuleViolation')
    ->ignoring('App\Domain\Shared\Exceptions\DomainRuleViolation');
