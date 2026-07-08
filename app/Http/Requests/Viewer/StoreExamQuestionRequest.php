<?php

namespace App\Http\Requests\Viewer;

use Illuminate\Foundation\Http\FormRequest;

class StoreExamQuestionRequest extends FormRequest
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
            'subject_code' => ['nullable', 'string', 'max:50'],
            'question_type' => ['required', 'string', 'max:100'],
            'question_text' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'subject_code' => 'รหัสชุดวิชา',
            'question_type' => 'ประเภทคำถาม',
            'question_text' => 'คำถาม',
        ];
    }
}
