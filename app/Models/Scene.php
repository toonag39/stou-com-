<?php

namespace App\Models;

use App\Enums\SceneType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Scene extends Model
{
    protected $fillable = [
        'exam_session_id',
        'layout_id',
        'code',
        'name_th',
        'scene_type',
        'config_json',
        'display_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'scene_type' => SceneType::class,
            'config_json' => 'array',
            'display_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function examSession(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class);
    }

    public function layout(): BelongsTo
    {
        return $this->belongsTo(Layout::class);
    }
}
