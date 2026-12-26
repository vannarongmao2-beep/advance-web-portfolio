<?php

namespace App\Models;

use App\Enums\BugSeverity;
use App\Enums\Priority;
use App\Enums\WorkItemStatus;
use App\Enums\WorkItemType;
use App\Services\WorkingDayService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'sprint_id',
        'epic_id',
        'key',
        'title',
        'description',
        'type',
        'status',
        'priority',
        'severity',
        'points',
        'position',
        'assignee_id',
        'reporter_id',
        'needs_triage',
        'flagged_for_planning',
        'where_found',
        'steps_to_reproduce',
        'expected_result',
        'actual_result',
        'started_at',
        'done_at',
        'reopened_count',
        'is_blocked',
        'blocked_reason',
        'blocked_owner_id',
        'blocked_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => WorkItemType::class,
            'status' => WorkItemStatus::class,
            'priority' => Priority::class,
            'severity' => BugSeverity::class,
            'points' => 'integer',
            'position' => 'integer',
            'needs_triage' => 'boolean',
            'flagged_for_planning' => 'boolean',
            'started_at' => 'datetime',
            'done_at' => 'datetime',
            'reopened_count' => 'integer',
            'is_blocked' => 'boolean',
            'blocked_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function sprint(): BelongsTo
    {
        return $this->belongsTo(Sprint::class);
    }

    public function epic(): BelongsTo
    {
        return $this->belongsTo(self::class, 'epic_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'epic_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function blockedOwner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_owner_id');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(WorkItemStatusHistory::class)->orderByDesc('changed_at');
    }

    public function workingDayAge(): int
    {
        $start = $this->started_at ?? $this->created_at;
        if (! $start) {
            return 0;
        }

        $end = $this->done_at ?? now();

        return app(WorkingDayService::class)->between($start, $end);
    }

    public function blockedWorkingDays(): int
    {
        if (! $this->is_blocked || ! $this->blocked_at) {
            return 0;
        }

        return app(WorkingDayService::class)->between($this->blocked_at, now());
    }
}
