<?php

declare(strict_types=1);

namespace App\Domain\Claims\Models;

use App\Domain\Reports\Models\VerificationQuestion;
use App\Domain\Shared\Casts\PlainText;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $claim_id
 * @property int $question_id
 * @property string $answer
 * @property int $similarity
 */
class ClaimAnswer extends Model
{
    protected $fillable = ['claim_id', 'question_id', 'answer', 'similarity'];

    protected $hidden = ['answer'];

    protected function casts(): array
    {
        return [
            // The claimant's answer is also a guess at a secret: keep it encrypted.
            'answer' => 'encrypted',
            'similarity' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Claim, $this>
     */
    public function claim(): BelongsTo
    {
        return $this->belongsTo(Claim::class);
    }

    /**
     * @return BelongsTo<VerificationQuestion, $this>
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(VerificationQuestion::class, 'question_id');
    }
}
