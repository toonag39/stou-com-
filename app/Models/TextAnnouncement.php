<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class TextAnnouncement extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'exam_session_id',
        'title',
        'body',
        'level',
        'font_family',
        'font_size',
        'text_align',
        'display_order',
        'is_pinned',
        'show_on_countdown',
        'show_on_exam_countdown',
        'show_on_submission_countdown',
        'is_active',
        'starts_at',
        'ends_at',
        'copied_from_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'font_size' => 'integer',
            'display_order' => 'integer',
            'is_pinned' => 'boolean',
            'show_on_countdown' => 'boolean',
            'show_on_exam_countdown' => 'boolean',
            'show_on_submission_countdown' => 'boolean',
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
}
