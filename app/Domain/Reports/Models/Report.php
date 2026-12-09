<?php

declare(strict_types=1);

namespace App\Domain\Reports\Models;

use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Location;
use App\Domain\Claims\Models\Claim;
use App\Domain\Identity\Models\User;
use App\Domain\Reports\Enums\ReportStatus;
use App\Domain\Reports\Enums\ReportType;
use App\Domain\Reports\Policies\ReportPolicy;
use App\Domain\Shared\Casts\PlainText;
use App\Domain\Shared\Concerns\HasPublicId;
use Carbon\CarbonImmutable;
use Database\Factories\ReportFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $public_id
 * @property int $user_id
 * @property ReportType $type
 * @property ReportStatus $status
 * @property int $category_id
 * @property int $location_id
 * @property string $title
 * @property string $slug
 * @property string $description
 * @property string|null $color
 * @property string|null $brand
 * @property string|null $location_hint
 * @property CarbonImmutable $occurred_on
 * @property CarbonImmutable|null $expires_at
 */
#[UseFactory(ReportFactory::class)]
#[UsePolicy(ReportPolicy::class)]
class Report extends Model
{
    use HasFactory;
    use HasPublicId;

    /** Only what the owner may edit through a form. System fields are forceFilled. */
    protected $fillable = [
        'category_id', 'location_id', 'title', 'description',
        'color', 'brand', 'location_hint', 'occurred_on',
    ];

    protected function casts(): array
    {
        return [
            'type' => ReportType::class,
            'status' => ReportStatus::class,
            'title' => PlainText::class,
            'description' => PlainText::class,
            'color' => PlainText::class,
            'brand' => PlainText::class,
            'location_hint' => PlainText::class,
            'occurred_on' => 'date',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
            'closed_at' => 'datetime',
            'needs_review' => 'boolean',
            'risk_flags' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<Location, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * @return HasMany<ReportMedia, $this>
     */
    public function media(): HasMany
    {
        return $this->hasMany(ReportMedia::class)->orderBy('position')->orderBy('id');
    }

    /**
     * Private. Only load these where the viewer is the owner or the claim
     * comparison screen needs them.
     *
     * @return HasMany<VerificationQuestion, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(VerificationQuestion::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasMany<Claim, $this>
     */
    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class);
    }

    /**
     * @return HasMany<ReportFlag, $this>
     */
    public function flags(): HasMany
    {
        return $this->hasMany(ReportFlag::class);
    }

    /**
     * @param  Builder<Report>  $query
     */
    public function scopePubliclyVisible(Builder $query): void
    {
        $query->whereIn('status', [ReportStatus::Open->value, ReportStatus::ClaimInProgress->value]);
    }

    public function isOwnedBy(User $user): bool
    {
        return (int) $this->user_id === (int) $user->id;
    }

    public function url(): string
    {
        return route('reports.show', ['report' => $this, 'slug' => $this->slug]);
    }
}
