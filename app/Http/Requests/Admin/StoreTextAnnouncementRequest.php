<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTextAnnouncementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canOperateCommandCenter() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'exam_session_id' => ['required', 'integer', 'exists:exam_sessions,id'],
            'title' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:5000'],
            'level' => ['required', Rule::in(['notice', 'warning', 'emergency'])],
            'font_family' => ['nullable', 'string', 'max:100'],
            'font_size' => ['required', 'integer', 'min:24', 'max:120'],
            'text_align' => ['required', Rule::in(['left', 'center', 'right'])],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_pinned' => ['nullable', 'boolean'],
            'show_on_countdown' => ['nullable', 'boolean'],
            'show_on_exam_countdown' => ['nullable', 'boolean'],
            'show_on_submission_countdown' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ];
    }
}
