<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class AnswerExamQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAnswerQuestions() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'answer_text' => ['required', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'answer_text' => 'คำตอบ',
        ];
    }
}
