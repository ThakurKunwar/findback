<?php

declare(strict_types=1);

namespace App\Domain\Matching\Actions;

use App\Domain\Catalog\Models\Location;
use App\Domain\Matching\Contracts\MatchScorer;
use App\Domain\Matching\Enums\MatchStatus;
use App\Domain\Matching\Models\ReportMatch;
use App\Domain\Matching\Notifications\PotentialMatchFound;
use App\Domain\Matching\Notifications\PotentialMatchFoundForFinder;
use App\Domain\Reports\Enums\ReportStatus;
use App\Domain\Reports\Enums\ReportType;
use App\Domain\Reports\Models\Report;
use App\Domain\Shared\Settings\Settings;
use Illuminate\Database\Eloquent\Collection;

/**
 * Finds counterpart reports that plausibly describe the same item, scores
 * them, and stores the good ones. The owner of the lost report is told about
 * each new suggestion once.
 *
 * Candidate selection is done in SQL (category, city, date window, owner) so
 * scoring only ever sees a short list, and one user's reports never match
 * each other.
 */
final readonly class FindMatchesForReport
{
    public function __construct(private MatchScorer $scorer, private Settings $settings) {}

    /**
     * @return int Number of new suggestions created
     */
    public function __invoke(Report $report): int
    {
        if ($report->status !== ReportStatus::Open) {
            return 0;
        }

        $report->loadMissing(['location', 'owner']);

        $candidates = $this->candidates($report);
        $threshold = $this->settings->int('matching.threshold');
        $created = 0;

        foreach ($candidates as $candidate) {
            [$lost, $found] = $report->type === ReportType::Lost ? [$report, $candidate] : [$candidate, $report];

            $result = $this->scorer->score($lost, $found);

            if ($result->score < $threshold) {
                continue;
            }

            $match = ReportMatch::query()->firstOrNew([
                'lost_report_id' => $lost->id,
                'found_report_id' => $found->id,
            ]);

            $isNew = ! $match->exists;

            if ($match->exists && $match->status === MatchStatus::Dismissed) {
                continue;
            }

            $match->fill(['score' => $result->score, 'reasons' => $result->reasons, 'conflicts' => $result->conflicts]);

            if ($isNew) {
                $match->status = MatchStatus::Suggested;
            }

            $match->save();

            if ($isNew) {
                $created++;

                // Loser: "a found item may be yours."
                if ($lost->owner && ! $lost->owner->is($found->owner)) {
                    $lost->owner->notify(new PotentialMatchFound($match));
                }

                // Finder: "someone may be looking for what you found."
                if ($found->owner && ! $found->owner->is($lost->owner)) {
                    $found->owner->notify(new PotentialMatchFoundForFinder($match));
                }
            }
        }

        return $created;
    }

    /**
     * @return Collection<int, Report>
     */
    private function candidates(Report $report): Collection
    {
        $window = $this->settings->int('matching.window_days');
        $city = Location::query()->findOrFail($report->location->cityId());

        $query = Report::query()
            ->with(['location', 'owner'])
            ->where('user_id', '!=', $report->user_id)   // one user's reports never match each other
            ->where('type', $report->type->counterpart()->value)
            ->where('status', ReportStatus::Open->value)
            ->where('category_id', $report->category_id)
            ->whereIn('location_id', $city->selfAndDescendantIds())
            ->whereKeyNot($report->id);

        // A found item cannot predate the loss (one day of slack for sloppy dates).
        if ($report->type === ReportType::Lost) {
            $query->whereBetween('occurred_on', [
                $report->occurred_on->subDay()->toDateString(),
                $report->occurred_on->addDays($window)->toDateString(),
            ]);
        } else {
            $query->whereBetween('occurred_on', [
                $report->occurred_on->subDays($window)->toDateString(),
                $report->occurred_on->addDay()->toDateString(),
            ]);
        }

        return $query->limit(config()->integer('findback.matching.max_candidates'))->get();
    }
}
