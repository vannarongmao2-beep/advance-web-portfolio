<?php

namespace App\Models;

use App\Enums\SprintStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sprint extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'name',
        'goal',
        'start_date',
        'end_date',
        'capacity_points',
        'over_capacity_note',
        'status',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'capacity_points' => 'integer',
            'status' => SprintStatus::class,
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function workItems(): HasMany
    {
        return $this->hasMany(WorkItem::class)->orderBy('position');
    }

    public function isCompleted(): bool
    {
        return $this->status === SprintStatus::Completed;
    }

    public function isActive(): bool
    {
        return $this->status === SprintStatus::Active;
    }

    public function isPlanned(): bool
    {
        return $this->status === SprintStatus::Planned;
    }

    public function committedPoints(): int
    {
        return (int) $this->workItems->sum('points');
    }
}
