<?php

namespace App\Services;

use App\Enums\WorkItemStatus;
use App\Models\Project;
use App\Models\User;
use App\Models\WorkItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WorkItemService
{
    public function reorderBacklog(Project $project, array $orderedIds): void
    {
        DB::transaction(function () use ($project, $orderedIds): void {
            foreach (array_values($orderedIds) as $index => $id) {
                $project->workItems()
                    ->where('id', $id)
                    ->update(['position' => $index + 1]);
            }
        });
    }

    public function transitionStatus(WorkItem $item, WorkItemStatus $toStatus, User $actor): WorkItem
    {
        if ($item->sprint && $item->sprint->isCompleted()) {
            throw ValidationException::withMessages([
                'status' => 'Items in a completed sprint are read-only.',
            ]);
        }

        $fromStatus = $item->status;
        if ($fromStatus === $toStatus) {
            return $item;
        }

        return DB::transaction(function () use ($item, $fromStatus, $toStatus, $actor): WorkItem {
            $updates = ['status' => $toStatus];

            if ($toStatus === WorkItemStatus::InProgress && $item->started_at === null) {
                $updates['started_at'] = now();
            }

            if ($toStatus === WorkItemStatus::Done) {
                $updates['done_at'] = now();
            } elseif ($fromStatus === WorkItemStatus::Done) {
                $updates['done_at'] = null;
                $updates['reopened_count'] = $item->reopened_count + 1;
            }

            $item->update($updates);

            $item->statusHistories()->create([
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'changed_by' => $actor->id,
                'changed_at' => now(),
            ]);

            return $item->fresh();
        });
    }

    public function toggleBlocked(
        WorkItem $item,
        bool $isBlocked,
        ?string $reason = null,
        ?int $ownerId = null,
    ): WorkItem {
        if ($isBlocked) {
            $item->update([
                'is_blocked' => true,
                'blocked_reason' => $reason,
                'blocked_owner_id' => $ownerId,
                'blocked_at' => $item->blocked_at ?? now(),
            ]);
        } else {
            $item->update([
                'is_blocked' => false,
                'blocked_reason' => null,
                'blocked_owner_id' => null,
                'blocked_at' => null,
            ]);
        }

        return $item->fresh();
    }
}
