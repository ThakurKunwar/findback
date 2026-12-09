<?php

declare(strict_types=1);

use App\Domain\Claims\Actions\ApproveClaim;
use App\Domain\Claims\Actions\CompleteHandover;
use App\Domain\Claims\Actions\RejectClaim;
use App\Domain\Claims\Actions\SubmitClaim;
use App\Domain\Claims\Data\ClaimData;
use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Claims\Models\Claim;
use App\Domain\Claims\Notifications\ClaimDecisionMade;
use App\Domain\Claims\Notifications\ClaimReceived;
use App\Domain\Identity\Models\User;
use App\Domain\Reports\Enums\ReportStatus;
use App\Domain\Reports\Models\Report;
use App\Domain\Shared\Exceptions\BusinessRule;
use Illuminate\Support\Facades\Notification;

/**
 * @return array{0: Report, 1: User}
 */
function foundItemWithFinder(): array
{
    $finder = User::factory()->create();
    $report = Report::factory()->found()->for($finder, 'owner')->create();

    return [$report, $finder];
}

function answersFor(Report $report, string $suffix = ''): ClaimData
{
    $answers = [];

    foreach ($report->questions as $position => $question) {
        $answers[$question->id] = 'answer '.($position + 1).$suffix;
    }

    return new ClaimData($answers, 'It is mine');
}

it('records a claim with similarity scores and tells the finder', function (): void {
    Notification::fake();
    [$report, $finder] = foundItemWithFinder();
    $claimant = User::factory()->create();

    $claim = app(SubmitClaim::class)($claimant, $report, answersFor($report));

    expect($claim->status)->toBe(ClaimStatus::Pending)
        ->and($claim->answers)->toHaveCount(3)
        ->and($claim->answers->first()->similarity)->toBe(100);

    Notification::assertSentTo($finder, ClaimReceived::class);
});

it('stores both sides of the answers encrypted', function (): void {
    [$report] = foundItemWithFinder();
    app(SubmitClaim::class)(User::factory()->create(), $report, answersFor($report));

    expect(DB::table('claim_answers')->value('answer'))->not->toBe('answer 1');
});

it('does not let you claim your own find', function (): void {
    [$report, $finder] = foundItemWithFinder();

    app(SubmitClaim::class)($finder, $report, answersFor($report));
})->throws(BusinessRule::class);

it('allows one claim per person per item', function (): void {
    [$report] = foundItemWithFinder();
    $claimant = User::factory()->create();
    app(SubmitClaim::class)($claimant, $report, answersFor($report));

    app(SubmitClaim::class)($claimant, $report, answersFor($report));
})->throws(BusinessRule::class, 'already submitted');

it('requires every question to be answered', function (): void {
    [$report] = foundItemWithFinder();
    $first = $report->questions->first();

    app(SubmitClaim::class)(User::factory()->create(), $report, new ClaimData([$first->id => 'only one']));
})->throws(BusinessRule::class, 'every verification question');

it('cannot claim a lost report or a closed item', function (): void {
    $lost = Report::factory()->lost()->create();
    $closed = Report::factory()->found()->status(ReportStatus::Closed)->create();

    expect(fn () => app(SubmitClaim::class)(User::factory()->create(), $lost, new ClaimData([])))->toThrow(BusinessRule::class)
        ->and(fn () => app(SubmitClaim::class)(User::factory()->create(), $closed, new ClaimData([])))->toThrow(BusinessRule::class);
});

it('pauses a claimant after too many recent rejections', function (): void {
    $claimant = User::factory()->create();

    Claim::factory()->count(3)->create([
        'claimant_id' => $claimant->id,
        'status' => ClaimStatus::Rejected,
        'decided_at' => now()->subHour(),
    ]);

    [$report] = foundItemWithFinder();

    app(SubmitClaim::class)($claimant, $report, answersFor($report));
})->throws(BusinessRule::class, 'Too many');

it('approves one claim, supersedes the rest and issues a handover code', function (): void {
    Notification::fake();
    [$report, $finder] = foundItemWithFinder();
    $winner = app(SubmitClaim::class)(User::factory()->create(), $report, answersFor($report));
    $other = app(SubmitClaim::class)(User::factory()->create(), $report, answersFor($report, ' x'));

    $approved = app(ApproveClaim::class)($finder, $winner);

    expect($approved->status)->toBe(ClaimStatus::Approved)
        ->and($approved->handover_code)->toMatch('/^\d{6}$/')
        ->and($report->fresh()->status)->toBe(ReportStatus::ClaimInProgress)
        ->and($other->fresh()->status)->toBe(ClaimStatus::Superseded);

    Notification::assertSentTo($winner->claimant, ClaimDecisionMade::class);
});

