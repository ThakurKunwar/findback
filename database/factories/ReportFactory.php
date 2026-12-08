<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Location;
use App\Domain\Identity\Models\User;
use App\Domain\Reports\Enums\ReportStatus;
use App\Domain\Reports\Enums\ReportType;
use App\Domain\Reports\Models\Report;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    protected $model = Report::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->words(3, true);

        return [
            'user_id' => User::factory(),
            'type' => ReportType::Lost,
            'status' => ReportStatus::Open,
            'category_id' => Category::factory(),
            'location_id' => Location::factory()->area(),
            'title' => $title,
            'slug' => str($title)->slug()->toString(),
            'description' => fake()->sentence(12),
            'color' => fake()->safeColorName(),
            'brand' => null,
            'location_hint' => null,
            'occurred_on' => now()->subDays(fake()->numberBetween(0, 5))->toDateString(),
            'published_at' => now(),
            'expires_at' => now()->addDays(90),
        ];
    }

    public function lost(): static
    {
        return $this->state(fn (): array => ['type' => ReportType::Lost]);
    }

    /** A found report always carries its private verification questions. */
    public function found(int $questions = 3): static
    {
        return $this->state(fn (): array => ['type' => ReportType::Found])
            ->afterCreating(function (Report $report) use ($questions): void {
                foreach (range(1, $questions) as $position) {
                    $report->questions()->create([
                        'prompt' => "Question {$position} only the owner knows?",
                        'answer' => "answer {$position}",
                        'position' => $position - 1,
                    ]);
                }
            });
    }

    public function status(ReportStatus $status): static
    {
        return $this->state(fn (): array => ['status' => $status]);
    }
}
