<?php

namespace App\Models;

use App\Enums\RiskStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Risk extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'title',
        'description',
        'probability',
        'impact',
        'score',
        'mitigation',
        'owner_id',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'probability' => 'integer',
            'impact' => 'integer',
            'score' => 'integer',
            'status' => RiskStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Risk $risk): void {
            $risk->score = (int) $risk->probability * (int) $risk->impact;
        });
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function level(): string
    {
        return match (true) {
            $this->score >= 15 => 'critical',
            $this->score >= 9 => 'high',
            $this->score >= 5 => 'medium',
            default => 'low',
        };
    }
}
