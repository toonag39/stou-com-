<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProblemReportStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateProblemReportStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->canOperateCommandCenter() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', new Enum(ProblemReportStatus::class)],
            'resolution_note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
