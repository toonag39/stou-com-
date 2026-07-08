<?php

namespace App\Http\Requests\Viewer;

use App\Enums\ProblemUrgency;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class StoreProblemReportRequest extends FormRequest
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
            'problem_type' => ['required', 'string', 'max:100'],
            'urgency' => ['required', new Enum(ProblemUrgency::class)],
            'description' => ['required', 'string', 'max:1000'],
        ];
    }
}
