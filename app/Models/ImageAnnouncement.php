<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class ImageAnnouncement extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'exam_session_id',
        'title',
        'image_path',
        'display_mode',
        'display_order',
        'is_pinned',
        'is_active',
        'starts_at',
        'ends_at',
        'copied_from_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'display_order' => 'integer',
            'is_pinned' => 'boolean',
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function examSession(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function copiedFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'copied_from_id');
    }

    public function imageUrl(): string
    {
        return Storage::disk('public')->url($this->image_path);
    }
}
