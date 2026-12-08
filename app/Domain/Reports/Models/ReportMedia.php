<?php

declare(strict_types=1);

namespace App\Domain\Reports\Models;

use App\Domain\Shared\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

/**
 * A photo. The file lives on the private disk; the only way to read it is a
 * short-lived signed URL that also passes the report's view policy.
 *
 * @property int $id
 * @property string $public_id
 * @property int $report_id
 * @property string $path
 * @property int $position
 */
class ReportMedia extends Model
{
    use HasPublicId;

    protected $table = 'report_media';

    protected $fillable = ['report_id', 'path', 'size_bytes', 'width', 'height', 'position'];

    /**
     * @return BelongsTo<Report, $this>
     */
    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function url(): string
    {
        return URL::temporarySignedRoute('media.show', now()->addHour(), ['media' => $this->public_id]);
    }
}
