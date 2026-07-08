<?php

namespace App\Models;

use App\Enums\LiveMessageLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LiveMessage extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'exam_session_id',
        'message',
        'level',
        'starts_at',
        'ends_at',
        'is_active',
        'created_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'level' => LiveMessageLevel::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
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
}
