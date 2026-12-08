<?php

declare(strict_types=1);

use App\Domain\Identity\Models\User;
use App\Domain\Reports\Models\Report;

it('lets the owner of a lost report open a printable poster', function (): void {
    $report = Report::factory()->lost()->create(['title' => 'Green umbrella', 'slug' => 'green-umbrella']);

    $this->actingAs($report->owner)->get(route('reports.poster', $report))
        ->assertOk()
        ->assertSee('LOST')
        ->assertSee('Green umbrella');
});

it('keeps posters away from strangers and found items', function (): void {
    $lost = Report::factory()->lost()->create();
    $found = Report::factory()->found()->create();

    $this->actingAs(User::factory()->create())->get(route('reports.poster', $lost))->assertForbidden();
    $this->actingAs($found->owner)->get(route('reports.poster', $found))->assertForbidden();
});

it('renders the main pages without errors', function (): void {
    $report = Report::factory()->create();

    $this->get('/')->assertOk()->assertSee('Get it back.');
    $this->get(route('login'))->assertOk()->assertSee('Welcome back');
    $this->get(route('register'))->assertOk()->assertSee('Create account');
    $this->get(route('reports.index'))->assertOk();
    $this->get($report->url())->assertOk();
    $this->get('/definitely-not-a-page')->assertNotFound()->assertSee('Page not found');
});
