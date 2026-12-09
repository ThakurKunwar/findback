<?php

declare(strict_types=1);

namespace App\Domain\Reports\Policies;

use App\Domain\Identity\Models\User;
use App\Domain\Reports\Enums\ReportStatus;
use App\Domain\Reports\Enums\ReportType;
use App\Domain\Reports\Models\Report;

/**
 * Who may do what with a report. Anything not allowed here is denied; no
 * controller or component decides access on its own.
 */
final class ReportPolicy
{
    /** Guests may see public reports; non-public ones only their owner and moderators. */
    public function view(?User $user, Report $report): bool
    {
        if ($report->status->isPubliclyVisible()) {
            return true;
        }

        return $user instanceof User && ($report->isOwnedBy($user) || $user->canModerate());
    }

    public function create(User $user): bool
    {
        return $user->hasVerifiedEmail();
    }

    public function update(User $user, Report $report): bool
    {
        return $report->isOwnedBy($user)
            && in_array($report->status, [ReportStatus::Open, ReportStatus::Expired], true);
    }

    public function close(User $user, Report $report): bool
    {
        return $report->isOwnedBy($user) && ! $report->status->isTerminal();
    }

    public function renew(User $user, Report $report): bool
    {
        if (! $report->isOwnedBy($user)) {
            return false;
        }

        if ($report->status === ReportStatus::Expired) {
            return true;
        }

        // Open reports can only be renewed shortly before they expire.
        return $report->status === ReportStatus::Open
            && $report->expires_at !== null
            && $report->expires_at->lte(now()->addDays(config()->integer('findback.reports.renew_window_days')));
    }

    public function claim(User $user, Report $report): bool
    {
        return $user->hasVerifiedEmail()
            && $report->type === ReportType::Found
            && $report->status === ReportStatus::Open
            && ! $report->isOwnedBy($user);
    }

    public function flag(User $user, Report $report): bool
    {
        return $user->hasVerifiedEmail()
            && $report->status->isPubliclyVisible()
            && ! $report->isOwnedBy($user);
    }

    public function viewMatches(User $user, Report $report): bool
    {
        return $report->isOwnedBy($user);
    }

    public function poster(User $user, Report $report): bool
    {
        return $report->isOwnedBy($user) && $report->type === ReportType::Lost;
    }
}
