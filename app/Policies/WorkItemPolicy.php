<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;
use App\Models\WorkItem;

class WorkItemPolicy
{
    public function create(User $user, Project $project): bool
    {
        if ($user->role->seesAllProjects()) {
            return true;
        }

        return $project->members()->where('users.id', $user->id)->exists();
    }

    public function update(User $user, WorkItem $workItem): bool
    {
        if ($workItem->sprint && $workItem->sprint->isCompleted()) {
            return false;
        }

        if ($user->role->seesAllProjects()) {
            return true;
        }

        return $workItem->project->members()->where('users.id', $user->id)->exists();
    }
}
