<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVoiceBroadcastRequest extends FormRequest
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
            'message_text' => ['nullable', 'required_without:audio', 'string', 'max:5000'],
            'audio' => ['nullable', 'file', 'mimes:mp3,wav', 'max:20480'],
            'level' => ['required', Rule::in(['notice', 'warning', 'emergency'])],
        ];
    }
}
