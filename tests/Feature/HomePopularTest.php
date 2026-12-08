<?php

declare(strict_types=1);

use App\Domain\Catalog\Models\Category;
use App\Domain\Reports\Models\Report;

it('shows the most posted categories and hides empty ones', function (): void {
    $busy = Category::factory()->create(['name' => 'Busy things', 'slug' => 'busy']);
    $quiet = Category::factory()->create(['name' => 'Quiet things', 'slug' => 'quiet']);
    Category::factory()->create(['name' => 'Empty things', 'slug' => 'empty']);

    Report::factory()->count(3)->create(['category_id' => $busy->id]);
    Report::factory()->create(['category_id' => $quiet->id]);

    $this->get('/')->assertSee('Busy things')->assertSee('Quiet things')->assertDontSee('Empty things');
});
