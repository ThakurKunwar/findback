<?php

declare(strict_types=1);

namespace App\Domain\Claims\Data;

final readonly class ClaimData
{
    /**
     * @param  array<int, string>  $answers  Verification question id => the claimant's answer
     */
    public function __construct(
        public array $answers,
        public ?string $message = null,
    ) {}
}
