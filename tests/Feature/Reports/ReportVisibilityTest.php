<?php

declare(strict_types=1);

use App\Domain\Identity\Models\User;
use App\Domain\Reports\Enums\ReportStatus;
use App\Domain\Reports\Models\Report;
use App\Domain\Reports\Models\ReportMedia;
use Illuminate\Support\Facades\Storage;

it('shows open reports to guests', function (): void {
    $report = Report::factory()->create(['title' => 'Blue umbrella', 'slug' => 'blue-umbrella']);

    $this->get($report->url())->assertOk()->assertSee('Blue umbrella');
});

it('redirects to the canonical slug', function (): void {
    $report = Report::factory()->create(['slug' => 'right-slug']);

    $this->get(route('reports.show', ['report' => $report, 'slug' => 'wrong']))->assertRedirect($report->url());
});

it('hides non-public reports from everyone but the owner and moderators', function (): void {
    $report = Report::factory()->status(ReportStatus::Closed)->create();

    $this->get($report->url())->assertForbidden();
    $this->actingAs(User::factory()->create())->get($report->url())->assertForbidden();
    $this->actingAs($report->owner)->get($report->url())->assertOk();
    $this->actingAs(User::factory()->moderator()->create())->get($report->url())->assertOk();
});

it('never uses the numeric id in a public URL', function (): void {
    $report = Report::factory()->create();

    expect($report->url())->toContain($report->public_id)->not->toContain('/reports/'.$report->id.'/');
});

it('serves photos only through a signed url', function (): void {
    Storage::fake('local');
    $report = Report::factory()->create();
    Storage::disk('local')->put('report-media/1/a.jpg', 'jpegbytes');
    $media = ReportMedia::query()->create([
        'report_id' => $report->id, 'path' => 'report-media/1/a.jpg', 'size_bytes' => 9, 'width' => 10, 'height' => 10, 'position' => 0,
    ]);

    $this->get(route('media.show', $media->public_id))->assertForbidden();
    $this->get($media->url())->assertOk();
});

it('does not serve photos of a non-public report to strangers even with a valid signature', function (): void {
    Storage::fake('local');
    $report = Report::factory()->status(ReportStatus::Closed)->create();
    Storage::disk('local')->put('report-media/1/b.jpg', 'jpegbytes');
    $media = ReportMedia::query()->create([
        'report_id' => $report->id, 'path' => 'report-media/1/b.jpg', 'size_bytes' => 9, 'width' => 10, 'height' => 10, 'position' => 0,
    ]);

    $this->get($media->url())->assertForbidden();
    $this->actingAs($report->owner)->get($media->url())->assertOk();
});

it('lets the owner close a report and blocks strangers', function (): void {
    $report = Report::factory()->create();

    $this->actingAs(User::factory()->create())->post(route('reports.close', $report))->assertForbidden();
    $this->actingAs($report->owner)->post(route('reports.close', $report))->assertRedirect(route('reports.mine'));

    expect($report->fresh()->status)->toBe(ReportStatus::Closed);
});

it('expires reports past their date and renews them', function (): void {
    $report = Report::factory()->create(['expires_at' => now()->subDay()]);

    $this->artisan('reports:expire')->assertSuccessful();
    expect($report->fresh()->status)->toBe(ReportStatus::Expired);

    $this->actingAs($report->owner)->post(route('reports.renew', $report));
    expect($report->fresh()->status)->toBe(ReportStatus::Open)
        ->and($report->fresh()->expires_at->isFuture())->toBeTrue();
});
