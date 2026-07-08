<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AutoPlaylistItem extends Model
{
    protected $fillable = [
        'auto_playlist_id',
        'scene_id',
        'display_order',
        'duration_seconds',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'display_order' => 'integer',
            'duration_seconds' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function playlist(): BelongsTo
    {
        return $this->belongsTo(AutoPlaylist::class, 'auto_playlist_id');
    }

    public function scene(): BelongsTo
    {
        return $this->belongsTo(Scene::class);
    }
}
