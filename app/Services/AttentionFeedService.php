<?php

namespace App\Services;

use App\Enums\BugSeverity;
use App\Enums\WorkItemStatus;
use App\Enums\WorkItemType;
use App\Models\Project;
use App\Models\WorkItem;
use Illuminate\Support\Collection;

class AttentionFeedService
{
    /**
     * Auto-detect warnings for a project's board.
     *
     * @param  Collection<int, WorkItem>  $items
     * @return array<int, array{type: string, title: string, detail: string}>
     */
    public function detectForBoard(Project $project, Collection $items): array
    {
        $warnings = [];

        foreach ([WorkItemStatus::Todo, WorkItemStatus::InProgress, WorkItemStatus::Review] as $status) {
            $limit = $project->wipLimitFor($status->value);
            $count = $items->where('status', $status)->count();
            if ($limit !== null && $count > $limit) {
                $warnings[] = [
                    'type' => 'wip',
                    'title' => "WIP Exceeded: {$status->label()} ({$count} / {$limit})",
                    'detail' => 'Finish or move 1 item forward before pulling new work.',
                ];
            }
        }

        foreach ($items as $item) {
            if ($item->is_blocked && $item->blockedWorkingDays() > 3) {
                $ownerName = $item->blockedOwner?->name ?? 'Unassigned';
                $days = $item->blockedWorkingDays();
                $warnings[] = [
                    'type' => 'blocked',
                    'title' => "Blocked > 3 working days: {$item->key}",
                    'detail' => "Owner: {$ownerName} · ".($item->blocked_reason ?: 'Waiting')." ({$days}d).",
                ];
            }

            if ($item->type === WorkItemType::Bug && $item->severity === BugSeverity::S1 && $item->status !== WorkItemStatus::Done) {
                $warnings[] = [
                    'type' => 's1',
                    'title' => "Open S1 Bug: {$item->key}",
                    'detail' => $item->title.' · PM, PO & Dev notified.',
                ];
            }
        }

        return $warnings;
    }
}
