<?php

declare(strict_types=1);

namespace App\Domain\Matching\Models;

use App\Domain\Matching\Enums\DismissReason;
use App\Domain\Matching\Enums\MatchBand;
use App\Domain\Matching\Enums\MatchStatus;
use App\Domain\Matching\Enums\ReviewOutcome;
use App\Domain\Reports\Models\Report;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $lost_report_id
 * @property int $found_report_id
 * @property int $score
 * @property list<string> $reasons
 * @property MatchStatus $status
 */
class ReportMatch extends Model
{
    protected $table = 'report_matches';

    protected $fillable = ['lost_report_id', 'found_report_id', 'score', 'reasons', 'conflicts', 'status'];

    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'reasons' => 'array',
            'status' => MatchStatus::class,
            'conflicts' => 'array',
            'dismiss_reason' => DismissReason::class,
            'needs_review' => 'boolean',
            'reviewed_at' => 'datetime',
            'review_outcome' => ReviewOutcome::class,
        ];
    }

    /**
     * @return BelongsTo<Report, $this>
     */
    public function lost(): BelongsTo
    {
        return $this->belongsTo(Report::class, 'lost_report_id');
    }

    /**
     * @return BelongsTo<Report, $this>
     */
    public function found(): BelongsTo
    {
        return $this->belongsTo(Report::class, 'found_report_id');
    }

    public function band(int $highFrom): MatchBand
    {
        return MatchBand::fromScore($this->score, $highFrom);
    }
}
