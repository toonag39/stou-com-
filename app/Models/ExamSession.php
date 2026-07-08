<?php

namespace App\Models;

use App\Enums\ExamSessionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExamSession extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'academic_year',
        'semester',
        'exam_type',
        'display_title',
        'exam_date',
        'round_name',
        'start_time',
        'end_time',
        'submission_end_time',
        'status',
        'viewer_shared_password_hash',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'exam_date' => 'date',
            'start_time' => 'datetime',
            'end_time' => 'datetime',
            'submission_end_time' => 'datetime',
            'status' => ExamSessionStatus::class,
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scenes(): HasMany
    {
        return $this->hasMany(Scene::class);
    }

    public function displayState(): HasOne
    {
        return $this->hasOne(DisplayState::class);
    }

    public function liveMessages(): HasMany
    {
        return $this->hasMany(LiveMessage::class);
    }

    public function textAnnouncements(): HasMany
    {
        return $this->hasMany(TextAnnouncement::class);
    }

    public function imageAnnouncements(): HasMany
    {
        return $this->hasMany(ImageAnnouncement::class);
    }

    public function voiceBroadcasts(): HasMany
    {
        return $this->hasMany(VoiceBroadcast::class);
    }

    public function autoPlaylists(): HasMany
    {
        return $this->hasMany(AutoPlaylist::class);
    }

    public function contactChannels(): HasMany
    {
        return $this->hasMany(ContactChannel::class);
    }

    public function viewerSessions(): HasMany
    {
        return $this->hasMany(ViewerSession::class);
    }

    public function problemReports(): HasMany
    {
        return $this->hasMany(ProblemReport::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(ExamQuestion::class);
    }
}
