<?php

namespace App\Models;

use App\Enums\Criticality;
use App\Enums\ProjectProfile;
use App\Enums\ProjectStatus;
use App\Enums\SprintStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Project extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'name',
        'description',
        'team_size',
        'duration_weeks',
        'criticality',
        'is_external_customer',
        'has_formal_contract',
        'suggested_profile',
        'profile',
        'suggestion_reason',
        'status',
        'wip_todo',
        'wip_in_progress',
        'wip_review',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'criticality' => Criticality::class,
            'is_external_customer' => 'boolean',
            'has_formal_contract' => 'boolean',
            'suggested_profile' => ProjectProfile::class,
            'profile' => ProjectProfile::class,
            'status' => ProjectStatus::class,
            'team_size' => 'integer',
            'duration_weeks' => 'integer',
            'wip_todo' => 'integer',
            'wip_in_progress' => 'integer',
            'wip_review' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps();
    }

    public function sprints(): HasMany
    {
        return $this->hasMany(Sprint::class)->orderBy('start_date');
    }

    public function activeSprint(): HasOne
    {
        return $this->hasOne(Sprint::class)->where('status', SprintStatus::Active->value);
    }

    public function workItems(): HasMany
    {
        return $this->hasMany(WorkItem::class);
    }

    public function risks(): HasMany
    {
        return $this->hasMany(Risk::class);
    }

    public function isLite(): bool
    {
        return $this->profile === ProjectProfile::Lite;
    }

    public function wipLimitFor(string $status): ?int
    {
        return match ($status) {
            'todo' => $this->wip_todo,
            'in_progress' => $this->wip_in_progress,
            'review' => $this->wip_review,
            default => null,
        };
    }

    public function nextItemKey(): string
    {
        $max = $this->workItems()
            ->pluck('key')
            ->map(function (string $key): int {
                $parts = explode('-', $key);

                return isset($parts[1]) ? (int) $parts[1] : 0;
            })
            ->max() ?? 0;

        return sprintf('%s-%d', $this->key, $max + 1);
    }
}
