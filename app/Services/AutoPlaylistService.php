<?php

namespace App\Services;

use App\Enums\DisplayMode;
use App\Models\AutoPlaylist;
use App\Models\ExamSession;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AutoPlaylistService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly DisplayStateService $displayStateService,
    ) {}

    public function create(ExamSession $examSession, array $data, User $actor, Request $request): AutoPlaylist
    {
        $playlist = DB::transaction(function () use ($examSession, $data, $actor): AutoPlaylist {
            $playlist = AutoPlaylist::query()->create([
                'exam_session_id' => $examSession->id,
                'name' => $data['name'],
                'is_active' => false,
                'created_by' => $actor->id,
            ]);

            foreach ($data['items'] as $index => $item) {
                if (empty($item['scene_id'])) {
                    continue;
                }

                $playlist->items()->create([
                    'scene_id' => $item['scene_id'],
                    'display_order' => $index + 1,
                    'duration_seconds' => $item['duration_seconds'] ?? 15,
                    'is_active' => true,
                ]);
            }

            return $playlist;
        });

        $this->auditLogService->record(
            action: 'auto_playlist.create',
            module: 'auto_playlist',
            target: $playlist,
            newValues: $this->auditPayload($playlist),
            request: $request,
        );

        return $playlist;
    }

    public function activate(AutoPlaylist $playlist, User $actor, Request $request): AutoPlaylist
    {
        $oldValues = $this->auditPayload($playlist);

        AutoPlaylist::query()
            ->where('exam_session_id', $playlist->exam_session_id)
            ->update(['is_active' => false]);

        $playlist->forceFill(['is_active' => true])->save();

        $displayState = $this->displayStateService->ensureInitialized($playlist->examSession, $actor);
        $displayState->forceFill([
            'mode' => DisplayMode::AUTO_PLAYLIST,
            'auto_playlist_id' => $playlist->id,
            'updated_by' => $actor->id,
            'updated_at' => now(),
        ])->save();

        $this->auditLogService->record(
            action: 'auto_playlist.activate',
            module: 'auto_playlist',
            target: $playlist,
            oldValues: $oldValues,
            newValues: $this->auditPayload($playlist->refresh()),
            request: $request,
        );

        return $playlist;
    }

    public function deactivate(AutoPlaylist $playlist, User $actor, Request $request): AutoPlaylist
    {
        $oldValues = $this->auditPayload($playlist);
        $playlist->forceFill(['is_active' => false])->save();

        $displayState = $this->displayStateService->ensureInitialized($playlist->examSession, $actor);

        if ((int) $displayState->auto_playlist_id === $playlist->id) {
            $displayState->forceFill([
                'mode' => DisplayMode::MANUAL,
                'auto_playlist_id' => null,
                'updated_by' => $actor->id,
                'updated_at' => now(),
            ])->save();
        }

        $this->auditLogService->record(
            action: 'auto_playlist.deactivate',
            module: 'auto_playlist',
            target: $playlist,
            oldValues: $oldValues,
            newValues: $this->auditPayload($playlist->refresh()),
            request: $request,
        );

        return $playlist;
    }

    private function auditPayload(AutoPlaylist $playlist): array
    {
        return [
            'id' => $playlist->id,
            'exam_session_id' => $playlist->exam_session_id,
            'name' => $playlist->name,
            'is_active' => $playlist->is_active,
            'created_by' => $playlist->created_by,
        ];
    }
}
