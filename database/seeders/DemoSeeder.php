<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Location;
use App\Domain\Identity\Models\User;
use App\Domain\Reports\Models\Report;
use Illuminate\Database\Seeder;

/**
 * Local-only sample data. Never run in production.
 *   admin@findback.test / password   (admin)
 *   finder@findback.test / password
 *   owner@findback.test  / password
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Demo Admin', 'email' => 'admin@findback.test']);
        $finder = User::factory()->create(['name' => 'Demo Finder', 'email' => 'finder@findback.test']);
        $owner = User::factory()->create(['name' => 'Demo Owner', 'email' => 'owner@findback.test']);

        $categories = Category::query()->get();
        $areas = Location::query()->whereNotNull('parent_id')->get();

        foreach (range(1, 8) as $i) {
            Report::factory()->found()
                ->for($finder, 'owner')
                ->state(fn (): array => [
                    'category_id' => $categories->random()->id,
                    'location_id' => $areas->random()->id,
                    'title' => fake()->randomElement(['Black wallet', 'Set of keys', 'Blue backpack', 'Silver watch', 'Grey phone']).' #'.$i,
                ])
                ->create();
        }

        foreach (range(1, 5) as $i) {
            Report::factory()->lost()
                ->for($owner, 'owner')
                ->state(fn (): array => [
                    'category_id' => $categories->random()->id,
                    'location_id' => $areas->random()->id,
                ])
                ->create();
        }

        unset($admin);
    }
}
