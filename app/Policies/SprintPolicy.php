<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\Sprint;
use App\Models\User;

class SprintPolicy
{
    public function create(User $user, Project $project): bool
    {
        return $user->role->canManageProjects() && ! $project->isLite();
    }

    public function update(User $user, Sprint $sprint): bool
    {
        return $user->role->canManageProjects() && ! $sprint->isCompleted();
    }

    public function start(User $user, Sprint $sprint): bool
    {
        return $user->role->canManageProjects() && $sprint->isPlanned();
    }

    public function complete(User $user, Sprint $sprint): bool
    {
        return $user->role->canManageProjects() && $sprint->isActive();
    }

    public function delete(User $user, Sprint $sprint): bool
    {
        return $user->role->canManageProjects() && $sprint->isPlanned();
    }
}
