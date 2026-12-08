<?php

declare(strict_types=1);

namespace App\Domain\Reports\Models;

use App\Domain\Shared\Casts\PlainText;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A question only the true owner could answer, with the finder's answer.
 * The answer is encrypted at rest and never sent to a claimant.
 *
 * @property int $id
 * @property int $report_id
 * @property string $prompt
 * @property string $answer
 */
class VerificationQuestion extends Model
{
    protected $table = 'report_verification_questions';

    protected $fillable = ['report_id', 'prompt', 'answer', 'position'];

    /** Keep the secret out of casts to arrays/JSON by accident. */
    protected $hidden = ['answer'];

    protected function casts(): array
    {
        return [
            'prompt' => PlainText::class,
            'answer' => 'encrypted',
        ];
    }

    /**
     * @return BelongsTo<Report, $this>
     */
    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }
}
