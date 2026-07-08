<?php

namespace App\Http\Requests\Viewer;

use Illuminate\Foundation\Http\FormRequest;

class ViewerLoginRequest extends FormRequest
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
            'exam_session_id' => ['required', 'integer', 'exists:exam_sessions,id'],
            'workstation_name' => ['required', 'string', 'max:150'],
            'viewer_password' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'exam_session_id.required' => 'กรุณาเลือกรอบสอบ',
            'workstation_name.required' => 'กรุณากรอกชื่อสถานีปฏิบัติงาน',
            'viewer_password.required' => 'กรุณากรอกรหัสผ่าน Viewer',
        ];
    }
}
