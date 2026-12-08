<?php

declare(strict_types=1);

namespace App\Domain\Claims\Models;

use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Claims\Enums\RiskLevel;
use App\Domain\Claims\Policies\ClaimPolicy;
use App\Domain\Identity\Models\User;
use App\Domain\Reports\Models\Report;
use App\Domain\Shared\Casts\PlainText;
use App\Domain\Shared\Concerns\HasPublicId;
use Database\Factories\ClaimFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $public_id
 * @property int $report_id
 * @property int $claimant_id
 * @property ClaimStatus $status
 * @property string|null $message
 * @property string|null $handover_code
 * @property int $handover_attempts
 */
#[UseFactory(ClaimFactory::class)]
#[UsePolicy(ClaimPolicy::class)]
class Claim extends Model
{
    use HasFactory;
    use HasPublicId;

    protected $fillable = ['report_id', 'claimant_id', 'message'];

    /** The handover code is a credential: never serialize it by accident. */
    protected $hidden = ['handover_code'];

    protected function casts(): array
    {
        return [
            'status' => ClaimStatus::class,
            'message' => PlainText::class,
            'decision_note' => PlainText::class,
            'handover_code' => 'encrypted',
            'decided_at' => 'datetime',
            'completed_at' => 'datetime',
            'risk_score' => 'integer',
            'risk_level' => RiskLevel::class,
            'risk_reasons' => 'array',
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
    public function claimant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'claimant_id');
    }

    /**
     * @return HasMany<ClaimAnswer, $this>
     */
    public function answers(): HasMany
    {
        return $this->hasMany(ClaimAnswer::class);
    }

    /**
     * @return HasMany<ClaimMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(ClaimMessage::class)->orderBy('id');
    }

    public function isClaimedBy(User $user): bool
    {
        return (int) $this->claimant_id === (int) $user->id;
    }

    /**
     * Mark every message from the OTHER party as read by this viewer.
     * Returns the number of messages marked read.
     */
    public function markOtherPartyMessagesRead(User $reader): int
    {
        return ClaimMessage::query()
            ->where('claim_id', $this->id)
            ->where('sender_id', '!=', $reader->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }
}
