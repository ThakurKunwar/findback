<?php

declare(strict_types=1);

namespace App\Domain\Shared\Settings;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Product numbers an admin may change without a deploy.
 *
 * Every setting has a default in config/findback.php; a stored value (set from
 * the admin panel) wins. Only the keys below can be stored, with hard limits,
 * so a typo in the admin panel can never break matching or claims.
 */
final class Settings
{
    private const CACHE_KEY = 'findback.settings';

    /**
     * @var array<string, array{label: string, hint: string, min: int, max: int, group: string}>
     */
    public const DEFINITIONS = [
        'matching.threshold' => ['label' => 'Lowest match score we suggest', 'hint' => 'Below this, a pair is never shown to the owner.', 'min' => 20, 'max' => 90, 'group' => 'Matching'],
        'matching.high_confidence' => ['label' => 'Strong match from', 'hint' => 'Dismissing a match this strong is sent to admin review.', 'min' => 60, 'max' => 100, 'group' => 'Matching'],
        'matching.window_days' => ['label' => 'Days to look ahead for a match', 'hint' => 'How long after a loss a found item can still match.', 'min' => 3, 'max' => 120, 'group' => 'Matching'],
        'reports.expires_after_days' => ['label' => 'Days a report stays live', 'hint' => 'Owners can renew it.', 'min' => 7, 'max' => 365, 'group' => 'Reports'],
        'reports.max_per_hour' => ['label' => 'Reports one person can post per hour', 'hint' => 'Stops spam and bulk posting.', 'min' => 1, 'max' => 50, 'group' => 'Reports'],
        'claims.max_rejected_in_window' => ['label' => 'Rejected claims before a pause', 'hint' => 'Counted inside the pause window below.', 'min' => 1, 'max' => 20, 'group' => 'Claims'],
        'claims.cooldown_hours' => ['label' => 'Pause window (hours)', 'hint' => 'How long a paused claimant waits.', 'min' => 1, 'max' => 168, 'group' => 'Claims'],
        'claims.risk_medium_from' => ['label' => 'Medium risk from (score)', 'hint' => 'Claim risk is scored 0 to 100.', 'min' => 10, 'max' => 90, 'group' => 'Claims'],
        'claims.risk_high_from' => ['label' => 'High risk from (score)', 'hint' => 'Finders must confirm before approving.', 'min' => 20, 'max' => 100, 'group' => 'Claims'],
    ];

    public function int(string $key): int
    {
        $stored = $this->stored()[$key] ?? null;

        return $stored !== null ? (int) $stored : config()->integer('findback.'.$key);
    }

    public function set(string $key, int $value): void
    {
        $definition = self::DEFINITIONS[$key] ?? throw new InvalidArgumentException("Unknown setting {$key}");

        $value = max($definition['min'], min($definition['max'], $value));

        Setting::query()->updateOrCreate(['key' => $key], ['value' => (string) $value]);
        DB::afterCommit(static fn () => Cache::forget(self::CACHE_KEY));
    }

    /**
     * @return array<string, int>
     */
    public function all(): array
    {
        $values = [];

        foreach (array_keys(self::DEFINITIONS) as $key) {
            $values[$key] = $this->int($key);
        }

        return $values;
    }

    /**
     * @return array<string, string>
     */
    private function stored(): array
    {
        /** @var array<string, string> $stored */
        $stored = Cache::rememberForever(self::CACHE_KEY, static fn (): array => Setting::query()->pluck('value', 'key')->all());

        return $stored;
    }
}
