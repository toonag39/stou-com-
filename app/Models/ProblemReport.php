<?php

namespace App\Models;

use App\Enums\ProblemReportStatus;
use App\Enums\ProblemUrgency;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProblemReport extends Model
{
    protected $fillable = [
        'exam_session_id',
        'viewer_session_id',
        'reporter_workstation',
        'problem_type',
        'urgency',
        'description',
        'status',
        'assigned_to',
        'received_at',
        'resolved_at',
        'resolution_note',
    ];

    protected function casts(): array
    {
        return [
            'urgency' => ProblemUrgency::class,
            'status' => ProblemReportStatus::class,
            'received_at' => 'datetime',
            'resolved_at' => 'datetime',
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

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
