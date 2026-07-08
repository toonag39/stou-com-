<?php

namespace App\Services;

use App\Enums\DisplayMode;
use App\Enums\ExamSessionStatus;
use App\Enums\SceneType;
use App\Models\AppSetting;
use App\Models\AutoPlaylist;
use App\Models\DisplayState;
use App\Models\ExamSession;
use App\Models\ImageAnnouncement;
use App\Models\TextAnnouncement;

class DisplayFeedService
{
    public function __construct(
        private readonly DisplayStateService $displayStateService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function current(?int $examSessionId = null): array
    {
        $serverTime = now();
        $pollingIntervalSeconds = $this->pollingIntervalSeconds();
        $examSession = $this->resolveExamSession($examSessionId);

        if ($examSession === null) {
            return [
                'status' => 'no_exam_session',
                'server_time' => $serverTime->toIso8601String(),
                'polling_interval_seconds' => $pollingIntervalSeconds,
                'settings' => $this->settingsPayload(),
                'exam_session' => null,
                'display_state' => null,
                'current_scene' => null,
                'countdown' => null,
                'text_announcements' => [],
                'image_announcements' => [],
                'live_message' => null,
            ];
        }

        $displayState = $this->displayStateService
            ->ensureInitialized($examSession)
            ->load(['currentScene.layout', 'emergencyScene']);
        $currentScene = $this->resolveCurrentScene($displayState);

        $liveMessage = $examSession
            ->liveMessages()
            ->where('is_active', true)
            ->where(function ($query) use ($serverTime): void {
                $query
                    ->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', $serverTime);
            })
            ->where(function ($query) use ($serverTime): void {
                $query
                    ->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', $serverTime);
            })
            ->latest('created_at')
            ->first();

        return [
            'status' => 'ok',
            'server_time' => $serverTime->toIso8601String(),
            'polling_interval_seconds' => $pollingIntervalSeconds,
            'settings' => $this->settingsPayload(),
            'exam_session' => [
                'id' => $examSession->id,
                'display_title' => $examSession->display_title,
                'academic_year' => $examSession->academic_year,
                'semester' => $examSession->semester,
                'exam_type' => $examSession->exam_type,
                'exam_date' => $examSession->exam_date?->toDateString(),
                'round_name' => $examSession->round_name,
                'status' => [
                    'value' => $examSession->status?->value,
                    'label' => $examSession->status?->label(),
                ],
                'start_time' => $examSession->start_time?->toIso8601String(),
                'end_time' => $examSession->end_time?->toIso8601String(),
                'submission_end_time' => $examSession->submission_end_time?->toIso8601String(),
            ],
            'display_state' => [
                'mode' => [
                    'value' => $displayState->mode?->value,
                    'label' => $displayState->mode?->label(),
                ],
                'updated_at' => $displayState->updated_at?->toIso8601String(),
            ],
            'current_scene' => $this->scenePayload($currentScene),
            'emergency_scene' => $this->scenePayload($displayState->emergencyScene),
            'announcement' => $this->announcementPayload($examSession, $currentScene?->scene_type, $serverTime),
            'text_announcements' => $this->textAnnouncementsPayload($examSession, $serverTime),
            'image_announcements' => $this->imageAnnouncementsPayload($examSession, $serverTime),
            'contact_channels' => $this->contactChannelsPayload($examSession, $currentScene?->scene_type),
            'countdown' => $this->countdownPayload($examSession, $serverTime),
            'exam_countdown_messages' => $this->countdownMessagesPayload($examSession, $serverTime, 'show_on_exam_countdown'),
            'submission_countdown_messages' => $this->countdownMessagesPayload($examSession, $serverTime, 'show_on_submission_countdown'),
            'voice_broadcast' => $this->voiceBroadcastPayload($examSession),
            'live_message' => $liveMessage === null ? null : [
                'id' => $liveMessage->id,
                'message' => $liveMessage->message,
                'level' => [
                    'value' => $liveMessage->level?->value,
                    'label' => $liveMessage->level?->label(),
                ],
                'starts_at' => $liveMessage->starts_at?->toIso8601String(),
                'ends_at' => $liveMessage->ends_at?->toIso8601String(),
                'created_at' => $liveMessage->created_at?->toIso8601String(),
            ],
        ];
    }

    private function resolveExamSession(?int $examSessionId): ?ExamSession
    {
        $query = ExamSession::query();

        if ($examSessionId !== null) {
            return $query->find($examSessionId);
        }

        return $query
            ->whereIn('status', [
                ExamSessionStatus::ACTIVE,
                ExamSessionStatus::RESUMED,
                ExamSessionStatus::PAUSED,
                ExamSessionStatus::NOT_STARTED,
                ExamSessionStatus::DRAFT,
            ])
            ->orderByDesc(
                DisplayState::query()
                    ->select('updated_at')
                    ->whereColumn('exam_session_id', 'exam_sessions.id')
                    ->latest('updated_at')
                    ->limit(1)
            )
            ->orderByRaw("
                CASE status
                    WHEN 'active' THEN 1
                    WHEN 'resumed' THEN 2
                    WHEN 'paused' THEN 3
                    WHEN 'not_started' THEN 4
                    WHEN 'draft' THEN 5
                    ELSE 6
                END
            ")
            ->orderByDesc('exam_date')
            ->orderByDesc('start_time')
            ->first();
    }

    private function pollingIntervalSeconds(): int
    {
        $value = AppSetting::valueFor('polling_interval_seconds', '3');

        return max(1, (int) ($value ?? 3));
    }

    /**
     * @return array<string, string|null>
     */
    private function settingsPayload(): array
    {
        return [
            'system_name' => AppSetting::valueFor('system_name', 'ระบบควบคุมการสอบออนไลน์'),
            'organization_name' => AppSetting::valueFor('organization_name', 'มหาวิทยาลัยสุโขทัยธรรมาธิราช'),
            'display_footer_text' => AppSetting::valueFor('display_footer_text', 'ศูนย์ควบคุมการสอบออนไลน์'),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function scenePayload($scene): ?array
    {
        if ($scene === null) {
            return null;
        }

        return [
            'id' => $scene->id,
            'code' => $scene->code,
            'name_th' => $scene->name_th,
            'scene_type' => [
                'value' => $scene->scene_type?->value,
                'label' => $scene->scene_type?->label(),
            ],
            'config' => $scene->config_json ?? [],
            'layout' => $scene->layout === null ? null : [
                'code' => $scene->layout->code,
                'name_th' => $scene->layout->name_th,
                'layout_type' => $scene->layout->layout_type,
                'config' => $scene->layout->config_json ?? [],
            ],
        ];
    }

    private function resolveCurrentScene($displayState)
    {
        if ($displayState->mode !== DisplayMode::AUTO_PLAYLIST || blank($displayState->auto_playlist_id)) {
            return $displayState->currentScene;
        }

        $playlist = AutoPlaylist::query()
            ->with(['items' => fn ($query) => $query
                ->where('is_active', true)
                ->orderBy('display_order'), 'items.scene.layout'])
            ->where('is_active', true)
            ->find($displayState->auto_playlist_id);

        if ($playlist === null || $playlist->items->isEmpty()) {
            return $displayState->currentScene;
        }

        $totalDuration = max(1, $playlist->items->sum('duration_seconds'));
        $elapsed = max(0, (int) ($displayState->updated_at?->diffInSeconds(now()) ?? 0));
        $position = $elapsed % $totalDuration;
        $cursor = 0;

        foreach ($playlist->items as $item) {
            $cursor += max(1, $item->duration_seconds);

            if ($position < $cursor) {
                return $item->scene;
            }
        }

        return $playlist->items->first()?->scene ?? $displayState->currentScene;
    }

    /**
     * @return array<string, mixed>
     */
    private function countdownPayload(ExamSession $examSession, $serverTime): array
    {
        return [
            'seconds_until_start' => $this->secondsUntil($serverTime, $examSession->start_time),
            'seconds_until_exam_end' => $this->secondsUntil($serverTime, $examSession->end_time),
            'seconds_until_submission_end' => $this->secondsUntil($serverTime, $examSession->submission_end_time),
            'is_before_start' => $serverTime->lt($examSession->start_time),
            'is_exam_running' => $serverTime->betweenIncluded($examSession->start_time, $examSession->end_time),
            'is_submission_open' => $serverTime->lte($examSession->submission_end_time),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function countdownMessagesPayload(ExamSession $examSession, $serverTime, string $flagColumn): array
    {
        return $this->activeAnnouncements(
            TextAnnouncement::query()
                ->where('exam_session_id', $examSession->id)
                ->where($flagColumn, true),
            $serverTime,
        )
            ->map(fn (TextAnnouncement $announcement): array => [
                'id' => $announcement->id,
                'title' => $announcement->title,
                'body' => $announcement->body,
                'level' => $announcement->level,
                'font_size' => $announcement->font_size,
                'text_align' => $announcement->text_align,
                'display_order' => $announcement->display_order,
            ])
            ->values()
            ->all();
    }

    private function secondsUntil($serverTime, $targetTime): int
    {
        if ($targetTime === null || $serverTime->gte($targetTime)) {
            return 0;
        }

        return $serverTime->diffInSeconds($targetTime);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function announcementPayload(ExamSession $examSession, ?SceneType $sceneType, $serverTime): ?array
    {
        if ($sceneType === SceneType::TEXT_ANNOUNCEMENT) {
            $announcements = $this->activeAnnouncements(
                TextAnnouncement::query()->where('exam_session_id', $examSession->id),
                $serverTime,
            );
            $announcement = $announcements->first();

            return $announcement === null ? null : [
                'type' => 'text',
                'id' => $announcement->id,
                'title' => $announcement->title,
                'body' => $announcement->body,
                'level' => $announcement->level,
                'font_family' => $announcement->font_family,
                'font_size' => $announcement->font_size,
                'text_align' => $announcement->text_align,
                'is_pinned' => $announcement->is_pinned,
                'announcements' => $announcements
                    ->map(fn (TextAnnouncement $announcement): array => [
                        'id' => $announcement->id,
                        'title' => $announcement->title,
                        'body' => $announcement->body,
                        'level' => $announcement->level,
                        'font_family' => $announcement->font_family,
                        'font_size' => $announcement->font_size,
                        'text_align' => $announcement->text_align,
                        'display_order' => $announcement->display_order,
                        'is_pinned' => $announcement->is_pinned,
                    ])
                    ->values()
                    ->all(),
            ];
        }

        if ($sceneType === SceneType::IMAGE_ANNOUNCEMENT) {
            $announcement = $this->activeAnnouncement(
                ImageAnnouncement::query()->where('exam_session_id', $examSession->id),
                $serverTime,
            );

            return $announcement === null ? null : [
                'type' => 'image',
                'id' => $announcement->id,
                'title' => $announcement->title,
                'image_url' => $announcement->imageUrl(),
                'display_mode' => $announcement->display_mode,
                'is_pinned' => $announcement->is_pinned,
            ];
        }

        return null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function textAnnouncementsPayload(ExamSession $examSession, $serverTime): array
    {
        return $this->activeAnnouncements(
            TextAnnouncement::query()->where('exam_session_id', $examSession->id),
            $serverTime,
        )
            ->map(fn (TextAnnouncement $announcement): array => [
                'id' => $announcement->id,
                'title' => $announcement->title,
                'body' => $announcement->body,
                'level' => $announcement->level,
                'font_family' => $announcement->font_family,
                'font_size' => $announcement->font_size,
                'text_align' => $announcement->text_align,
                'display_order' => $announcement->display_order,
                'is_pinned' => $announcement->is_pinned,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function imageAnnouncementsPayload(ExamSession $examSession, $serverTime): array
    {
        return $this->activeAnnouncements(
            ImageAnnouncement::query()->where('exam_session_id', $examSession->id),
            $serverTime,
        )
            ->map(fn (ImageAnnouncement $announcement): array => [
                'id' => $announcement->id,
                'title' => $announcement->title,
                'image_url' => $announcement->imageUrl(),
                'display_mode' => $announcement->display_mode,
                'display_order' => $announcement->display_order,
                'is_pinned' => $announcement->is_pinned,
            ])
            ->values()
            ->all();
    }

    private function activeAnnouncement($query, $serverTime)
    {
        return $this->activeAnnouncements($query, $serverTime)->first();
    }

    private function activeAnnouncements($query, $serverTime)
    {
        return $query
            ->where('is_active', true)
            ->where(function ($query) use ($serverTime): void {
                $query
                    ->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', $serverTime);
            })
            ->where(function ($query) use ($serverTime): void {
                $query
                    ->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', $serverTime);
            })
            ->orderByDesc('is_pinned')
            ->orderBy('display_order')
            ->latest('created_at')
            ->get();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function voiceBroadcastPayload(ExamSession $examSession): ?array
    {
        $voiceBroadcast = $examSession
            ->voiceBroadcasts()
            ->where('status', 'published')
            ->latest('published_at')
            ->first();

        return $voiceBroadcast === null ? null : [
            'id' => $voiceBroadcast->id,
            'message_text' => $voiceBroadcast->message_text,
            'audio_url' => $voiceBroadcast->audioUrl(),
            'level' => $voiceBroadcast->level,
            'speech_rate' => (float) AppSetting::valueFor('voice_speech_rate', '0.95'),
            'speech_pitch' => (float) AppSetting::valueFor('voice_speech_pitch', '1'),
            'published_at' => $voiceBroadcast->published_at?->toIso8601String(),
            'playback_url' => route('api.voice-broadcasts.playback', $voiceBroadcast),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function contactChannelsPayload(ExamSession $examSession, ?SceneType $sceneType): array
    {
        if ($sceneType !== SceneType::CONTACT_CHANNELS) {
            return [];
        }

        return $examSession
            ->contactChannels()
            ->where('is_active', true)
            ->orderBy('display_order')
            ->get()
            ->map(fn ($contactChannel): array => [
                'id' => $contactChannel->id,
                'type' => $contactChannel->type,
                'label' => $contactChannel->label,
                'value' => $contactChannel->value,
                'qr_image_url' => $contactChannel->qrImageUrl(),
                'display_order' => $contactChannel->display_order,
            ])
            ->values()
            ->all();
    }
}
