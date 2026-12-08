<?php

declare(strict_types=1);

namespace App\Domain\Shared\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Gives a model an unguessable public identifier used in URLs and APIs.
 *
 * The auto-increment `id` stays the internal primary key for joins and
 * foreign keys. Exposing it in URLs lets anyone enumerate /reports/1,
 * /reports/2, ... and makes every missing authorization check an IDOR. A ULID
 * is not a substitute for authorization, but it removes the cheap attack and
 * keeps links sortable by creation time.
 *
 * The table needs a unique, indexed `public_id` column (char(26)).
 *
 * @mixin Model
 */
trait HasPublicId
{
    public static function bootHasPublicId(): void
    {
        static::creating(static function (Model $model): void {
            if (blank($model->getAttribute('public_id'))) {
                $model->setAttribute('public_id', strtolower((string) Str::ulid()));
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }
}
