<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Location;
use App\Domain\Reports\Actions\AttachReportPhotos;
use App\Domain\Reports\Actions\CreateReport;
use App\Domain\Reports\Actions\MoveReportPhoto;
use App\Domain\Reports\Actions\RemoveReportPhoto;
use App\Domain\Reports\Actions\UpdateReport;
use App\Domain\Reports\Data\ReportData;
use App\Domain\Reports\Enums\ReportType;
use App\Domain\Reports\Models\Report;
use App\Domain\Shared\Exceptions\DomainRuleViolation;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * One form for creating and editing a lost or found report, with photo upload.
 * It validates and shapes input, then hands everything to Actions.
 */
#[Layout('components.layouts.app', ['title' => 'Report an item'])]
final class ReportForm extends Component
{
    use WithFileUploads;

    public ?Report $report = null;

    public string $type = 'lost';

    public string $categoryId = '';

    public string $locationId = '';

    public string $title = '';

    public string $description = '';

    public string $color = '';

    public string $brand = '';

    public string $locationHint = '';

    public string $occurredOn = '';

    /** @var list<array{prompt: string, answer: string}> */
    public array $questions = [];

    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $photos = [];

    public function mount(?Report $report = null, string $type = 'lost'): void
    {
        if ($report instanceof Report) {
            Gate::authorize('update', $report);

            $this->report = $report;
            $this->type = $report->type->value;
            $this->categoryId = (string) $report->category_id;
            $this->locationId = (string) $report->location_id;
            $this->title = $report->title;
            $this->description = $report->description;
            $this->color = (string) $report->color;
            $this->brand = (string) $report->brand;
            $this->locationHint = (string) $report->location_hint;
            $this->occurredOn = $report->occurred_on->toDateString();

            return;
        }

        abort_unless(ReportType::tryFrom($type) !== null, 404);
        Gate::authorize('create', Report::class);

        $this->type = $type;
        $this->occurredOn = now()->toDateString();

        if ($this->isFound()) {
            $this->questions = array_fill(0, config()->integer('findback.verification.min_questions'), ['prompt' => '', 'answer' => '']);
        }
    }

    public function isFound(): bool
    {
        return $this->type === ReportType::Found->value;
    }

    public function isEditing(): bool
    {
        return $this->report instanceof Report;
    }

    public function addQuestion(): void
    {
        if (count($this->questions) < config()->integer('findback.verification.max_questions')) {
            $this->questions[] = ['prompt' => '', 'answer' => ''];
        }
    }

    public function removeQuestion(int $index): void
    {
        if (count($this->questions) > config()->integer('findback.verification.min_questions')) {
            unset($this->questions[$index]);
            $this->questions = array_values($this->questions);
        }
    }

    public function removeNewPhoto(int $index): void
    {
        unset($this->photos[$index]);
        $this->photos = array_values($this->photos);
    }

    public function updatedPhotos(): void
    {
        $this->validate([
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:' . config()->integer('findback.reports.max_photo_kilobytes')],
        ]);
    }

    public function removePhoto(string $publicId, RemoveReportPhoto $remove): void
    {
        $remove($this->ownedMedia($publicId));
    }

    public function movePhoto(string $publicId, int $direction, MoveReportPhoto $move): void
    {
        $move($this->ownedMedia($publicId), $direction);
    }

    public function save(CreateReport $create, UpdateReport $update, AttachReportPhotos $attach): void
    {
        $this->validate();

        $user = auth()->user();
        $data = new ReportData(
            categoryId: (int) $this->categoryId,
            locationId: (int) $this->locationId,
            title: $this->title,
            description: $this->description,
            occurredOn: CarbonImmutable::parse($this->occurredOn),
            color: $this->color !== '' ? $this->color : null,
            brand: $this->brand !== '' ? $this->brand : null,
            locationHint: $this->locationHint !== '' ? $this->locationHint : null,
            questions: $this->isFound() && ! $this->isEditing() ? array_values($this->questions) : [],
        );

        try {
            $report = $this->report instanceof Report
                ? $update($user, $this->report, $data)
                : $create($user, ReportType::from($this->type), $data);
        } catch (DomainRuleViolation $violation) {
            $this->addError('form', $violation->getMessage());

            return;
        }

        try {
            $attach($report, array_values($this->photos));
        } catch (DomainRuleViolation $violation) {
            // The report exists; only the photos failed. Send them to fix it.
            session()->flash('status', 'Saved, but: ' . $violation->getMessage());
            $this->redirect(route('reports.edit', $report));

            return;
        }

        session()->flash('status', $this->isEditing() ? 'Report updated.' : 'Your report is live.');
        $this->redirect($report->url());
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        $existing = $this->report instanceof Report ? $this->report->media()->count() : 0;
        $remaining = max(0, config()->integer('findback.reports.max_photos') - $existing);

        $rules = [
            'categoryId' => ['required', 'integer', 'exists:categories,id'],
            'locationId' => ['required', 'integer', 'exists:locations,id'],
            'title' => ['required', 'string', 'min:3', 'max:120'],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'color' => ['nullable', 'string', 'max:40'],
            'brand' => ['nullable', 'string', 'max:80'],
            'locationHint' => ['nullable', 'string', 'max:160'],
            'occurredOn' => ['required', 'date', 'before_or_equal:today'],
            'photos' => ['array', 'max:' . $remaining],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:' . config()->integer('findback.reports.max_photo_kilobytes')],
        ];

        if ($this->isFound() && ! $this->isEditing()) {
            $rules['questions'] = ['required', 'array', 'min:' . config()->integer('findback.verification.min_questions'), 'max:' . config()->integer('findback.verification.max_questions')];
            $rules['questions.*.prompt'] = ['required', 'string', 'min:5', 'max:160'];
            $rules['questions.*.answer'] = ['required', 'string', 'min:1', 'max:300'];
        }

        return $rules;
    }

    private function ownedMedia(string $publicId): \App\Domain\Reports\Models\ReportMedia
    {
        abort_unless($this->report instanceof Report, 404);
        Gate::authorize('update', $this->report);

        return $this->report->media()->where('public_id', $publicId)->firstOrFail();
    }

    public function render(): View
    {
        return view('livewire.report-form', [
            'categories' => Category::query()->active()->get(),
            'cities' => Location::query()->whereNull('parent_id')->with(['children' => fn($q) => $q->orderBy('name')])->orderBy('name')->get(),
            'existingPhotos' => $this->report instanceof Report ? $this->report->media()->get() : collect(),
        ]);
    }
}
