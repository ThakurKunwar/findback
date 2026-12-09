<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
 * Feature tests boot the framework and use a fresh database. Unit and
 * Architecture tests stay framework-free and fast.
 */

pest()->extend(Tests\TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(Tests\TestCase::class)
    ->use(DatabaseTruncation::class)
    ->in('Integration');
