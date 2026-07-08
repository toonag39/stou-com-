<?php

namespace App\Services;

use App\Enums\DisplayMode;
use App\Enums\LiveMessageLevel;
use App\Enums\SceneType;
use App\Models\DisplayState;
use App\Models\ExamSession;
use App\Models\Layout;
use App\Models\LiveMessage;
use App\Models\Scene;
use App\Models\User;
use Illuminate\Http\Request;

class DisplayStateService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function ensureInitialized(ExamSession $examSession, ?User $actor = null): DisplayState
    {
        $layout = Layout::query()->firstOrCreate(
            ['code' => 'command-center-standard'],
            [
                'name_th' => 'มาตรฐานศูนย์ควบคุม',
                'layout_type' => 'header-content-footer',
                'config_json' => [
                    'show_header' => true,
                    'show_live_message_bar' => true,
                    'theme' => 'command-center',
                ],
                'is_active' => true,
            ],
        );

        $scenes = collect([
            [
                'code' => 'exam-information',
                'name_th' => 'ข้อมูลการสอบ',
                'scene_type' => SceneType::EXAM_INFORMATION,
                'display_order' => 10,
            ],
            [
                'code' => 'exam-countdown',
                'name_th' => 'นับถอยหลังเวลาสอบ',
                'scene_type' => SceneType::EXAM_COUNTDOWN,
                'display_order' => 20,
            ],
            [
                'code' => 'submission-countdown',
                'name_th' => 'นับถอยหลังส่งข้อสอบ',
                'scene_type' => SceneType::SUBMISSION_COUNTDOWN,
                'display_order' => 30,
            ],
            [
                'code' => 'text-announcement',
                'name_th' => 'ประกาศข้อความ',
                'scene_type' => SceneType::TEXT_ANNOUNCEMENT,
                'display_order' => 35,
            ],
            [
                'code' => 'image-announcement',
                'name_th' => 'ประกาศรูปภาพ',
                'scene_type' => SceneType::IMAGE_ANNOUNCEMENT,
                'display_order' => 36,
            ],
            [
                'code' => 'contact-channels',
                'name_th' => 'ช่องทางติดต่อ',
                'scene_type' => SceneType::CONTACT_CHANNELS,
                'display_order' => 40,
            ],
            [
                'code' => 'emergency',
                'name_th' => 'ฉุกเฉิน',
                'scene_type' => SceneType::EMERGENCY,
                'display_order' => 50,
            ],
        ])->map(function (array $scene) use ($examSession, $layout): Scene {
            return Scene::query()->firstOrCreate(
                [
                    'exam_session_id' => $examSession->id,
                    'code' => $scene['code'],
                ],
                [
                    'layout_id' => $layout->id,
                    'name_th' => $scene['name_th'],
                    'scene_type' => $scene['scene_type'],
                    'config_json' => [],
                    'display_order' => $scene['display_order'],
                    'is_active' => true,
                ],
            );
        });

        $defaultScene = $scenes->firstWhere('code', 'exam-information') ?? $scenes->first();
        $emergencyScene = $scenes->firstWhere('code', 'emergency');

        return DisplayState::query()->firstOrCreate(
            ['exam_session_id' => $examSession->id],
            [
                'current_scene_id' => $defaultScene?->id,
                'mode' => DisplayMode::MANUAL,
                'emergency_scene_id' => $emergencyScene?->id,
                'updated_by' => $actor?->id,
                'updated_at' => now(),
            ],
        );
    }

    public function changeScene(
        ExamSession $examSession,
        Scene $scene,
        User $actor,
        Request $request,
    ): DisplayState {
        $displayState = $this->ensureInitialized($examSession, $actor);
        $oldValues = $this->auditPayload($displayState);

        $displayState->update([
            'current_scene_id' => $scene->id,
            'mode' => DisplayMode::MANUAL,
            'updated_by' => $actor->id,
            'updated_at' => now(),
        ]);

        $this->auditLogService->record(
            action: 'scene.changed',
            module: 'live_control',
            target: $displayState,
            oldValues: $oldValues,
            newValues: $this->auditPayload($displayState->refresh()),
            request: $request,
        );

        return $displayState;
    }

    public function publishLiveMessage(
        ExamSession $examSession,
        string $message,
        LiveMessageLevel $level,
        User $actor,
        Request $request,
    ): LiveMessage {
        LiveMessage::query()
            ->where('exam_session_id', $examSession->id)
            ->where('is_active', true)
            ->update([
                'is_active' => false,
                'ends_at' => now(),
            ]);

        $liveMessage = LiveMessage::query()->create([
            'exam_session_id' => $examSession->id,
            'message' => $message,
            'level' => $level,
            'starts_at' => now(),
            'is_active' => true,
            'created_by' => $actor->id,
            'created_at' => now(),
        ]);

        $this->auditLogService->record(
            action: 'message.published',
            module: 'live_control',
            target: $liveMessage,
            newValues: [
                'exam_session_id' => $examSession->id,
                'message' => $liveMessage->message,
                'level' => $liveMessage->level->value,
            ],
            request: $request,
        );

        return $liveMessage;
    }

    public function disableLiveMessage(
        LiveMessage $liveMessage,
        User $actor,
        Request $request,
    ): LiveMessage {
        $oldValues = [
            'is_active' => $liveMessage->is_active,
            'ends_at' => $liveMessage->ends_at?->toIso8601String(),
        ];

        $liveMessage->forceFill([
            'is_active' => false,
            'ends_at' => now(),
        ])->save();

        $this->auditLogService->record(
            action: 'message.disabled',
            module: 'live_control',
            target: $liveMessage,
            oldValues: $oldValues,
            newValues: [
                'is_active' => $liveMessage->is_active,
                'ends_at' => $liveMessage->ends_at?->toIso8601String(),
                'updated_by' => $actor->id,
            ],
            request: $request,
        );

        return $liveMessage;
    }

    public function updateLiveMessage(
        LiveMessage $liveMessage,
        string $message,
        LiveMessageLevel $level,
        User $actor,
        Request $request,
    ): LiveMessage {
        $oldValues = [
            'message' => $liveMessage->message,
            'level' => $liveMessage->level?->value,
            'is_active' => $liveMessage->is_active,
        ];

        $liveMessage->forceFill([
            'message' => $message,
            'level' => $level,
        ])->save();

        $this->auditLogService->record(
            action: 'message.updated',
            module: 'live_control',
            target: $liveMessage,
            oldValues: $oldValues,
            newValues: [
                'message' => $liveMessage->message,
                'level' => $liveMessage->level?->value,
                'is_active' => $liveMessage->is_active,
                'updated_by' => $actor->id,
            ],
            request: $request,
        );

        return $liveMessage;
    }

    /**
     * @return array<string, mixed>
     */
    private function auditPayload(DisplayState $displayState): array
    {
        return [
            'id' => $displayState->id,
            'exam_session_id' => $displayState->exam_session_id,
            'current_scene_id' => $displayState->current_scene_id,
            'mode' => $displayState->mode?->value,
            'emergency_scene_id' => $displayState->emergency_scene_id,
            'updated_by' => $displayState->updated_by,
            'updated_at' => $displayState->updated_at?->toIso8601String(),
        ];
    }
}
