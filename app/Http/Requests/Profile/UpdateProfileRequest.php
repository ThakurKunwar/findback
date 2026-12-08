<?php

declare(strict_types=1);

namespace App\Http\Requests\Profile;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Field-level rules only.
     *
     * Anything that depends on the *user's state* (rather than the input value)
     * belongs in after() — the cooldown is user state, not input validation.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->user()?->getKey()),
            ],
            'phone' => ['nullable', 'string', 'max:32', 'regex:/^[0-9+\-\s()]{6,32}$/'],
        ];
    }

    /**
     * Cross-field / user-state checks. Runs *after* field validation, so a
     * request that already fails on a basic rule never pays the cost of a
     * diffInDays calculation — and the user gets both errors in one pass.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                // Email field itself failed (missing, malformed, duplicate) →
                // no point checking the cooldown on top of that.
                if ($validator->errors()->has('email')) {
                    return;
                }

                $user = $this->user();

                if ($user === null) {
                    return;
                }

                $newEmail = Str::lower(trim((string) $this->input('email')));

                // Unchanged — they're just editing their name.
                if ($newEmail === $user->email) {
                    return;
                }

                // Never changed before — the first change is always allowed.
                if ($user->email_changed_at === null) {
                    return;
                }

                $cooldownDays = config()->integer('findback.identity.email_cooldown_days');
                $daysSince = (int) $user->email_changed_at->diffInDays(now());

                if ($daysSince < $cooldownDays) {
                    $daysLeft = $cooldownDays - $daysSince;

                    $validator->errors()->add(
                        'email',
                        "You can change your email once every {$cooldownDays} days. "
                            . "{$daysLeft} " . Str::plural('day', $daysLeft) . ' remaining.',
                    );
                }
            },
        ];
    }
}
