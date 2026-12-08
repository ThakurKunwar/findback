<?php

declare(strict_types=1);

namespace App\Http\Requests\Claims;

use Illuminate\Foundation\Http\FormRequest;

final class RejectClaimRequest extends FormRequest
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
        return ['note' => ['nullable', 'string', 'max:500']];
    }
}
