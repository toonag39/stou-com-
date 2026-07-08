<?php

namespace App\Http\Requests\Admin;

use App\Enums\LiveMessageLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class StoreLiveMessageRequest extends FormRequest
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
            'message' => ['required', 'string', 'max:500'],
            'level' => ['required', new Enum(LiveMessageLevel::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'message.required' => 'กรุณากรอกข้อความสื่อสารสด',
            'message.max' => 'ข้อความสื่อสารสดต้องไม่เกิน 500 ตัวอักษร',
            'level.required' => 'กรุณาเลือกระดับข้อความ',
        ];
    }
}
