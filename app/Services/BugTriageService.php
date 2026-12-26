<?php

namespace App\Services;

use App\Enums\BugSeverity;
use App\Enums\Priority;
use App\Enums\UserRole;
use App\Enums\WorkItemStatus;
use App\Enums\WorkItemType;
use App\Models\Project;
use App\Models\User;
use App\Models\WorkItem;
use App\Notifications\BugTriagedNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class BugTriageService
{
    /**
     * Determine who should be notified and where the bug will be routed.
     *
     * @return array{destination: string, recipients: Collection<int, User>, flag: ?string}
     */
    public function preview(Project $project, BugSeverity $severity, ?WorkItem $relatedItem = null): array
    {
        $activeSprint = $project->activeSprint;

        $pmUsers = $project->members()->where('users.role', UserRole::PM->value)->get();
        if ($pmUsers->isEmpty()) {
            $pmUsers = User::where('role', UserRole::PM->value)->get();
        }

        $poUsers = $project->members()->where('users.role', UserRole::PO->value)->get();
        if ($poUsers->isEmpty()) {
            $poUsers = User::where('role', UserRole::PO->value)->get();
        }

        return match ($severity) {
            BugSeverity::S1 => [
                'destination' => $activeSprint
                    ? "Added immediately to Active Sprint ({$activeSprint->name})."
                    : 'No active sprint found — added to top of backlog labeled Needs triage.',
                'recipients' => $pmUsers
                    ->merge($poUsers)
                    ->when($relatedItem?->assignee, fn (Collection $c) => $c->push($relatedItem->assignee))
                    ->unique('id')
                    ->values(),
                'flag' => 'Critical S1 escalation',
            ],
            BugSeverity::S2 => [
                'destination' => 'Placed at top of backlog and flagged for PM & PO.',
                'recipients' => $pmUsers->merge($poUsers)->unique('id')->values(),
                'flag' => 'Plan within 1 working day',
            ],
            BugSeverity::S3, BugSeverity::S4 => [
                'destination' => 'Placed at top of backlog labeled Needs triage.',
                'recipients' => collect(),
                'flag' => 'Needs triage',
            ],
        };
    }

    public function createAndRoute(Project $project, array $data, User $reporter): WorkItem
    {
        $severity = BugSeverity::from($data['severity']);
        $relatedItem = isset($data['related_item_id']) && $data['related_item_id']
            ? WorkItem::with('assignee')->find($data['related_item_id'])
            : null;

        $preview = $this->preview($project, $severity, $relatedItem);
        $activeSprint = $project->activeSprint;

        return DB::transaction(function () use ($project, $data, $severity, $relatedItem, $preview, $activeSprint, $reporter): WorkItem {
            $isS1WithSprint = $severity === BugSeverity::S1 && $activeSprint !== null;
            $goesToTopOfBacklog = ! $isS1WithSprint;

            if ($goesToTopOfBacklog) {
                $project->workItems()->whereNull('sprint_id')->increment('position');
            }

            $priority = match ($severity) {
                BugSeverity::S1 => Priority::Critical,
                BugSeverity::S2 => Priority::High,
                BugSeverity::S3 => Priority::Medium,
                BugSeverity::S4 => Priority::Low,
            };

            $bug = $project->workItems()->create([
                'sprint_id' => $isS1WithSprint ? $activeSprint->id : null,
                'epic_id' => $relatedItem?->epic_id,
                'key' => $project->nextItemKey(),
                'title' => $data['title'],
                'type' => WorkItemType::Bug,
                'status' => WorkItemStatus::Todo,
                'priority' => $priority,
                'severity' => $severity,
                'points' => 2,
                'position' => $goesToTopOfBacklog ? 1 : (($activeSprint->workItems()->max('position') ?? 0) + 1),
                'assignee_id' => $severity === BugSeverity::S1 ? $relatedItem?->assignee_id : null,
                'reporter_id' => $reporter->id,
                'needs_triage' => in_array($severity, [BugSeverity::S3, BugSeverity::S4], true) || ($severity === BugSeverity::S1 && ! $activeSprint),
                'flagged_for_planning' => $severity === BugSeverity::S2,
                'where_found' => $data['where_found'] ?? null,
                'steps_to_reproduce' => $data['steps_to_reproduce'] ?? null,
                'expected_result' => $data['expected_result'] ?? null,
                'actual_result' => $data['actual_result'] ?? null,
            ]);

            if ($preview['recipients']->isNotEmpty()) {
                $message = $severity === BugSeverity::S2
                    ? "{$bug->key}: {$bug->title} — plan within 1 working day."
                    : "{$bug->key}: {$bug->title} — auto-routed to {$activeSprint?->name}.";

                Notification::send($preview['recipients'], new BugTriagedNotification($bug, $message));
            }

            return $bug;
        });
    }
}
