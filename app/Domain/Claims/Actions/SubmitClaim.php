<?php

declare(strict_types=1);

namespace App\Domain\Claims\Actions;

use App\Domain\Claims\Data\ClaimData;
use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Claims\Events\ClaimSubmitted;
use App\Domain\Claims\Models\Claim;
use App\Domain\Claims\Models\ClaimAnswer;
use App\Domain\Claims\Support\AnswerSimilarity;
use App\Domain\Claims\Support\ClaimRiskAssessor;
use App\Domain\Matching\Models\ReportMatch;
use App\Domain\Shared\Settings\Settings;
use App\Domain\Identity\Models\User;
use App\Domain\Reports\Enums\ReportStatus;
use App\Domain\Reports\Enums\ReportType;
use App\Domain\Reports\Models\Report;
use App\Domain\Shared\Audit\Audit;
use App\Domain\Shared\Casts\PlainText;
use App\Domain\Shared\Exceptions\BusinessRule;
use Illuminate\Support\Facades\DB;

/**
 * Submits an ownership claim on a found item.
 *
 * Rules enforced here (not in the controller, so every entry point obeys them):
 * the item must still be open, you cannot claim your own find, one claim per
 * person per item, every verification question must be answered, and a user
 * with too many recent rejections is paused.
 */
final readonly class SubmitClaim
{
    public function __construct(private Audit $audit, private ClaimRiskAssessor $riskAssessor, private Settings $settings) {}

    public function __invoke(User $claimant, Report $report, ClaimData $data): Claim
    {
        return DB::transaction(function () use ($claimant, $report, $data): Claim {
            // Lock the report so two simultaneous requests see one consistent state.
            $report = Report::query()->whereKey($report->id)->lockForUpdate()->firstOrFail();

            $this->assertClaimable($claimant, $report);

            $questions = $report->questions()->get();
            $answers = [];

            foreach ($questions as $question) {
                $given = PlainText::clean($data->answers[$question->id] ?? null);

                if ($given === null) {
                    throw BusinessRule::because('Please answer every verification question.');
                }

                $answers[$question->id] = ['text' => $given, 'similarity' => AnswerSimilarity::score($question->answer, $given)];
            }

            $matchScore = ReportMatch::query()
                ->where('found_report_id', $report->id)
                ->whereHas('lost', fn ($q) => $q->where('user_id', $claimant->id))
                ->max('score');

            $risk = $this->riskAssessor->assess(
                $claimant,
                array_values(array_map(static fn (array $a): array => ['text' => $a['text'], 'similarity' => $a['similarity']], $answers)),
                $data->message,
                $matchScore === null ? null : (int) $matchScore,
            );

            $claim = new Claim(['report_id' => $report->id, 'claimant_id' => $claimant->id, 'message' => $data->message]);
            $claim->forceFill([
                'status' => ClaimStatus::Pending,
                'risk_score' => $risk->score,
                'risk_level' => $risk->level,
                'risk_reasons' => $risk->signals,
            ])->save();

            foreach ($answers as $questionId => $answer) {
                ClaimAnswer::query()->create([
                    'claim_id' => $claim->id,
                    'question_id' => $questionId,
                    'answer' => $answer['text'],
                    'similarity' => $answer['similarity'],
                ]);
            }

            $this->audit->record('claim.submitted', $claim, $claimant, ['report_id' => $report->id]);

            ClaimSubmitted::dispatch($claim);

            return $claim;
        });
    }

    private function assertClaimable(User $claimant, Report $report): void
    {
        if ($report->type !== ReportType::Found || $report->status !== ReportStatus::Open) {
            throw BusinessRule::because('This item is no longer available to claim.');
        }

        if ($report->isOwnedBy($claimant)) {
            throw BusinessRule::because('You cannot claim an item you reported as found.');
        }

        $alreadyClaimed = Claim::query()
            ->where('report_id', $report->id)
            ->where('claimant_id', $claimant->id)
            ->exists();

        if ($alreadyClaimed) {
            throw BusinessRule::because('You have already submitted a claim for this item.');
        }

        $window = $this->settings->int('claims.cooldown_hours');
        $recentRejections = Claim::query()
            ->where('claimant_id', $claimant->id)
            ->where('status', ClaimStatus::Rejected->value)
            ->where('decided_at', '>=', now()->subHours($window))
            ->count();

        if ($recentRejections >= $this->settings->int('claims.max_rejected_in_window')) {
            throw BusinessRule::because("Too many of your recent claims were rejected. Please try again in {$window} hours.", 429);
        }
    }
}
