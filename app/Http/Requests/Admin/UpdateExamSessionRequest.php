<?php

namespace App\Http\Requests\Admin;

use App\Enums\ExamSessionStatus;
use Illuminate\Foundation\Http\FormRequest;

class UpdateExamSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $examSession = $this->route('examSession');

        if (! ($user?->role?->canOperateCommandCenter() ?? false)) {
            return false;
        }

        if ($examSession?->status === ExamSessionStatus::ENDED) {
            return $user->canForceDelete();
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'academic_year' => ['required', 'string', 'max:10'],
            'semester' => ['required', 'string', 'max:50'],
            'exam_type' => ['required', 'string', 'max:100'],
            'exam_date' => ['required', 'date'],
            'round_name' => ['required', 'string', 'max:100'],
            'start_time' => ['required', 'date'],
            'end_time' => ['required', 'date', 'after:start_time'],
            'submission_end_time' => ['required', 'date', 'after_or_equal:end_time'],
            'viewer_shared_password' => ['nullable', 'string', 'min:8', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'academic_year.required' => 'กรุณากรอกปีการศึกษา',
            'semester.required' => 'กรุณาเลือกภาคการศึกษา',
            'exam_type.required' => 'กรุณากรอกประเภทการสอบ',
            'exam_date.required' => 'กรุณาเลือกวันที่สอบ',
            'round_name.required' => 'กรุณากรอกชื่อรอบสอบ',
            'start_time.required' => 'กรุณากำหนดเวลาเริ่มสอบ',
            'end_time.required' => 'กรุณากำหนดเวลาสิ้นสุดสอบ',
            'end_time.after' => 'เวลาสิ้นสุดสอบต้องอยู่หลังเวลาเริ่มสอบ',
            'submission_end_time.required' => 'กรุณากำหนดเวลาสิ้นสุดการส่งข้อสอบ',
            'submission_end_time.after_or_equal' => 'เวลาสิ้นสุดการส่งข้อสอบต้องไม่ก่อนเวลาสิ้นสุดสอบ',
            'viewer_shared_password.min' => 'รหัสผ่าน Viewer ต้องมีอย่างน้อย 8 ตัวอักษร',
        ];
    }
}
