<?php

declare(strict_types=1);

use App\Domain\Reports\Enums\ReportStatus;
use App\Domain\Shared\Exceptions\InvalidStateTransition;

it('never allows a status to transition to itself', function (ReportStatus $status): void {
    expect($status->canTransitionTo($status))->toBeFalse();
})->with(ReportStatus::cases());

it('treats resolved and closed as terminal', function (ReportStatus $status): void {
    expect($status->isTerminal())->toBeTrue();
})->with([ReportStatus::Resolved, ReportStatus::Closed]);

it('lets a moderator restore a removed report', function (): void {
    expect(ReportStatus::Rejected->canTransitionTo(ReportStatus::Open))->toBeTrue()
        ->and(ReportStatus::Rejected->isTerminal())->toBeFalse();
});

it('only shows open and claim-in-progress reports to the public', function (): void {
    $visible = array_filter(ReportStatus::cases(), static fn (ReportStatus $s): bool => $s->isPubliclyVisible());

    expect(array_values($visible))->toBe([ReportStatus::Open, ReportStatus::ClaimInProgress]);
});

it('does not let a draft resolve directly', function (): void {
    expect(ReportStatus::Draft->canTransitionTo(ReportStatus::Resolved))->toBeFalse();
});

it('lets a moderator remove an open report', function (): void {
    expect(ReportStatus::Open->canTransitionTo(ReportStatus::Rejected))->toBeTrue();
});

it('reopens a report when its claim falls through', function (): void {
    expect(ReportStatus::ClaimInProgress->canTransitionTo(ReportStatus::Open))->toBeTrue();
});

it('throws a domain exception for an illegal transition', function (): void {
    ReportStatus::Closed->assertCanTransitionTo(ReportStatus::Open);
})->throws(InvalidStateTransition::class);

it('exposes select options', function (): void {
    expect(ReportStatus::options()[0])->toBe(['value' => 'draft', 'label' => 'Draft']);
});
