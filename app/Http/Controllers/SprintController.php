<?php

namespace App\Http\Controllers;

use App\Http\Requests\StartSprintRequest;
use App\Http\Requests\StoreSprintRequest;
use App\Models\Project;
use App\Models\Sprint;
use App\Services\SprintService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SprintController extends Controller
{
    public function __construct(
        private readonly SprintService $sprintService,
    ) {}

    public function store(StoreSprintRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('create', [Sprint::class, $project]);

        $sprint = $this->sprintService->createSprint($project, $request->validated());

        return redirect()
            ->route('backlog.index', $project)
            ->with('status', "Sprint '{$sprint->name}' created.");
    }

    public function start(StartSprintRequest $request, Project $project, Sprint $sprint): RedirectResponse
    {
        $this->authorize('start', $sprint);

        $this->sprintService->startSprint(
            $sprint,
            $request->validated('over_capacity_note'),
            $request->validated('capacity_points') !== null ? (int) $request->validated('capacity_points') : null,
        );

        return redirect()
            ->route('board.index', $project)
            ->with('status', "Sprint '{$sprint->name}' is now active.");
    }

    public function complete(Request $request, Project $project, Sprint $sprint): RedirectResponse
    {
        $this->authorize('complete', $sprint);

        $destinationId = $request->input('destination_sprint_id');
        $destination = $destinationId ? Sprint::find($destinationId) : null;

        $this->sprintService->completeSprint($sprint, $destination);

        return redirect()
            ->route('backlog.index', $project)
            ->with('status', "Sprint '{$sprint->name}' completed.");
    }

    public function destroy(Project $project, Sprint $sprint): RedirectResponse
    {
        $this->authorize('delete', $sprint);

        $this->sprintService->deletePlannedSprint($sprint);

        return redirect()
            ->route('backlog.index', $project)
            ->with('status', 'Planned sprint deleted and items returned to the top of the backlog.');
    }
}
