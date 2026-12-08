<?php

declare(strict_types=1);

namespace App\Domain\Reports\Models;

use App\Domain\Identity\Models\User;
use App\Domain\Reports\Enums\FlagReason;
use App\Domain\Shared\Casts\PlainText;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $report_id
 * @property FlagReason $reason
 */
class ReportFlag extends Model
{
    protected $fillable = ['report_id', 'user_id', 'reason', 'details'];

    protected function casts(): array
    {
        return [
            'reason' => FlagReason::class,
            'details' => PlainText::class,
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Report, $this>
     */
    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
