<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Project $project): bool
    {
        if ($user->role->seesAllProjects()) {
            return true;
        }

        return $project->members()->where('users.id', $user->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->role->canManageProjects();
    }

    public function update(User $user, Project $project): bool
    {
        return $user->role->canManageProjects();
    }

    public function activate(User $user, Project $project): bool
    {
        return $user->role->canManageProjects();
    }
}
