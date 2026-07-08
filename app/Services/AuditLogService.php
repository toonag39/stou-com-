<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\ExamSession;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Throwable;

class AuditLogService
{
    /**
     * บันทึกเหตุการณ์สำคัญของระบบ
     *
     * การบันทึก Audit Log ไม่ควรทำให้คำสั่งหลักล้มเหลว
     * หากเกิดปัญหา จะส่งข้อมูลเข้า application log แทน
     */
    public function record(
        string $action,
        string $module,
        ?Model $target = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?Request $request = null,
    ): void {
        try {
            $request ??= request();
            $user = Auth::user();

            ActivityLog::query()->create([
                'user_id' => $user?->id,
                'viewer_session_id' => null,
                'exam_session_id' => $this->resolveExamSessionId($target, $oldValues, $newValues),
                'role_context' => $user?->role?->value,
                'action' => $action,
                'module' => $module,
                'target_type' => $target?->getMorphClass(),
                'target_id' => $target?->getKey(),
                'old_values_json' => $oldValues,
                'new_values_json' => $newValues,
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent(),
                'created_at' => now(),
            ]);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    private function resolveExamSessionId(?Model $target, ?array $oldValues, ?array $newValues): ?int
    {
        if ($target instanceof ExamSession) {
            return (int) $target->getKey();
        }

        if ($target !== null && isset($target->exam_session_id)) {
            return (int) $target->exam_session_id;
        }

        foreach ([$newValues, $oldValues] as $values) {
            if (isset($values['exam_session_id'])) {
                return (int) $values['exam_session_id'];
            }

            if (isset($values['id']) && $target instanceof ExamSession) {
                return (int) $values['id'];
            }
        }

        return null;
    }
}
