<?php

declare(strict_types=1);

namespace App\Domain\Identity\Models;

use App\Domain\Claims\Models\Claim;
use App\Domain\Identity\Enums\UserRole;
use App\Domain\Identity\Notifications\QueuedVerifyEmail;
use App\Domain\Reports\Models\Report;
use App\Domain\Shared\Casts\PlainText;
use App\Domain\Shared\Concerns\HasPublicId;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * @property int $id
 * @property string $public_id
 * @property string $name
 * @property string $email
 * @property UserRole $role
 */
#[UseFactory(UserFactory::class)]
class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory;
    use HasPublicId;
    use Notifiable;

    /** Mass assignment never includes `role`: promotion is an explicit act. */
    protected $fillable = ['name', 'email', 'password', 'phone'];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = ['role' => 'user'];

    protected function casts(): array
    {
        return [
            'name' => PlainText::class,
            'email_verified_at' => 'datetime',
            'email_changed_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'suspended_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function canModerate(): bool
    {
        return $this->role->canModerate();
    }

    /**
     * @return HasMany<Report, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    /**
     * @return HasMany<Claim, $this>
     */
    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class, 'claimant_id');
    }

    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new QueuedVerifyEmail());
    }
}
