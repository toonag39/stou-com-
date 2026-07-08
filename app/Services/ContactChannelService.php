<?php

namespace App\Services;

use App\Models\ContactChannel;
use App\Models\ExamSession;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

class ContactChannelService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function create(ExamSession $examSession, array $data, ?UploadedFile $qrImage, Request $request): ContactChannel
    {
        $contactChannel = ContactChannel::query()->create($this->payload($examSession, $data, $qrImage));

        $this->auditLogService->record(
            action: 'contact_channel.create',
            module: 'contact_channels',
            target: $contactChannel,
            newValues: $this->auditPayload($contactChannel),
            request: $request,
        );

        return $contactChannel;
    }

    public function update(ContactChannel $contactChannel, array $data, ?UploadedFile $qrImage, Request $request): ContactChannel
    {
        $oldValues = $this->auditPayload($contactChannel);

        $contactChannel->update($this->payload($contactChannel->examSession, $data, $qrImage, $contactChannel));

        $this->auditLogService->record(
            action: 'contact_channel.update',
            module: 'contact_channels',
            target: $contactChannel,
            oldValues: $oldValues,
            newValues: $this->auditPayload($contactChannel->refresh()),
            request: $request,
        );

        return $contactChannel;
    }

    public function toggle(ContactChannel $contactChannel, Request $request): ContactChannel
    {
        $oldValues = $this->auditPayload($contactChannel);

        $contactChannel->forceFill([
            'is_active' => ! $contactChannel->is_active,
        ])->save();

        $this->auditLogService->record(
            action: 'contact_channel.toggle',
            module: 'contact_channels',
            target: $contactChannel,
            oldValues: $oldValues,
            newValues: $this->auditPayload($contactChannel->refresh()),
            request: $request,
        );

        return $contactChannel;
    }

    private function payload(
        ExamSession $examSession,
        array $data,
        ?UploadedFile $qrImage,
        ?ContactChannel $existing = null,
    ): array {
        return [
            'exam_session_id' => $examSession->id,
            'type' => $data['type'],
            'label' => $data['label'],
            'value' => $data['value'],
            'qr_image_path' => $qrImage?->store('contact-channels', 'public') ?? $existing?->qr_image_path,
            'display_order' => $data['display_order'] ?? 0,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];
    }

    private function auditPayload(ContactChannel $contactChannel): array
    {
        return $contactChannel->only([
            'id',
            'exam_session_id',
            'type',
            'label',
            'value',
            'qr_image_path',
            'display_order',
            'is_active',
        ]);
    }
}
