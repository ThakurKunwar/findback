<?php

declare(strict_types=1);

namespace App\Domain\Moderation\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Shared\Audit\Audit;
use App\Domain\Shared\Exceptions\BusinessRule;
use App\Domain\Shared\Settings\Settings;
use Illuminate\Support\Facades\DB;

final readonly class UpdateSettings
{
    public function __construct(private Settings $settings, private Audit $audit) {}

    /**
     * @param  array<string, int>  $values
     */
    public function __invoke(User $admin, array $values): void
    {
        if (($values['claims.risk_high_from'] ?? PHP_INT_MAX) <= ($values['claims.risk_medium_from'] ?? 0)) {
            throw BusinessRule::because('High risk must start above medium risk.');
        }

        if (($values['matching.high_confidence'] ?? PHP_INT_MAX) < ($values['matching.threshold'] ?? 0)) {
            throw BusinessRule::because('A strong match cannot start below the lowest score we suggest.');
        }

        DB::transaction(function () use ($admin, $values): void {
            $before = $this->settings->all();
            $changed = [];

            foreach ($values as $key => $value) {
                if (isset(Settings::DEFINITIONS[$key]) && ($before[$key] ?? null) !== $value) {
                    $this->settings->set($key, $value);
                    $changed[$key] = $value;
                }
            }

            if ($changed !== []) {
                $this->audit->record('settings.updated', null, $admin, $changed);
            }
        });
    }
}
