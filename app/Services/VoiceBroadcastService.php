<?php

namespace App\Services;

use App\Models\ExamSession;
use App\Models\User;
use App\Models\ViewerSession;
use App\Models\VoiceBroadcast;
use App\Models\VoicePlaybackLog;
use Illuminate\Http\UploadedFile;
use Illuminate\Http\Request;

class VoiceBroadcastService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function createDraft(
        ExamSession $examSession,
        array $data,
        ?UploadedFile $audio,
        User $actor,
        Request $request,
    ): VoiceBroadcast {
        $audioPath = $audio?->store('voice-broadcasts', 'public');

        $voiceBroadcast = VoiceBroadcast::query()->create([
            'exam_session_id' => $examSession->id,
            'message_text' => $data['message_text'] ?? $audio?->getClientOriginalName() ?? 'เสียงประกาศ',
            'audio_path' => $audioPath,
            'level' => $data['level'] ?? 'notice',
            'status' => 'draft',
            'created_by' => $actor->id,
        ]);

        $this->auditLogService->record(
            action: 'voice_broadcast.create',
            module: 'voice_broadcast',
            target: $voiceBroadcast,
            newValues: $this->auditPayload($voiceBroadcast),
            request: $request,
        );

        return $voiceBroadcast;
    }

    public function publish(VoiceBroadcast $voiceBroadcast, User $actor, Request $request): VoiceBroadcast
    {
        $oldValues = $this->auditPayload($voiceBroadcast);

        VoiceBroadcast::query()
            ->where('exam_session_id', $voiceBroadcast->exam_session_id)
            ->where('status', 'published')
            ->update(['status' => 'cancelled']);

        $voiceBroadcast->forceFill([
            'status' => 'published',
            'published_at' => now(),
        ])->save();

        $this->auditLogService->record(
            action: 'voice_broadcast.publish',
            module: 'voice_broadcast',
            target: $voiceBroadcast,
            oldValues: $oldValues,
            newValues: $this->auditPayload($voiceBroadcast->refresh()) + ['updated_by' => $actor->id],
            request: $request,
        );

        return $voiceBroadcast;
    }

    public function cancel(VoiceBroadcast $voiceBroadcast, User $actor, Request $request): VoiceBroadcast
    {
        $oldValues = $this->auditPayload($voiceBroadcast);

        $voiceBroadcast->forceFill([
            'status' => 'cancelled',
        ])->save();

        $this->auditLogService->record(
            action: 'voice_broadcast.cancel',
            module: 'voice_broadcast',
            target: $voiceBroadcast,
            oldValues: $oldValues,
            newValues: $this->auditPayload($voiceBroadcast->refresh()) + ['updated_by' => $actor->id],
            request: $request,
        );

        return $voiceBroadcast;
    }

    public function recordPlayback(
        VoiceBroadcast $voiceBroadcast,
        ViewerSession $viewerSession,
        string $status,
        ?string $errorMessage,
    ): VoicePlaybackLog {
        return VoicePlaybackLog::query()->updateOrCreate(
            [
                'voice_broadcast_id' => $voiceBroadcast->id,
                'viewer_session_id' => $viewerSession->id,
            ],
            [
                'played_at' => now(),
                'playback_status' => $status,
                'error_message' => $errorMessage,
            ],
        );
    }

    private function auditPayload(VoiceBroadcast $voiceBroadcast): array
    {
        return [
            'id' => $voiceBroadcast->id,
            'exam_session_id' => $voiceBroadcast->exam_session_id,
            'message_text' => $voiceBroadcast->message_text,
            'audio_path' => $voiceBroadcast->audio_path,
            'audio_url' => $voiceBroadcast->audioUrl(),
            'level' => $voiceBroadcast->level,
            'status' => $voiceBroadcast->status,
            'published_at' => $voiceBroadcast->published_at?->toIso8601String(),
            'created_by' => $voiceBroadcast->created_by,
        ];
    }
}
