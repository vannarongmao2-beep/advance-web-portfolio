<?php

namespace App\Services;

use App\Enums\SprintStatus;
use App\Enums\WorkItemStatus;
use App\Models\Project;
use App\Models\Sprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SprintService
{
    public function createSprint(Project $project, array $data): Sprint
    {
        $this->ensureNoOverlappingDates($project, $data['start_date'], $data['end_date']);

        return $project->sprints()->create([
            'name' => $data['name'],
            'goal' => $data['goal'] ?? null,
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'capacity_points' => $data['capacity_points'] ?? 25,
            'status' => SprintStatus::Planned,
        ]);
    }

    public function ensureNoOverlappingDates(Project $project, string $startDate, string $endDate, ?int $ignoreSprintId = null): void
    {
        $overlap = $project->sprints()
            ->when($ignoreSprintId, fn ($q) => $q->where('id', '!=', $ignoreSprintId))
            ->where(function ($q) use ($startDate, $endDate): void {
                $q->where('start_date', '<=', $endDate)
                    ->where('end_date', '>=', $startDate);
            })
            ->exists();

        if ($overlap) {
            throw ValidationException::withMessages([
                'start_date' => 'Sprint dates cannot overlap with an existing sprint in this project.',
            ]);
        }
    }

    /**
     * @return array{
     *   committed_points: int,
     *   capacity_points: int,
     *   is_over_capacity: bool,
     *   over_by: int,
     *   total_items: int,
     *   assigned_items: int,
     *   all_assigned: bool,
     *   has_goal: bool
     * }
     */
    public function buildChecklist(Sprint $sprint): array
    {
        $items = $sprint->relationLoaded('workItems') ? $sprint->workItems : $sprint->workItems()->get();
        $committed = (int) $items->sum('points');
        $capacity = (int) $sprint->capacity_points;
        $total = $items->count();
        $assigned = $items->whereNotNull('assignee_id')->count();

        return [
            'committed_points' => $committed,
            'capacity_points' => $capacity,
            'is_over_capacity' => $committed > $capacity,
            'over_by' => max(0, $committed - $capacity),
            'total_items' => $total,
            'assigned_items' => $assigned,
            'all_assigned' => $total > 0 && $assigned === $total,
            'has_goal' => filled($sprint->goal),
        ];
    }

    public function startSprint(Sprint $sprint, ?string $overCapacityNote = null, ?int $capacityPoints = null): Sprint
    {
        if (! $sprint->isPlanned()) {
            throw ValidationException::withMessages([
                'sprint' => 'Only planned sprints can be started.',
            ]);
        }

        $hasActive = $sprint->project->sprints()
            ->where('status', SprintStatus::Active->value)
            ->exists();

        if ($hasActive) {
            throw ValidationException::withMessages([
                'sprint' => 'Only one sprint may be active per project at a time.',
            ]);
        }

        if ($capacityPoints !== null) {
            $sprint->capacity_points = $capacityPoints;
        }

        $checklist = $this->buildChecklist($sprint);
        if ($checklist['is_over_capacity'] && blank($overCapacityNote)) {
            throw ValidationException::withMessages([
                'over_capacity_note' => 'A note is required when selected points exceed sprint capacity.',
            ]);
        }

        $sprint->update([
            'status' => SprintStatus::Active,
            'capacity_points' => $sprint->capacity_points,
            'over_capacity_note' => $overCapacityNote,
            'started_at' => now(),
        ]);

        return $sprint->fresh();
    }

    public function completeSprint(Sprint $sprint, ?Sprint $destinationSprint = null): Sprint
    {
        if (! $sprint->isActive()) {
            throw ValidationException::withMessages([
                'sprint' => 'Only active sprints can be completed.',
            ]);
        }

        if ($destinationSprint && $destinationSprint->project_id !== $sprint->project_id) {
            throw ValidationException::withMessages([
                'destination_sprint_id' => 'Destination sprint must belong to the same project.',
            ]);
        }

        if ($destinationSprint && $destinationSprint->isCompleted()) {
            throw ValidationException::withMessages([
                'destination_sprint_id' => 'Cannot move unfinished items into a completed sprint.',
            ]);
        }

        return DB::transaction(function () use ($sprint, $destinationSprint): Sprint {
            $unfinished = $sprint->workItems()
                ->where('status', '!=', WorkItemStatus::Done->value)
                ->get();

            foreach ($unfinished as $item) {
                $item->update([
                    'sprint_id' => $destinationSprint?->id,
                ]);
            }

            $sprint->update([
                'status' => SprintStatus::Completed,
                'completed_at' => now(),
            ]);

            return $sprint->fresh();
        });
    }

    public function deletePlannedSprint(Sprint $sprint): void
    {
        if (! $sprint->isPlanned()) {
            throw ValidationException::withMessages([
                'sprint' => 'Only planned sprints can be deleted.',
            ]);
        }

        DB::transaction(function () use ($sprint): void {
            $items = $sprint->workItems()->orderBy('position')->get();
            $count = $items->count();

            if ($count > 0) {
                $sprint->project->workItems()
                    ->whereNull('sprint_id')
                    ->increment('position', $count);

                foreach ($items as $index => $item) {
                    $item->update([
                        'sprint_id' => null,
                        'position' => $index + 1,
                    ]);
                }
            }

            $sprint->delete();
        });
    }
}
