<?php

declare(strict_types=1);

namespace App\Domain\Reports\Support;

use App\Domain\Identity\Models\User;
use App\Domain\Reports\Data\ReportData;
use App\Domain\Reports\Enums\ReportStatus;
use App\Domain\Reports\Enums\ReportType;
use App\Domain\Reports\Models\Report;
use App\Domain\Shared\Exceptions\BusinessRule;
use App\Domain\Shared\Settings\Settings;
use Illuminate\Support\Str;

/**
 * Checks a report before it is saved.
 *
 * Blocks (with a clear message): phone numbers and email addresses in public
 * text, posting too fast, and near-duplicate reports by the same person.
 * Flags for a moderator (does not block): links, shouting in capitals.
 */
final readonly class ReportRiskAssessor
{
    public function __construct(private Settings $settings) {}

    /**
     * @return list<string> Flags for the moderator (empty = clean)
     *
     * @throws BusinessRule
     */
    public function inspect(User $owner, ReportType $type, ReportData $data, ?Report $existing = null): array
    {
        $text = implode("\n", array_filter([$data->title, $data->description, $data->locationHint, $data->brand, $data->color]));

        if (self::containsContactDetails($text)) {
            throw BusinessRule::because('Please remove phone numbers and email addresses. Contact details are shared only after a claim is approved.');
        }

        if (! $existing instanceof Report) {
            $this->assertNotTooFast($owner);
            $this->assertNotDuplicate($owner, $type, $data);
        }

        $flags = [];

        if (preg_match('~(https?://|www\.)\S+~i', $text) === 1) {
            $flags[] = 'contains_link';
        }

        $letters = (int) preg_match_all('/\p{L}/u', $text);
        $upper = (int) preg_match_all('/\p{Lu}/u', $text);

        if ($letters >= 20 && ($upper / $letters) > 0.7) {
            $flags[] = 'shouting';
        }

        return $flags;
    }

    public static function containsContactDetails(string $text): bool
    {
        if (preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $text) === 1) {
            return true;
        }

        // Nine or more digits in a row (allowing spaces, dashes, brackets) reads as a phone number.
        // Dates such as 2026-12-04 have only eight and pass.
        preg_match_all('/\+?\d[\d\s().\-]{7,}\d/', $text, $matches);

        foreach ($matches[0] as $candidate) {
            if (strlen((string) preg_replace('/\D/', '', $candidate)) >= 9) {
                return true;
            }
        }

        return false;
    }

    private function assertNotTooFast(User $owner): void
    {
        $recent = Report::query()->where('user_id', $owner->id)->where('created_at', '>=', now()->subHour())->count();

        if ($recent >= $this->settings->int('reports.max_per_hour')) {
            throw BusinessRule::because('You are posting very quickly. Please wait a little before posting again.', 429);
        }
    }

    private function assertNotDuplicate(User $owner, ReportType $type, ReportData $data): void
    {
        $candidates = Report::query()
            ->where('user_id', $owner->id)
            ->where('type', $type->value)
            ->where('category_id', $data->categoryId)
            ->where('location_id', $data->locationId)
            ->whereIn('status', [ReportStatus::Open->value, ReportStatus::ClaimInProgress->value])
            ->where('created_at', '>=', now()->subDays(7))
            ->pluck('title');

        foreach ($candidates as $title) {
            similar_text(Str::lower((string) $title), Str::lower($data->title), $percent);

            if ($percent >= 80) {
                throw BusinessRule::because('You already posted something very similar. Edit that report instead.');
            }
        }
    }
}
