<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exceptions;

final class InvalidImage extends DomainRuleViolation
{
    public function __construct()
    {
        parent::__construct('That file could not be read as an image. Please upload a JPG, PNG or WebP photo.');
    }
}
