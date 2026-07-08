<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ContactChannel extends Model
{
    protected $fillable = [
        'exam_session_id',
        'type',
        'label',
        'value',
        'qr_image_path',
        'display_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'display_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function examSession(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class);
    }

    public function qrImageUrl(): ?string
    {
        return $this->qr_image_path
            ? Storage::disk('public')->url($this->qr_image_path)
            : null;
    }
}
