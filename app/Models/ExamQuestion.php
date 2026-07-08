<?php

namespace App\Models;

use App\Enums\ExamQuestionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamQuestion extends Model
{
    protected $fillable = [
        'exam_session_id',
        'viewer_session_id',
        'workstation_name',
        'subject_code',
        'question_type',
        'question_text',
        'status',
        'answered_by',
        'answer_text',
        'asked_at',
        'answered_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ExamQuestionStatus::class,
            'asked_at' => 'datetime',
            'answered_at' => 'datetime',
        ];
    }

    public function examSession(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class);
    }

    public function viewerSession(): BelongsTo
    {
        return $this->belongsTo(ViewerSession::class);
    }

    public function answerer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'answered_by');
    }
}
