<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Reports\Models\ReportMedia;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves private photos. Two independent gates: the URL must carry a valid
 * signature (route middleware) and the viewer must be allowed to see the
 * report the photo belongs to.
 */
final class MediaController extends Controller
{
    public function show(ReportMedia $media): StreamedResponse
    {
        Gate::authorize('view', $media->loadMissing('report')->report);

        return Storage::disk('local')->response($media->path, null, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
