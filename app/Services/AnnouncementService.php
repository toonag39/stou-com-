<?php

namespace App\Services;

use App\Models\ExamSession;
use App\Models\ImageAnnouncement;
use App\Models\TextAnnouncement;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class AnnouncementService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function createText(
        ExamSession $examSession,
        array $data,
        User $actor,
        Request $request,
    ): TextAnnouncement {
        $announcement = TextAnnouncement::query()->create($this->textPayload(
            examSession: $examSession,
            data: $data,
            actor: $actor,
        ));

        $this->auditLogService->record(
            action: 'text_announcement.create',
            module: 'announcements',
            target: $announcement,
            newValues: $this->auditPayload($announcement),
            request: $request,
        );

        return $announcement;
    }

    public function updateText(
        TextAnnouncement $announcement,
        array $data,
        User $actor,
        Request $request,
    ): TextAnnouncement {
        $oldValues = $this->auditPayload($announcement);
        $announcement->update($this->textPayload(
            examSession: $announcement->examSession,
            data: $data,
            actor: $actor,
            includeCreator: false,
        ));

        $this->auditLogService->record(
            action: 'text_announcement.update',
            module: 'announcements',
            target: $announcement,
            oldValues: $oldValues,
            newValues: $this->auditPayload($announcement->refresh()),
            request: $request,
        );

        return $announcement;
    }

    public function copyText(
        TextAnnouncement $announcement,
        User $actor,
        Request $request,
    ): TextAnnouncement {
        $copy = $announcement->replicate([
            'created_at',
            'updated_at',
            'deleted_at',
        ]);
        $copy->title = $announcement->title.' (Copy)';
        $copy->is_active = false;
        $copy->copied_from_id = $announcement->id;
        $copy->created_by = $actor->id;
        $copy->save();

        $this->auditLogService->record(
            action: 'text_announcement.copy',
            module: 'announcements',
            target: $copy,
            newValues: $this->auditPayload($copy),
            request: $request,
        );

        return $copy;
    }

    public function toggleText(
        TextAnnouncement $announcement,
        User $actor,
        Request $request,
    ): TextAnnouncement {
        $oldValues = $this->auditPayload($announcement);
        $announcement->forceFill([
            'is_active' => ! $announcement->is_active,
        ])->save();

        $this->auditLogService->record(
            action: 'text_announcement.toggle',
            module: 'announcements',
            target: $announcement,
            oldValues: $oldValues,
            newValues: $this->auditPayload($announcement->refresh()) + ['updated_by' => $actor->id],
            request: $request,
        );

        return $announcement;
    }

    public function createImage(
        ExamSession $examSession,
        array $data,
        UploadedFile $image,
        User $actor,
        Request $request,
    ): ImageAnnouncement {
        $announcement = ImageAnnouncement::query()->create($this->imagePayload(
            examSession: $examSession,
            data: $data,
            imagePath: $image->store('announcements', 'public'),
            actor: $actor,
        ));

        $this->auditLogService->record(
            action: 'image_announcement.create',
            module: 'announcements',
            target: $announcement,
            newValues: $this->auditPayload($announcement),
            request: $request,
        );

        return $announcement;
    }

    public function updateImage(
        ImageAnnouncement $announcement,
        array $data,
        ?UploadedFile $image,
        User $actor,
        Request $request,
    ): ImageAnnouncement {
        $oldValues = $this->auditPayload($announcement);
        $imagePath = $announcement->image_path;

        if ($image !== null) {
            $imagePath = $image->store('announcements', 'public');
        }

        $announcement->update($this->imagePayload(
            examSession: $announcement->examSession,
            data: $data,
            imagePath: $imagePath,
            actor: $actor,
            includeCreator: false,
        ));

        $this->auditLogService->record(
            action: 'image_announcement.update',
            module: 'announcements',
            target: $announcement,
            oldValues: $oldValues,
            newValues: $this->auditPayload($announcement->refresh()),
            request: $request,
        );

        return $announcement;
    }

    public function copyImage(
        ImageAnnouncement $announcement,
        User $actor,
        Request $request,
    ): ImageAnnouncement {
        $copyPath = $announcement->image_path;

        if (Storage::disk('public')->exists($announcement->image_path)) {
            $extension = pathinfo($announcement->image_path, PATHINFO_EXTENSION);
            $copyPath = 'announcements/'.uniqid('copy_', true).'.'.$extension;
            Storage::disk('public')->copy($announcement->image_path, $copyPath);
        }

        $copy = $announcement->replicate([
            'created_at',
            'updated_at',
            'deleted_at',
        ]);
        $copy->title = $announcement->title.' (Copy)';
        $copy->image_path = $copyPath;
        $copy->is_active = false;
        $copy->copied_from_id = $announcement->id;
        $copy->created_by = $actor->id;
        $copy->save();

        $this->auditLogService->record(
            action: 'image_announcement.copy',
            module: 'announcements',
            target: $copy,
            newValues: $this->auditPayload($copy),
            request: $request,
        );

        return $copy;
    }

    public function toggleImage(
        ImageAnnouncement $announcement,
        User $actor,
        Request $request,
    ): ImageAnnouncement {
        $oldValues = $this->auditPayload($announcement);
        $announcement->forceFill([
            'is_active' => ! $announcement->is_active,
        ])->save();

        $this->auditLogService->record(
            action: 'image_announcement.toggle',
            module: 'announcements',
            target: $announcement,
            oldValues: $oldValues,
            newValues: $this->auditPayload($announcement->refresh()) + ['updated_by' => $actor->id],
            request: $request,
        );

        return $announcement;
    }

    private function textPayload(
        ExamSession $examSession,
        array $data,
        User $actor,
        bool $includeCreator = true,
    ): array {
        $legacyCountdownFlag = (bool) ($data['show_on_countdown'] ?? false);

        $payload = [
            'exam_session_id' => $examSession->id,
            'title' => $data['title'],
            'body' => $data['body'],
            'level' => $data['level'] ?? 'notice',
            'font_family' => $data['font_family'] ?? null,
            'font_size' => $data['font_size'] ?? 48,
            'text_align' => $data['text_align'] ?? 'center',
            'display_order' => $data['display_order'] ?? 0,
            'is_pinned' => (bool) ($data['is_pinned'] ?? false),
            'show_on_countdown' => (bool) ($data['show_on_countdown'] ?? false),
            'show_on_exam_countdown' => (bool) ($data['show_on_exam_countdown'] ?? $legacyCountdownFlag),
            'show_on_submission_countdown' => (bool) ($data['show_on_submission_countdown'] ?? $legacyCountdownFlag),
            'is_active' => (bool) ($data['is_active'] ?? true),
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
        ];

        if ($includeCreator) {
            $payload['created_by'] = $actor->id;
        }

        return $payload;
    }

    private function imagePayload(
        ExamSession $examSession,
        array $data,
        string $imagePath,
        User $actor,
        bool $includeCreator = true,
    ): array {
        $payload = [
            'exam_session_id' => $examSession->id,
            'title' => $data['title'],
            'image_path' => $imagePath,
            'display_mode' => $data['display_mode'] ?? 'fit',
            'display_order' => $data['display_order'] ?? 0,
            'is_pinned' => (bool) ($data['is_pinned'] ?? false),
            'is_active' => (bool) ($data['is_active'] ?? true),
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
        ];

        if ($includeCreator) {
            $payload['created_by'] = $actor->id;
        }

        return $payload;
    }

    private function auditPayload(TextAnnouncement|ImageAnnouncement $announcement): array
    {
        return $announcement->only([
            'id',
            'exam_session_id',
            'title',
            'level',
            'display_mode',
            'display_order',
            'is_pinned',
            'show_on_countdown',
            'show_on_exam_countdown',
            'show_on_submission_countdown',
            'is_active',
            'starts_at',
            'ends_at',
            'copied_from_id',
            'created_by',
        ]);
    }
}
