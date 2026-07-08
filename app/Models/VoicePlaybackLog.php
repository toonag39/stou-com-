<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VoicePlaybackLog extends Model
{
    protected $fillable = [
        'voice_broadcast_id',
        'viewer_session_id',
        'played_at',
        'playback_status',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'played_at' => 'datetime',
        ];
    }

    public function voiceBroadcast(): BelongsTo
    {
        return $this->belongsTo(VoiceBroadcast::class);
    }

    public function viewerSession(): BelongsTo
    {
        return $this->belongsTo(ViewerSession::class);
    }
}
