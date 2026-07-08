<?php

namespace App\Services;

use App\Enums\ExamSessionStatus;
use App\Models\ExamSession;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class ExamSessionService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly DisplayStateService $displayStateService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor, Request $request): ExamSession
    {
        $data['display_title'] = $this->makeDisplayTitle($data);
        $data['viewer_shared_password_hash'] = Hash::make($data['viewer_shared_password']);
        $data['created_by'] = $actor->id;
        $data['updated_by'] = $actor->id;

        unset($data['viewer_shared_password']);

        $examSession = ExamSession::query()->create($data);
        $this->displayStateService->ensureInitialized($examSession, $actor);

        $this->auditLogService->record(
            action: 'exam_sessions.create',
            module: 'exam_management',
            target: $examSession,
            newValues: $this->auditPayload($examSession),
            request: $request,
        );

        return $examSession;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(
        ExamSession $examSession,
        array $data,
        User $actor,
        Request $request,
    ): ExamSession {
        $oldValues = $this->auditPayload($examSession);
        $data['display_title'] = $this->makeDisplayTitle($data);
        $data['updated_by'] = $actor->id;

        if (filled($data['viewer_shared_password'] ?? null)) {
            $data['viewer_shared_password_hash'] = Hash::make($data['viewer_shared_password']);
        }

        unset($data['viewer_shared_password']);

        $examSession->update($data);

        $this->auditLogService->record(
            action: 'exam_sessions.update',
            module: 'exam_management',
            target: $examSession,
            oldValues: $oldValues,
            newValues: $this->auditPayload($examSession->refresh()),
            request: $request,
        );

        return $examSession;
    }

    public function changeStatus(
        ExamSession $examSession,
        ExamSessionStatus $status,
        User $actor,
        Request $request,
    ): ExamSession {
        $oldValues = $this->auditPayload($examSession);

        $examSession->forceFill([
            'status' => $status,
            'updated_by' => $actor->id,
        ])->save();

        $this->auditLogService->record(
            action: 'exam_sessions.status_changed',
            module: 'exam_management',
            target: $examSession,
            oldValues: $oldValues,
            newValues: $this->auditPayload($examSession->refresh()),
            request: $request,
        );

        return $examSession;
    }

    public function duplicate(ExamSession $examSession, User $actor, Request $request): ExamSession
    {
        return DB::transaction(function () use ($examSession, $actor, $request): ExamSession {
            $examSession->load([
                'scenes',
                'displayState',
                'textAnnouncements',
                'imageAnnouncements',
                'voiceBroadcasts',
                'autoPlaylists.items',
                'contactChannels',
            ]);

            $copy = $examSession->replicate([
                'created_at',
                'updated_at',
                'deleted_at',
            ]);
            $copy->display_title = $examSession->display_title.' (สำเนา)';
            $copy->round_name = $examSession->round_name.' (สำเนา)';
            $copy->status = ExamSessionStatus::DRAFT;
            $copy->created_by = $actor->id;
            $copy->updated_by = $actor->id;
            $copy->save();

            $sceneMap = $this->duplicateScenes($examSession, $copy);
            $playlistMap = $this->duplicateAutoPlaylists($examSession, $copy, $sceneMap, $actor);
            $this->duplicateDisplayState($examSession, $copy, $sceneMap, $playlistMap, $actor);
            $this->duplicateTextAnnouncements($examSession, $copy, $actor);
            $this->duplicateImageAnnouncements($examSession, $copy, $actor);
            $this->duplicateVoiceBroadcasts($examSession, $copy, $actor);
            $this->duplicateContactChannels($examSession, $copy);

            $this->auditLogService->record(
                action: 'exam_sessions.copy',
                module: 'exam_management',
                target: $copy,
                oldValues: $this->auditPayload($examSession),
                newValues: $this->auditPayload($copy) + ['copied_from_id' => $examSession->id],
                request: $request,
            );

            return $copy;
        });
    }

    public function delete(ExamSession $examSession, User $actor, Request $request): void
    {
        $oldValues = $this->auditPayload($examSession);

        DB::transaction(function () use ($examSession, $actor, $request, $oldValues): void {
            $examSession->forceFill([
                'updated_by' => $actor->id,
            ])->save();
            $examSession->delete();

            $this->auditLogService->record(
                action: 'exam_sessions.delete',
                module: 'exam_management',
                target: $examSession,
                oldValues: $oldValues,
                newValues: ['deleted_by' => $actor->id, 'deleted_at' => now()->toIso8601String()],
                request: $request,
            );
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function makeDisplayTitle(array $data): string
    {
        return collect([
            $data['exam_type'] ?? null,
            $data['semester'] ?? null,
            $data['academic_year'] ?? null,
            $data['round_name'] ?? null,
        ])
            ->filter(fn ($value): bool => filled($value))
            ->implode(' ');
    }

    /**
     * @return array<int, int>
     */
    private function duplicateScenes(ExamSession $source, ExamSession $copy): array
    {
        $sceneMap = [];

        foreach ($source->scenes as $scene) {
            $sceneCopy = $scene->replicate(['created_at', 'updated_at']);
            $sceneCopy->exam_session_id = $copy->id;
            $sceneCopy->save();

            $sceneMap[$scene->id] = $sceneCopy->id;
        }

        return $sceneMap;
    }

    /**
     * @param  array<int, int>  $sceneMap
     * @return array<int, int>
     */
    private function duplicateAutoPlaylists(ExamSession $source, ExamSession $copy, array $sceneMap, User $actor): array
    {
        $playlistMap = [];

        foreach ($source->autoPlaylists as $playlist) {
            $playlistCopy = $playlist->replicate(['created_at', 'updated_at']);
            $playlistCopy->exam_session_id = $copy->id;
            $playlistCopy->created_by = $actor->id;
            $playlistCopy->save();
            $playlistMap[$playlist->id] = $playlistCopy->id;

            foreach ($playlist->items as $item) {
                if (! isset($sceneMap[$item->scene_id])) {
                    continue;
                }

                $itemCopy = $item->replicate(['created_at', 'updated_at']);
                $itemCopy->auto_playlist_id = $playlistCopy->id;
                $itemCopy->scene_id = $sceneMap[$item->scene_id];
                $itemCopy->save();
            }
        }

        return $playlistMap;
    }

    /**
     * @param  array<int, int>  $sceneMap
     * @param  array<int, int>  $playlistMap
     */
    private function duplicateDisplayState(
        ExamSession $source,
        ExamSession $copy,
        array $sceneMap,
        array $playlistMap,
        User $actor,
    ): void {
        if ($source->displayState === null) {
            $this->displayStateService->ensureInitialized($copy, $actor);

            return;
        }

        $stateCopy = $source->displayState->replicate();
        $stateCopy->exam_session_id = $copy->id;
        $stateCopy->current_scene_id = $source->displayState->current_scene_id
            ? ($sceneMap[$source->displayState->current_scene_id] ?? null)
            : null;
        $stateCopy->emergency_scene_id = $source->displayState->emergency_scene_id
            ? ($sceneMap[$source->displayState->emergency_scene_id] ?? null)
            : null;
        $stateCopy->auto_playlist_id = $source->displayState->auto_playlist_id
            ? ($playlistMap[$source->displayState->auto_playlist_id] ?? null)
            : null;
        $stateCopy->updated_by = $actor->id;
        $stateCopy->updated_at = now();
        $stateCopy->save();
    }

    private function duplicateTextAnnouncements(ExamSession $source, ExamSession $copy, User $actor): void
    {
        foreach ($source->textAnnouncements as $announcement) {
            $announcementCopy = $announcement->replicate(['created_at', 'updated_at', 'deleted_at']);
            $announcementCopy->exam_session_id = $copy->id;
            $announcementCopy->copied_from_id = $announcement->id;
            $announcementCopy->created_by = $actor->id;
            $announcementCopy->save();
        }
    }

    private function duplicateImageAnnouncements(ExamSession $source, ExamSession $copy, User $actor): void
    {
        foreach ($source->imageAnnouncements as $announcement) {
            $announcementCopy = $announcement->replicate(['created_at', 'updated_at', 'deleted_at']);
            $announcementCopy->exam_session_id = $copy->id;
            $announcementCopy->image_path = $this->copyPublicFile($announcement->image_path, 'announcements', 'exam_copy_');
            $announcementCopy->copied_from_id = $announcement->id;
            $announcementCopy->created_by = $actor->id;
            $announcementCopy->save();
        }
    }

    private function duplicateVoiceBroadcasts(ExamSession $source, ExamSession $copy, User $actor): void
    {
        foreach ($source->voiceBroadcasts as $voiceBroadcast) {
            $voiceCopy = $voiceBroadcast->replicate(['created_at', 'updated_at']);
            $voiceCopy->exam_session_id = $copy->id;
            $voiceCopy->status = 'draft';
            $voiceCopy->published_at = null;
            $voiceCopy->audio_path = $voiceBroadcast->audio_path
                ? $this->copyPublicFile($voiceBroadcast->audio_path, 'voice-broadcasts', 'exam_copy_')
                : null;
            $voiceCopy->created_by = $actor->id;
            $voiceCopy->save();
        }
    }

    private function duplicateContactChannels(ExamSession $source, ExamSession $copy): void
    {
        foreach ($source->contactChannels as $contactChannel) {
            $contactCopy = $contactChannel->replicate(['created_at', 'updated_at']);
            $contactCopy->exam_session_id = $copy->id;
            $contactCopy->qr_image_path = $contactChannel->qr_image_path
                ? $this->copyPublicFile($contactChannel->qr_image_path, 'contact-channels', 'exam_copy_')
                : null;
            $contactCopy->save();
        }
    }

    private function copyPublicFile(?string $path, string $directory, string $prefix): ?string
    {
        if (! $path || ! Storage::disk('public')->exists($path)) {
            return $path;
        }

        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $copyPath = $directory.'/'.$prefix.uniqid('', true).($extension ? '.'.$extension : '');
        Storage::disk('public')->copy($path, $copyPath);

        return $copyPath;
    }

    /**
     * @return array<string, mixed>
     */
    private function auditPayload(ExamSession $examSession): array
    {
        return [
            'id' => $examSession->id,
            'academic_year' => $examSession->academic_year,
            'semester' => $examSession->semester,
            'exam_type' => $examSession->exam_type,
            'display_title' => $examSession->display_title,
            'exam_date' => $examSession->exam_date?->toDateString(),
            'round_name' => $examSession->round_name,
            'start_time' => $examSession->start_time?->toIso8601String(),
            'end_time' => $examSession->end_time?->toIso8601String(),
            'submission_end_time' => $examSession->submission_end_time?->toIso8601String(),
            'status' => $examSession->status?->value,
        ];
    }
}
