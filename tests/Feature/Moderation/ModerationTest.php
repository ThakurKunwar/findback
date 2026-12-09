<?php

declare(strict_types=1);

use App\Domain\Identity\Models\User;
use App\Domain\Reports\Enums\FlagReason;
use App\Domain\Reports\Enums\ReportStatus;
use App\Domain\Reports\Models\Report;
use App\Domain\Reports\Models\ReportFlag;
use App\Domain\Shared\Models\AuditLog;

it('lets a verified user flag a listing once', function (): void {
    $report = Report::factory()->create();
    $reporter = User::factory()->create();

    $this->actingAs($reporter)->post(route('reports.flag', $report), ['reason' => 'spam'])->assertRedirect();
    $this->actingAs($reporter)->post(route('reports.flag', $report), ['reason' => 'spam'])->assertSessionHasErrors('domain');

    expect(ReportFlag::query()->count())->toBe(1)
        ->and($report->fresh()->flags_count)->toBe(1);
});

it('does not let owners flag their own listing', function (): void {
    $report = Report::factory()->create();

    $this->actingAs($report->owner)->post(route('reports.flag', $report), ['reason' => 'spam'])->assertForbidden();
});

it('lets a moderator remove a flagged report and resolves its flags', function (): void {
    $report = Report::factory()->create();
    ReportFlag::query()->create(['report_id' => $report->id, 'user_id' => User::factory()->create()->id, 'reason' => FlagReason::Spam]);
    $moderator = User::factory()->moderator()->create();

    $this->actingAs($moderator)->post(route('admin.reports.hide', $report), ['reason' => 'Spam'])->assertRedirect();

    expect($report->fresh()->status)->toBe(ReportStatus::Rejected)
        ->and(ReportFlag::query()->whereNull('resolved_at')->count())->toBe(0)
        ->and(AuditLog::query()->where('action', 'report.hidden')->count())->toBe(1);
});

it('blocks normal users from moderation actions', function (): void {
    $report = Report::factory()->create();

    $this->actingAs(User::factory()->create())->post(route('admin.reports.hide', $report))->assertForbidden();
});
