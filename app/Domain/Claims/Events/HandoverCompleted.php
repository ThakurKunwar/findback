<?php

declare(strict_types=1);

namespace App\Domain\Claims\Events;

use App\Domain\Claims\Models\Claim;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

final class HandoverCompleted implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public readonly Claim $claim) {}
}
