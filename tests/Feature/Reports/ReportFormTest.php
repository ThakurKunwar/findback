<?php

declare(strict_types=1);

use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Location;
use App\Domain\Identity\Models\User;
use App\Domain\Matching\Jobs\FindMatchesJob;
use App\Domain\Reports\Enums\ReportStatus;
use App\Domain\Reports\Enums\ReportType;
use App\Domain\Reports\Models\Report;
use App\Livewire\ReportForm;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function validLostForm(): array
{
    return [
        'title' => 'Black leather wallet',
        'categoryId' => (string) Category::factory()->create()->id,
        'locationId' => (string) Location::factory()->area()->create()->id,
        'description' => 'Black leather wallet with a brass zip, lost near the bus stop.',
        'occurredOn' => now()->toDateString(),
    ];
}

it('publishes a lost report and queues match finding', function (): void {
    Queue::fake();
    $user = User::factory()->create();

    $component = Livewire::actingAs($user)->test(ReportForm::class, ['type' => 'lost']);

    foreach (validLostForm() as $field => $value) {
        $component->set($field, $value);
    }

    $component->call('save')->assertHasNoErrors();

    $report = Report::query()->firstOrFail();

    expect($report->type)->toBe(ReportType::Lost)
        ->and($report->status)->toBe(ReportStatus::Open)
        ->and($report->user_id)->toBe($user->id)
        ->and($report->slug)->toBe('black-leather-wallet')
        ->and($report->expires_at)->not->toBeNull();

    Queue::assertPushed(FindMatchesJob::class);
});

it('requires verification questions for a found item', function (): void {
    Queue::fake();
    $component = Livewire::actingAs(User::factory()->create())->test(ReportForm::class, ['type' => 'found']);

    foreach (validLostForm() as $field => $value) {
        $component->set($field, $value);
    }

    $component->call('save')->assertHasErrors(['questions.0.prompt', 'questions.0.answer']);

    expect(Report::query()->count())->toBe(0);
});

it('stores a found item with private verification questions', function (): void {
    Queue::fake();
    $component = Livewire::actingAs(User::factory()->create())->test(ReportForm::class, ['type' => 'found']);

    foreach (validLostForm() as $field => $value) {
        $component->set($field, $value);
    }

    $component->call('addQuestion')->call('addQuestion');

    foreach ([0, 1, 2] as $i) {
        $component->set("questions.{$i}.prompt", "What is detail number {$i}?")
            ->set("questions.{$i}.answer", "secret {$i}");
    }

    $component->call('save')->assertHasNoErrors();

    $report = Report::query()->firstOrFail();

    expect($report->questions()->count())->toBe(3)
        ->and($report->questions()->first()->answer)->toBe('secret 0');

    // Encrypted at rest: the raw column is not the plain answer.
    $raw = DB::table('report_verification_questions')->value('answer');
    expect($raw)->not->toBe('secret 0');
});

it('re-encodes photos and stores them privately', function (): void {
    Queue::fake();
    Storage::fake('local');
    $component = Livewire::actingAs(User::factory()->create())->test(ReportForm::class, ['type' => 'lost']);

    foreach (validLostForm() as $field => $value) {
        $component->set($field, $value);
    }

    $component->set('photos', [UploadedFile::fake()->image('wallet.png', 1200, 900)])->call('save')->assertHasNoErrors();

    $media = Report::query()->firstOrFail()->media()->firstOrFail();

    Storage::disk('local')->assertExists($media->path);
    expect($media->path)->toEndWith('.jpg')
        ->and($media->width)->toBeLessThanOrEqual(1600);
});

it('rejects non-image uploads', function (): void {
    Queue::fake();
    $component = Livewire::actingAs(User::factory()->create())->test(ReportForm::class, ['type' => 'lost']);

    foreach (validLostForm() as $field => $value) {
        $component->set($field, $value);
    }

    $component->set('photos', [UploadedFile::fake()->create('payload.php', 10, 'application/x-php')])
        ->assertHasErrors('photos.0');
});

it('does not let one user edit another user\'s report', function (): void {
    $report = Report::factory()->create();

    Livewire::actingAs(User::factory()->create())
        ->test(ReportForm::class, ['report' => $report])
        ->assertForbidden();
});

it('lets the owner edit and keeps a canonical slug', function (): void {
    Queue::fake();
    $report = Report::factory()->create(['title' => 'Old title', 'slug' => 'old-title']);

    Livewire::actingAs($report->owner)
        ->test(ReportForm::class, ['report' => $report])
        ->set('title', 'Brand new title')
        ->call('save')
        ->assertHasNoErrors();

    expect($report->fresh()->slug)->toBe('brand-new-title');
});
