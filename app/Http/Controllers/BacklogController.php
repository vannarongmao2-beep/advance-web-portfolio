<?php

namespace App\Http\Controllers;

use App\Enums\SprintStatus;
use App\Enums\WorkItemStatus;
use App\Enums\WorkItemType;
use App\Http\Requests\StoreWorkItemRequest;
use App\Models\Project;
use App\Models\User;
use App\Models\WorkItem;
use App\Services\SprintService;
use App\Services\WorkItemService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BacklogController extends Controller
{
    public function __construct(
        private readonly SprintService $sprintService,
        private readonly WorkItemService $workItemService,
    ) {}

    public function index(Project $project): View
    {
        $this->authorize('view', $project);

        $sprints = $project->isLite()
            ? collect()
            : $project->sprints()
                ->with(['workItems' => fn ($q) => $q->with('assignee')])
                ->orderByRaw("CASE status WHEN 'active' THEN 1 WHEN 'planned' THEN 2 ELSE 3 END")
                ->orderBy('start_date')
                ->get();

        $activeSprint = $sprints->firstWhere('status', SprintStatus::Active);
        $plannedSprints = $sprints->where('status', SprintStatus::Planned)->values();
        $completedSprints = $sprints->where('status', SprintStatus::Completed)->values();

        $checklists = [];
        foreach ($plannedSprints as $sprint) {
            $checklists[$sprint->id] = $this->sprintService->buildChecklist($sprint);
        }

        $workItems = $project->workItems()
            ->with(['epic', 'assignee', 'sprint'])
            ->where('type', '!=', WorkItemType::Epic->value)
            ->orderByRaw('CASE WHEN sprint_id IS NULL THEN 0 ELSE 1 END')
            ->orderBy('position')
            ->get();

        $epics = $project->workItems()
            ->where('type', WorkItemType::Epic->value)
            ->orderBy('key')
            ->get();

        $users = User::orderBy('name')->get();

        return view('backlog.index', compact(
            'project',
            'activeSprint',
            'plannedSprints',
            'completedSprints',
            'checklists',
            'workItems',
            'epics',
            'users',
        ));
    }

    public function storeItem(StoreWorkItemRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('create', [WorkItem::class, $project]);

        $data = $request->validated();
        $maxPos = (int) ($project->workItems()->max('position') ?? 0);

        $project->workItems()->create([
            'key' => $project->nextItemKey(),
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'type' => $data['type'],
            'status' => WorkItemStatus::Todo,
            'priority' => $data['priority'],
            'points' => $data['points'] ?? null,
            'epic_id' => $data['epic_id'] ?? null,
            'sprint_id' => $project->isLite() ? null : ($data['sprint_id'] ?? null),
            'assignee_id' => $data['assignee_id'] ?? null,
            'reporter_id' => $request->user()->id,
            'position' => $maxPos + 1,
        ]);

        return redirect()
            ->route('backlog.index', $project)
            ->with('status', 'Work item created.');
    }

    public function reorder(Request $request, Project $project): JsonResponse
    {
        $this->authorize('view', $project);

        $data = $request->validate([
            'ordered_ids' => ['required', 'array'],
            'ordered_ids.*' => ['integer', 'exists:work_items,id'],
        ]);

        $this->workItemService->reorderBacklog($project, $data['ordered_ids']);

        return response()->json(['status' => 'ok']);
    }
}