it('reopens the item when an approved claim is rejected', function (): void {
    Notification::fake();
    [$report, $finder] = foundItemWithFinder();
    $claim = app(SubmitClaim::class)(User::factory()->create(), $report, answersFor($report));
    app(ApproveClaim::class)($finder, $claim);

    app(RejectClaim::class)($finder, $claim->fresh(), 'Wrong person');

    expect($report->fresh()->status)->toBe(ReportStatus::Open)
        ->and($claim->fresh()->handover_code)->toBeNull();
});

it('completes the handover only with the right code', function (): void {
    Notification::fake();
    [$report, $finder] = foundItemWithFinder();
    $claim = app(SubmitClaim::class)(User::factory()->create(), $report, answersFor($report));
    $claim = app(ApproveClaim::class)($finder, $claim);
    $code = $claim->handover_code;
    $wrong = $code === '000000' ? '111111' : '000000';

    expect(fn () => app(CompleteHandover::class)($finder, $claim->fresh(), $wrong))->toThrow(BusinessRule::class);
    expect($claim->fresh()->handover_attempts)->toBe(1)
        ->and($report->fresh()->status)->toBe(ReportStatus::ClaimInProgress);

    app(CompleteHandover::class)($finder, $claim->fresh(), $code);

    expect($claim->fresh()->status)->toBe(ClaimStatus::Completed)
        ->and($report->fresh()->status)->toBe(ReportStatus::Resolved);
});

it('locks the handover after too many wrong codes', function (): void {
    Notification::fake();
    [$report, $finder] = foundItemWithFinder();
    $claim = app(SubmitClaim::class)(User::factory()->create(), $report, answersFor($report));
    $claim = app(ApproveClaim::class)($finder, $claim);
    $wrong = $claim->handover_code === '000000' ? '111111' : '000000';

    foreach (range(1, 5) as $ignored) {
        expect(fn () => app(CompleteHandover::class)($finder, $claim->fresh(), $wrong))->toThrow(BusinessRule::class);
    }

    // Even the right code no longer works.
    expect(fn () => app(CompleteHandover::class)($finder, $claim->fresh(), (string) $claim->handover_code))
        ->toThrow(BusinessRule::class, 'Too many');
});

it('shows claimants the questions but never the finder answers', function (): void {
    [$report] = foundItemWithFinder();
    $claimant = User::factory()->create();

    $this->actingAs($claimant)->get(route('claims.create', $report))
        ->assertOk()
        ->assertSee('Question 1 only the owner knows?')
        ->assertDontSee('answer 1');
});

it('keeps a claim private to its two participants', function (): void {
    Notification::fake();
    [$report, $finder] = foundItemWithFinder();
    $claim = app(SubmitClaim::class)(User::factory()->create(), $report, answersFor($report));
    $stranger = User::factory()->create();

    $this->actingAs($stranger)->get(route('claims.show', $claim))->assertForbidden();
    $this->actingAs($claim->claimant)->get(route('claims.show', $claim))->assertOk();
    $this->actingAs($finder)->get(route('claims.show', $claim))->assertOk()->assertSee('Compare the answers');
});

it('only lets the finder decide', function (): void {
    Notification::fake();
    [$report] = foundItemWithFinder();
    $claim = app(SubmitClaim::class)(User::factory()->create(), $report, answersFor($report));

    $this->actingAs($claim->claimant)->post(route('claims.approve', $claim))->assertForbidden();
    $this->actingAs(User::factory()->create())->post(route('claims.approve', $claim))->assertForbidden();
});

it('opens chat only after approval', function (): void {
    Notification::fake();
    [$report, $finder] = foundItemWithFinder();
    $claim = app(SubmitClaim::class)(User::factory()->create(), $report, answersFor($report));

    $this->actingAs($finder)->get(route('claims.show', $claim))->assertDontSee('Only you two can read this');

    app(ApproveClaim::class)($finder, $claim);

    $this->actingAs($finder)->get(route('claims.show', $claim->fresh()))->assertSee('Only you two can read this');
});
