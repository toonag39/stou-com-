<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ChangeSceneRequest extends FormRequest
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
            'exam_session_id' => ['required', 'integer', 'exists:exam_sessions,id'],
            'scene_id' => ['required', 'integer', 'exists:scenes,id'],
        ];
    }
}
