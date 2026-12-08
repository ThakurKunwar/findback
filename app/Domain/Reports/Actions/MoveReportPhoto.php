<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Reports\Models\ReportMedia;
use Illuminate\Support\Facades\DB;

/**
 * Moves a photo one step earlier (-1) or later (+1) by swapping positions with
 * its neighbour. Position 0 is the cover photo shown on cards.
 */
final class MoveReportPhoto
{
    public function __invoke(ReportMedia $media, int $direction): void
    {
        DB::transaction(function () use ($media, $direction): void {
            $siblings = ReportMedia::query()
                ->where('report_id', $media->report_id)
                ->orderBy('position')
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->values();

            $index = $siblings->search(static fn (ReportMedia $m): bool => $m->id === $media->id);

            if ($index === false) {
                return;
            }

            $target = $index + ($direction < 0 ? -1 : 1);

            if ($target < 0 || $target >= $siblings->count()) {
                return;
            }

            $order = $siblings->all();
            [$order[$index], $order[$target]] = [$order[$target], $order[$index]];

            // Rewrite as 0..n so positions never drift or collide.
            foreach ($order as $position => $item) {
                if ($item->position !== $position) {
                    $item->update(['position' => $position]);
                }
            }
        });
    }
}
