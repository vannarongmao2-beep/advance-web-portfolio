<?php

namespace App\Http\Controllers;

use App\Enums\BugSeverity;
use App\Enums\WorkItemType;
use App\Http\Requests\StoreBugReportRequest;
use App\Models\Project;
use App\Models\WorkItem;
use App\Services\BugTriageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BugTriageController extends Controller
{
    public function __construct(
        private readonly BugTriageService $triageService,
    ) {}

    public function create(Project $project): View
    {
        $this->authorize('view', $project);

        $relatedItems = $project->workItems()
            ->with('assignee')
            ->where('type', '!=', WorkItemType::Epic->value)
            ->orderBy('key')
            ->get();

        $initialPreview = $this->triageService->preview(
            $project,
            BugSeverity::S1,
            $relatedItems->first(),
        );

        return view('bugs.create', compact('project', 'relatedItems', 'initialPreview'));
    }

    public function preview(Request $request, Project $project): JsonResponse
    {
        $this->authorize('view', $project);

        $severity = BugSeverity::tryFrom((string) $request->query('severity', 's1')) ?? BugSeverity::S1;
        $relatedItemId = $request->query('related_item_id');
        $relatedItem = $relatedItemId ? WorkItem::with('assignee')->find($relatedItemId) : null;

        $preview = $this->triageService->preview($project, $severity, $relatedItem);

        return response()->json([
            'destination' => $preview['destination'],
            'flag' => $preview['flag'],
            'recipients' => $preview['recipients']->map(fn ($user) => [
                'name' => $user->name,
                'role' => $user->role->label(),
            ])->values(),
        ]);
    }

    public function store(StoreBugReportRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('create', [WorkItem::class, $project]);

        $bug = $this->triageService->createAndRoute($project, $request->validated(), $request->user());

        $redirectRoute = $bug->sprint_id ? 'board.index' : 'backlog.index';

        return redirect()
            ->route($redirectRoute, $project)
            ->with('status', "Bug {$bug->key} ({$bug->severity->shortLabel()}) logged and routed.");
    }
}
