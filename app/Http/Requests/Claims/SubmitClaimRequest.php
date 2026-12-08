<?php

declare(strict_types=1);

namespace App\Http\Requests\Claims;

use Illuminate\Foundation\Http\FormRequest;

final class SubmitClaimRequest extends FormRequest
{
    public function authorize(): bool
    {
        // The policy check happens in the controller, against the report.
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'answers' => ['required', 'array', 'min:1', 'max:10'],
            'answers.*' => ['required', 'string', 'max:300'],
            'message' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
