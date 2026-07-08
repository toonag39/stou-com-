<?php

namespace App\Models;

use App\Enums\ViewerSessionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ViewerSession extends Model
{
    protected $fillable = [
        'exam_session_id',
        'workstation_name',
        'session_token_hash',
        'duty_started_at',
        'audio_enabled',
        'last_seen_at',
        'ip_address',
        'user_agent',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'duty_started_at' => 'datetime',
            'audio_enabled' => 'boolean',
            'last_seen_at' => 'datetime',
            'status' => ViewerSessionStatus::class,
        ];
    }

    public function examSession(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class);
    }

    public function problemReports(): HasMany
    {
        return $this->hasMany(ProblemReport::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(ExamQuestion::class);
    }

    public function voicePlaybackLogs(): HasMany
    {
        return $this->hasMany(VoicePlaybackLog::class);
    }
}
