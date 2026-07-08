<?php

namespace App\Models;

use App\Enums\DisplayMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DisplayState extends Model
{
    public const CREATED_AT = null;

    protected $fillable = [
        'exam_session_id',
        'current_scene_id',
        'mode',
        'auto_playlist_id',
        'emergency_scene_id',
        'updated_by',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'mode' => DisplayMode::class,
            'updated_at' => 'datetime',
        ];
    }

    public function examSession(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class);
    }

    public function currentScene(): BelongsTo
    {
        return $this->belongsTo(Scene::class, 'current_scene_id');
    }

    public function emergencyScene(): BelongsTo
    {
        return $this->belongsTo(Scene::class, 'emergency_scene_id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
