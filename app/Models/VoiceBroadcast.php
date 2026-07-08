<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class VoiceBroadcast extends Model
{
    protected $fillable = [
        'exam_session_id',
        'message_text',
        'audio_path',
        'level',
        'status',
        'published_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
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

    public function playbackLogs(): HasMany
    {
        return $this->hasMany(VoicePlaybackLog::class);
    }

    public function audioUrl(): ?string
    {
        return $this->audio_path
            ? Storage::disk('public')->url($this->audio_path)
            : null;
    }
}
