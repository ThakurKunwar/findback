<?php

declare(strict_types=1);

namespace App\Http\Requests\Reports;

use App\Domain\Reports\Enums\FlagReason;
use Illuminate\Foundation\Http\FormRequest;

final class FlagReportRequest extends FormRequest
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
        return [
            'reason' => ['required', FlagReason::rule()],
            'details' => ['nullable', 'string', 'max:500'],
        ];
    }
}
