<?php

declare(strict_types=1);

namespace App\Http\Requests\Claims;

use Illuminate\Foundation\Http\FormRequest;

final class CompleteHandoverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['code' => ['required', 'string', 'regex:/^[0-9]{4,10}$/']];
    }
}
