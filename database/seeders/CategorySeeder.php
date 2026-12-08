<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Catalog\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['phones', 'Phones & tablets', '📱'],
            ['wallets', 'Wallets & purses', '👛'],
            ['keys', 'Keys', '🔑'],
            ['bags', 'Bags & luggage', '🎒'],
            ['documents', 'Documents & ID cards', '🪪'],
            ['electronics', 'Electronics', '💻'],
            ['jewellery', 'Jewellery & watches', '⌚'],
            ['clothing', 'Clothing & accessories', '🧥'],
            ['glasses', 'Glasses', '👓'],
            ['pets', 'Pets', '🐕'],
            ['vehicles', 'Bikes & vehicle items', '🚲'],
            ['other', 'Other', '📦'],
        ];

        foreach ($categories as $order => [$slug, $name, $icon]) {
            Category::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'icon' => $icon, 'sort_order' => $order, 'is_active' => true],
            );
        }
    }
}
