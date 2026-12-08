<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Models;

use Database\Factories\LocationFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A two-level place tree: a city (parent_id null) and its areas.
 *
 * @property int $id
 * @property int|null $parent_id
 * @property string $name
 * @property string $slug
 */
#[UseFactory(LocationFactory::class)]
class Location extends Model
{
    use HasFactory;

    protected $fillable = ['parent_id', 'slug', 'name', 'type', 'latitude', 'longitude'];

    /**
     * @return BelongsTo<Location, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<Location, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** The id of the city this place belongs to (itself, when it is a city). */
    public function cityId(): int
    {
        return $this->parent_id ?? $this->id;
    }

    public function isCity(): bool
    {
        return $this->parent_id === null;
    }

    /**
     * Ids of this place and everything under it. For an area this is just itself.
     *
     * @return list<int>
     */
    public function selfAndDescendantIds(): array
    {
        if (! $this->isCity()) {
            return [$this->id];
        }

        /** @var list<int> $childIds */
        $childIds = self::query()->where('parent_id', $this->id)->pluck('id')->map(
            static fn (mixed $id): int => (int) $id
        )->all();

        return [$this->id, ...$childIds];
    }

    public function displayName(): string
    {
        return $this->isCity() ? $this->name : $this->name.', '.$this->parent->name;
    }
}
