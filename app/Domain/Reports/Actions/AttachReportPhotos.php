<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Reports\Models\Report;
use App\Domain\Reports\Models\ReportMedia;
use App\Domain\Shared\Exceptions\BusinessRule;
use App\Domain\Shared\Media\ImageSanitizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Stores photos on the private disk after re-encoding them (EXIF stripped).
 * If anything fails, files already written are removed with the database rows.
 */
final readonly class AttachReportPhotos
{
    public function __construct(private ImageSanitizer $sanitizer) {}

    /**
     * @param  list<UploadedFile>  $files
     */
    public function __invoke(Report $report, array $files): void
    {
        if ($files === []) {
            return;
        }

        $max = config()->integer('findback.reports.max_photos');
        $existing = $report->media()->count();

        if ($existing + count($files) > $max) {
            throw BusinessRule::because("A report can have at most {$max} photos.");
        }

        $edge = config()->integer('findback.reports.photo_max_edge_px');
        $disk = Storage::disk('local');

        DB::transaction(function () use ($report, $files, $edge, $disk, $existing): void {
            foreach (array_values($files) as $index => $file) {
                $image = $this->sanitizer->sanitize($file, $edge);
                $path = sprintf('report-media/%d/%s.jpg', $report->id, strtolower((string) Str::ulid()));

                $disk->put($path, $image['contents']);
                DB::afterRollBack(static fn () => $disk->delete($path));

                ReportMedia::query()->create([
                    'report_id' => $report->id,
                    'path' => $path,
                    'size_bytes' => strlen($image['contents']),
                    'width' => $image['width'],
                    'height' => $image['height'],
                    'position' => $existing + $index,
                ]);
            }
        });
    }
}
