<?php

namespace App\Http\Controllers;

use App\Enums\BugSeverity;
use App\Enums\WorkItemStatus;
use App\Enums\WorkItemType;
use App\Models\Project;
use App\Models\User;
use App\Models\WorkItem;
use App\Services\AttentionFeedService;
use App\Services\WorkItemService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BoardController extends Controller
{
    public function __construct(
        private readonly WorkItemService $workItemService,
        private readonly AttentionFeedService $attentionFeed,
    ) {}

    public function index(Request $request, Project $project): View
    {
        $this->authorize('view', $project);

        $activeSprint = $project->isLite() ? null : $project->activeSprint;

        $itemsQuery = $project->workItems()
            ->with(['assignee', 'blockedOwner', 'epic'])
            ->where('type', '!=', WorkItemType::Epic->value);

        if ($activeSprint) {
            $itemsQuery->where('sprint_id', $activeSprint->id);
        } elseif (! $project->isLite()) {
            $itemsQuery->whereRaw('1 = 0');
        }

        $allItems = $itemsQuery->orderBy('position')->get();

        $filter = $request->query('filter', 'all');
        $filteredItems = match ($filter) {
            'blocked' => $allItems->where('is_blocked', true),
            's1' => $allItems->filter(fn (WorkItem $i) => $i->type === WorkItemType::Bug && $i->severity === BugSeverity::S1),
            default => $allItems,
        };

        $columns = [
            WorkItemStatus::Todo->value => [
                'status' => WorkItemStatus::Todo,
                'items' => $filteredItems->where('status', WorkItemStatus::Todo)->values(),
                'count' => $allItems->where('status', WorkItemStatus::Todo)->count(),
                'limit' => $project->wip_todo,
            ],
            WorkItemStatus::InProgress->value => [
                'status' => WorkItemStatus::InProgress,
                'items' => $filteredItems->where('status', WorkItemStatus::InProgress)->values(),
                'count' => $allItems->where('status', WorkItemStatus::InProgress)->count(),
                'limit' => $project->wip_in_progress,
            ],
            WorkItemStatus::Review->value => [
                'status' => WorkItemStatus::Review,
                'items' => $filteredItems->where('status', WorkItemStatus::Review)->values(),
                'count' => $allItems->where('status', WorkItemStatus::Review)->count(),
                'limit' => $project->wip_review,
            ],
            WorkItemStatus::Done->value => [
                'status' => WorkItemStatus::Done,
                'items' => $filteredItems->where('status', WorkItemStatus::Done)->values(),
                'count' => $allItems->where('status', WorkItemStatus::Done)->count(),
                'limit' => null,
            ],
        ];

        $warnings = $this->attentionFeed->detectForBoard($project, $allItems);
        $users = User::orderBy('name')->get();

        return view('board.index', compact(
            'project',
            'activeSprint',
            'allItems',
            'columns',
            'filter',
            'warnings',
            'users',
        ));
    }

    public function moveStatus(Request $request, Project $project, WorkItem $workItem): RedirectResponse
    {
        $this->authorize('update', $workItem);

        $data = $request->validate([
            'status' => ['required', 'string'],
        ]);

        $toStatus = WorkItemStatus::from($data['status']);
        $this->workItemService->transitionStatus($workItem, $toStatus, $request->user());

        return redirect()
            ->route('board.index', $project)
            ->with('status', "{$workItem->key} moved to {$toStatus->label()}.");
    }

    public function toggleBlock(Request $request, Project $project, WorkItem $workItem): RedirectResponse
    {
        $this->authorize('update', $workItem);

        $data = $request->validate([
            'is_blocked' => ['required', 'boolean'],
            'blocked_reason' => ['nullable', 'string', 'max:255'],
            'blocked_owner_id' => ['nullable', 'exists:users,id'],
        ]);

        $this->workItemService->toggleBlocked(
            $workItem,
            (bool) $data['is_blocked'],
            $data['blocked_reason'] ?? null,
            isset($data['blocked_owner_id']) ? (int) $data['blocked_owner_id'] : null,
        );

        return redirect()->route('board.index', $project);
    }

    public function updateWip(Request $request, Project $project): RedirectResponse
    {
        $this->authorize('update', $project);

        $data = $request->validate([
            'wip_todo' => ['required', 'integer', 'min:1', 'max:50'],
            'wip_in_progress' => ['required', 'integer', 'min:1', 'max:50'],
            'wip_review' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $project->update($data);

        return redirect()
            ->route('board.index', $project)
            ->with('status', 'WIP limits updated.');
    }
}
