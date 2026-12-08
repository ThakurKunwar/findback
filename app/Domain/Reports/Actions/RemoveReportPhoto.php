<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Reports\Models\ReportMedia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class RemoveReportPhoto
{
    public function __invoke(ReportMedia $media): void
    {
        $path = $media->path;

        DB::transaction(function () use ($media, $path): void {
            $media->delete();

            // Deleted only after commit: a rollback restores the row, and the
            // file it points to must still be there.
            DB::afterCommit(static fn () => Storage::disk('local')->delete($path));
        });
    }
}
