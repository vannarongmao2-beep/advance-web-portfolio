<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRiskRequest;
use App\Models\Project;
use App\Models\Risk;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RiskController extends Controller
{
    public function index(Project $project): View
    {
        $this->authorize('view', $project);

        $risks = $project->risks()->with('owner')->orderByDesc('score')->get();
        $users = User::orderBy('name')->get();

        $heatMap = [];
        for ($prob = 5; $prob >= 1; $prob--) {
            for ($impact = 1; $impact <= 5; $impact++) {
                $heatMap[$prob][$impact] = $risks->filter(
                    fn (Risk $r) => $r->probability === $prob && $r->impact === $impact
                )->values();
            }
        }

        return view('risks.index', compact('project', 'risks', 'users', 'heatMap'));
    }

    public function store(StoreRiskRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('view', $project);

        $project->risks()->create($request->validated());

        return redirect()
            ->route('risks.index', $project)
            ->with('status', 'Risk logged.');
    }

    public function destroy(Project $project, Risk $risk): RedirectResponse
    {
        $this->authorize('update', $project);

        $risk->delete();

        return redirect()
            ->route('risks.index', $project)
            ->with('status', 'Risk removed.');
    }
}
