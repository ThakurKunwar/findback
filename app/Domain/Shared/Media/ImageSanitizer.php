<?php

declare(strict_types=1);

namespace App\Domain\Shared\Media;

use App\Domain\Shared\Exceptions\InvalidImage;
use GdImage;
use Illuminate\Http\UploadedFile;

/**
 * Turns an uploaded photo into a safe, small JPEG.
 *
 * Re-encoding from decoded pixels removes everything that is not pixels:
 * EXIF (GPS coordinates, phone model, timestamps), embedded thumbnails,
 * comments, and any payload hidden after the image data. A phone photo of a
 * found wallet would otherwise tell strangers exactly where the finder lives.
 *
 * Requires the GD extension (exif is optional and only used for rotation).
 */
final class ImageSanitizer
{
    private const JPEG_QUALITY = 85;

    /**
     * @return array{contents: string, width: int, height: int}
     */
    public function sanitize(UploadedFile $file, int $maxEdge): array
    {
        $path = $file->getRealPath();

        // 1. Check dimensions BEFORE allocating memory
        $sizeInfo = @getimagesize($path);
        if ($sizeInfo === false) {
            throw new InvalidImage();
        }

        // 2. Reject absurdly large images (e.g., anything over 8000x8000)
        if ($sizeInfo[0] > 8000 || $sizeInfo[1] > 8000) {
            throw new InvalidImage('Image dimensions are too large.');
        }

        $raw = file_get_contents($path);

        if ($raw === false || $raw === '') {
            throw new InvalidImage();
        }

        $source = @imagecreatefromstring($raw);

        if (! $source instanceof GdImage) {
            throw new InvalidImage();
        }

        $source = $this->applyOrientation($source, (string) $path);

        [$width, $height] = [imagesx($source), imagesy($source)];
        $scale = min(1.0, $maxEdge / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        // Flatten transparency onto white so PNGs do not turn black.
        imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        imagejpeg($canvas, null, self::JPEG_QUALITY);
        $contents = (string) ob_get_clean();

        if ($contents === '') {
            throw new InvalidImage();
        }

        return ['contents' => $contents, 'width' => $newWidth, 'height' => $newHeight];
    }

    private function applyOrientation(GdImage $image, string $path): GdImage
    {
        if (! function_exists('exif_read_data') || $path === '') {
            return $image;
        }

        $exif = @exif_read_data($path);
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);

        return $rotated instanceof GdImage ? $rotated : $image;
    }
}
