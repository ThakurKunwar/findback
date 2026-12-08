<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Catalog\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Creates a city by default; ->area() makes an area inside a new city,
 * ->area($city) inside an existing one.
 *
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    protected $model = Location::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->city();

        return [
            'parent_id' => null,
            'slug' => str($name)->slug()->toString().'-'.fake()->unique()->numberBetween(1, 99999),
            'name' => $name,
            'type' => 'city',
        ];
    }

    public function area(?Location $city = null): static
    {
        return $this->state(fn (): array => [
            'parent_id' => $city?->id ?? Location::factory(),
            'type' => 'area',
        ]);
    }
}
