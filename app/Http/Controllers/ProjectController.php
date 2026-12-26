<?php

namespace App\Http\Controllers;

use App\Enums\Criticality;
use App\Enums\ProjectProfile;
use App\Enums\ProjectStatus;
use App\Http\Requests\StoreProjectRequest;
use App\Models\Project;
use App\Services\ProjectProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function __construct(
        private readonly ProjectProfileService $profileService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $projectsQuery = Project::with(['activeSprint'])->orderBy('id');
        if (! $user->role->seesAllProjects()) {
            $projectsQuery->whereHas('members', fn ($q) => $q->where('users.id', $user->id));
        }

        $projects = $projectsQuery->get();

        return view('projects.index', compact('projects'));
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $criticality = Criticality::from($data['criticality']);
        $isExternal = (bool) ($data['is_external_customer'] ?? false);
        $hasContract = (bool) ($data['has_formal_contract'] ?? false);

        $suggestion = $this->profileService->suggest(
            (int) $data['team_size'],
            (int) $data['duration_weeks'],
            $criticality,
            $isExternal,
            $hasContract,
        );

        $chosenProfile = isset($data['profile']) && $data['profile'] !== ''
            ? ProjectProfile::from($data['profile'])
            : $suggestion['profile'];

        $project = Project::create([
            'key' => strtoupper($data['key']),
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'team_size' => (int) $data['team_size'],
            'duration_weeks' => (int) $data['duration_weeks'],
            'criticality' => $criticality,
            'is_external_customer' => $isExternal,
            'has_formal_contract' => $hasContract,
            'suggested_profile' => $suggestion['profile'],
            'profile' => $chosenProfile,
            'suggestion_reason' => $suggestion['reason'],
            'status' => ProjectStatus::Draft,
            'created_by' => $request->user()->id,
        ]);

        $project->members()->syncWithoutDetaching([
            $request->user()->id => ['role' => $request->user()->role->value],
        ]);

        return redirect()
            ->route('projects.index')
            ->with('status', "Draft project {$project->key} created ({$chosenProfile->label()} profile).");
    }

    public function activate(Project $project): RedirectResponse
    {
        $this->authorize('activate', $project);

        $project->update(['status' => ProjectStatus::Active]);

        return redirect()
            ->route('projects.index')
            ->with('status', "{$project->key} · {$project->name} is now Active.");
    }
}
