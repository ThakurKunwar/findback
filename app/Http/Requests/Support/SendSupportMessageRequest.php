<?php

declare(strict_types=1);

namespace App\Http\Requests\Support;

use Illuminate\Foundation\Http\FormRequest;

final class SendSupportMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'message' => ['required', 'string', 'max:2000'],

            // 1. The Honeypot Fix: Allow null, but fail if a bot types anything
            'website' => ['nullable', 'string', 'max:0'],

            // 2. The Time Trap
            'rendered_at' => ['required', 'integer', function ($attribute, $value, $fail) {
                if (now()->timestamp - $value < 3) {
                    $fail('Form submitted too quickly. Please try again.');
                }
            }],
        ];
    }
}
