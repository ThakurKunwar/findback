<?php

declare(strict_types=1);

namespace App\Domain\Shared\Audit;

use App\Domain\Shared\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Records security-relevant actions. Called from inside Actions so the entry
 * commits (or rolls back) together with the change it describes.
 */
final class Audit
{
    /**
     * @param  array<string, scalar|null>  $meta
     */
    public function record(string $action, ?Model $subject = null, ?Model $actor = null, array $meta = []): void
    {
        AuditLog::query()->create([
            'actor_id' => $actor?->getKey(),
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'meta' => $meta === [] ? null : $meta,
            'ip_address' => request()->ip(),
        ]);
    }
}
