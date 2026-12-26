<?php

namespace App\Models;

use App\Enums\WorkItemStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkItemStatusHistory extends Model
{
    protected $fillable = [
        'work_item_id',
        'from_status',
        'to_status',
        'changed_by',
        'changed_at',
    ];

    protected function casts(): array
    {
        return [
            'from_status' => WorkItemStatus::class,
            'to_status' => WorkItemStatus::class,
            'changed_at' => 'datetime',
        ];
    }

    public function workItem(): BelongsTo
    {
        return $this->belongsTo(WorkItem::class);
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
