<?php

declare(strict_types=1);

use App\Domain\Claims\Actions\ApproveClaim;
use App\Domain\Claims\Actions\RejectClaim;
use App\Domain\Claims\Actions\SubmitClaim;
use App\Domain\Claims\Data\ClaimData;
use App\Domain\Claims\Enums\RiskLevel;
use App\Domain\Identity\Models\User;
use App\Domain\Matching\Models\ReportMatch;
use App\Domain\Reports\Models\Report;
use App\Domain\Shared\Exceptions\BusinessRule;
use Illuminate\Support\Facades\Notification;

function claimOn(Report $report, User $claimant, string $wrong = ''): \App\Domain\Claims\Models\Claim
{
    $answers = [];

    foreach ($report->questions as $position => $question) {
        $answers[$question->id] = $wrong !== '' ? $wrong : 'answer '.($position + 1);
    }

    return app(SubmitClaim::class)($claimant, $report, new ClaimData($answers));
}

it('rates matching answers from an older account as low risk', function (): void {
    Notification::fake();
    $report = Report::factory()->found()->create();
    $claimant = User::factory()->create(['created_at' => now()->subMonths(3)]);

    $claim = claimOn($report, $claimant);

    expect($claim->risk_level)->toBe(RiskLevel::Low)
        ->and($claim->risk_score)->toBeLessThan(35);
});

it('rates wrong answers from a brand-new account as high risk and explains why', function (): void {
    Notification::fake();
    $report = Report::factory()->found()->create();

    $claim = claimOn($report, User::factory()->create(), 'zzz');

    expect($claim->risk_level)->toBe(RiskLevel::High)
        ->and(collect($claim->risk_reasons)->where('good', false)->pluck('label')->implode(' '))->toContain('very different');
});

it('lowers risk when the claimant has a strong matching lost report', function (): void {
    Notification::fake();
    $found = Report::factory()->found()->create();
    $claimant = User::factory()->create(['created_at' => now()->subMonths(3)]);
    $lost = Report::factory()->lost()->for($claimant, 'owner')->create();
    ReportMatch::query()->create(['lost_report_id' => $lost->id, 'found_report_id' => $found->id, 'score' => 92, 'reasons' => ['Same category']]);

    $claim = claimOn($found, $claimant);

    expect(collect($claim->risk_reasons)->where('good', true)->pluck('label')->implode(' '))->toContain('lost report matches');
});

it('makes the finder confirm before approving a high-risk claim', function (): void {
    Notification::fake();
    $report = Report::factory()->found()->create();
    $claim = claimOn($report, User::factory()->create(), 'zzz');

    expect(fn () => app(ApproveClaim::class)($report->owner, $claim->fresh()))->toThrow(BusinessRule::class, 'warning signs');

    $approved = app(ApproveClaim::class)($report->owner, $claim->fresh(), true);

    expect($approved->status->value)->toBe('approved');
});

it('flags a strong match for review when the finder rejects that claimant', function (): void {
    Notification::fake();
    $found = Report::factory()->found()->create();
    $claimant = User::factory()->create(['created_at' => now()->subMonths(3)]);
    $lost = Report::factory()->lost()->for($claimant, 'owner')->create();
    $match = ReportMatch::query()->create(['lost_report_id' => $lost->id, 'found_report_id' => $found->id, 'score' => 90, 'reasons' => ['Same category']]);

    $claim = claimOn($found, $claimant);
    app(RejectClaim::class)($found->owner, $claim->fresh(), 'Not convinced');

    expect($match->fresh()->needs_review)->toBeTrue();
});
