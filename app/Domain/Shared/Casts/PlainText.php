<?php

declare(strict_types=1);

namespace App\Domain\Shared\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * A column that holds user-written plain text (titles, descriptions, messages).
 *
 * Strips markup and control characters and normalizes whitespace on every
 * write path (form, seeder, import, tinker), and stores an empty result as
 * null. The rule is about what the column may contain, not about one route.
 *
 * This does NOT replace output escaping. Blade's {{ }} still escapes on
 * render; this only keeps junk out of the database.
 *
 * @implements CastsAttributes<string|null, string|null>
 */
final class PlainText implements CastsAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : (string) $value;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return self::clean($value);
    }

    public static function clean(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $text = strip_tags((string) $value);
        $text = str_replace(["\r\n", "\r", "\t"], ["\n", "\n", ' '], $text);

        // Drop control characters, keeping newlines.
        $text = preg_replace('/[^\P{C}\n]+/u', '', $text) ?? $text;
        $text = preg_replace('/ {2,}/', ' ', $text) ?? $text;
        $text = preg_replace('/ *\n */', "\n", $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;
        $text = trim($text);

        return $text === '' ? null : $text;
    }
}
