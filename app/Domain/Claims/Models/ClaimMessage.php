<?php

declare(strict_types=1);

namespace App\Domain\Claims\Models;

use App\Domain\Identity\Models\User;
use App\Domain\Shared\Casts\PlainText;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $claim_id
 * @property int $sender_id
 * @property string $body
 */
class ClaimMessage extends Model
{
    protected $fillable = ['claim_id', 'sender_id', 'body'];

    protected function casts(): array
    {
        return ['body' => PlainText::class, 'read_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<Claim, $this>
     */
    public function claim(): BelongsTo
    {
        return $this->belongsTo(Claim::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
