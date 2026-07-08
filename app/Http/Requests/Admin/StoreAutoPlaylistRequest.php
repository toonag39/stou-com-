<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreAutoPlaylistRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:200'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.scene_id' => ['required', 'integer', 'exists:scenes,id'],
            'items.*.duration_seconds' => ['required', 'integer', 'min:5', 'max:3600'],
        ];
    }
}
