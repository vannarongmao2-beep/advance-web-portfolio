<?php

namespace Database\Seeders;

use App\Enums\BugSeverity;
use App\Enums\Criticality;
use App\Enums\Priority;
use App\Enums\ProjectProfile;
use App\Enums\ProjectStatus;
use App\Enums\RiskStatus;
use App\Enums\SprintStatus;
use App\Enums\UserRole;
use App\Enums\WorkItemStatus;
use App\Enums\WorkItemType;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        $admin = User::updateOrCreate(['email' => 'admin@relay.test'], [
            'name' => 'Mao Vannarong',
            'role' => UserRole::Admin,
            'title' => 'Workspace Admin',
            'password' => $password,
        ]);

        $pm = User::updateOrCreate(['email' => 'pm@relay.test'], [
            'name' => 'Maya Lin',
            'role' => UserRole::PM,
            'title' => 'Project Manager',
            'password' => $password,
        ]);

        $po = User::updateOrCreate(['email' => 'po@relay.test'], [
            'name' => 'David Chen',
            'role' => UserRole::PO,
            'title' => 'Product Owner',
            'password' => $password,
        ]);

        $dev = User::updateOrCreate(['email' => 'dev@relay.test'], [
            'name' => 'Alex Rivera',
            'role' => UserRole::Developer,
            'title' => 'Senior Developer',
            'password' => $password,
        ]);

        $qa = User::updateOrCreate(['email' => 'qa@relay.test'], [
            'name' => 'Samira Khan',
            'role' => UserRole::QA,
            'title' => 'QA Engineer',
            'password' => $password,
        ]);

        // Project 1: TMP — TaskMaster Pro (Formal, Active)
        $tmp = Project::updateOrCreate(['key' => 'TMP'], [
            'name' => 'TaskMaster Pro',
            'description' => 'External customer with signed contract and high criticality. Full Sprints & Risk Log enabled.',
            'team_size' => 8,
            'duration_weeks' => 12,
            'criticality' => Criticality::High,
            'is_external_customer' => true,
            'has_formal_contract' => true,
            'suggested_profile' => ProjectProfile::Formal,
            'profile' => ProjectProfile::Formal,
            'suggestion_reason' => 'Suggested Formal: external customer selected, formal contract selected, high criticality.',
            'status' => ProjectStatus::Active,
            'wip_todo' => 4,
            'wip_in_progress' => 3,
            'wip_review' => 3,
            'created_by' => $pm->id,
        ]);

        $tmp->members()->syncWithoutDetaching([
            $admin->id => ['role' => UserRole::Admin->value],
            $pm->id => ['role' => UserRole::PM->value],
            $po->id => ['role' => UserRole::PO->value],
            $dev->id => ['role' => UserRole::Developer->value],
            $qa->id => ['role' => UserRole::QA->value],
        ]);

        // Project 2: INT — Internal Docs (Lite, Active, Sprints hidden)
        $int = Project::updateOrCreate(['key' => 'INT'], [
            'name' => 'Internal Docs',
            'description' => 'Team <= 3 and duration <= 6 weeks. Sprints page is hidden to keep flow lightweight.',
            'team_size' => 3,
            'duration_weeks' => 4,
            'criticality' => Criticality::Low,
            'is_external_customer' => false,
            'has_formal_contract' => false,
            'suggested_profile' => ProjectProfile::Lite,
            'profile' => ProjectProfile::Lite,
            'suggestion_reason' => 'Suggested Lite: team <= 3 and duration <= 6 weeks.',
            'status' => ProjectStatus::Active,
            'created_by' => $pm->id,
        ]);

        $int->members()->syncWithoutDetaching([
            $pm->id => ['role' => UserRole::PM->value],
            $po->id => ['role' => UserRole::PO->value],
        ]);

        // Project 3: API — Core Gateway (Standard, Draft)
        $api = Project::updateOrCreate(['key' => 'API'], [
            'name' => 'Core Gateway',
            'description' => 'Internal platform modernization with medium criticality. Ready for PM activation.',
            'team_size' => 5,
            'duration_weeks' => 10,
            'criticality' => Criticality::Medium,
            'is_external_customer' => false,
            'has_formal_contract' => false,
            'suggested_profile' => ProjectProfile::Standard,
            'profile' => ProjectProfile::Standard,
            'suggestion_reason' => 'Team size > 3 or duration > 6 weeks without external contract/high criticality.',
            'status' => ProjectStatus::Draft,
            'created_by' => $pm->id,
        ]);

        // Epics for TMP
        $epic2 = $tmp->workItems()->create([
            'key' => 'TMP-2',
            'title' => 'Sprint & Board Engine',
            'type' => WorkItemType::Epic,
            'status' => WorkItemStatus::InProgress,
            'priority' => Priority::High,
            'position' => 1,
            'reporter_id' => $po->id,
        ]);

        $epic3 = $tmp->workItems()->create([
            'key' => 'TMP-3',
            'title' => 'Governance & Reporting',
            'type' => WorkItemType::Epic,
            'status' => WorkItemStatus::Todo,
            'priority' => Priority::Medium,
            'position' => 2,
            'reporter_id' => $po->id,
        ]);

        // Sprints for TMP
        $sprint14 = $tmp->sprints()->create([
            'name' => 'Sprint 14',
            'goal' => 'Complete role-based policy guards and bug severity auto-routing.',
            'start_date' => '2026-12-15',
            'end_date' => '2026-12-29',
            'capacity_points' => 25,
            'status' => SprintStatus::Active,
            'started_at' => now()->subDays(6),
        ]);

        $sprint15 = $tmp->sprints()->create([
            'name' => 'Sprint 15',
            'goal' => 'Ship 5x5 risk matrix & velocity chart.',
            'start_date' => '2026-12-30',
            'end_date' => '2027-01-13',
            'capacity_points' => 10,
            'status' => SprintStatus::Planned,
        ]);

        // Active Sprint 14 items (intentionally In Progress = 4 / 3 WIP exceeded, TMP-19 blocked > 3 working days, TMP-21 S1 bug)
        $sprint14Items = [
            ['TMP-21', 'Session timeout drops active sprint form', WorkItemType::Bug, WorkItemStatus::Todo, Priority::Critical, BugSeverity::S1, 3, $dev->id, false, null, null, 0],
            ['TMP-18', 'Export sprint completion summary', WorkItemType::Story, WorkItemStatus::Todo, Priority::Medium, null, 5, $qa->id, false, null, null, 0],
            ['TMP-19', 'OAuth callback fails on staging', WorkItemType::Bug, WorkItemStatus::InProgress, Priority::High, BugSeverity::S2, 5, $dev->id, true, 'Waiting on DevOps SSL cert', $dev->id, 0],
            ['TMP-14', 'Enforce WIP limit alert on board columns', WorkItemType::Story, WorkItemStatus::InProgress, Priority::High, null, 3, $qa->id, false, null, null, 0],
            ['TMP-15', 'Write PHPUnit tests for sprint overlap rule', WorkItemType::Task, WorkItemStatus::InProgress, Priority::Medium, null, 2, $dev->id, false, null, null, 0],
            ['TMP-16', 'Seed demo users for all 5 roles', WorkItemType::Task, WorkItemStatus::InProgress, Priority::Low, null, 2, $qa->id, false, null, null, 0],
            ['TMP-12', 'Role-based project policy guards', WorkItemType::Story, WorkItemStatus::Review, Priority::High, null, 5, $qa->id, false, null, null, 0],
            ['TMP-10', 'Project profile suggestion service', WorkItemType::Story, WorkItemStatus::Done, Priority::High, null, 3, $dev->id, false, null, null, 0],
            ['TMP-11', 'Backlog drag-and-drop position migration', WorkItemType::Task, WorkItemStatus::Done, Priority::Medium, null, 2, $qa->id, false, null, null, 1],
        ];

        foreach ($sprint14Items as $idx => [$key, $title, $type, $status, $priority, $severity, $points, $assigneeId, $isBlocked, $blockedReason, $blockedOwnerId, $reopened]) {
            $tmp->workItems()->create([
                'sprint_id' => $sprint14->id,
                'epic_id' => $epic2->id,
                'key' => $key,
                'title' => $title,
                'type' => $type,
                'status' => $status,
                'priority' => $priority,
                'severity' => $severity,
                'points' => $points,
                'position' => $idx + 1,
                'assignee_id' => $assigneeId,
                'reporter_id' => $pm->id,
                'started_at' => now()->subDays(6),
                'done_at' => $status === WorkItemStatus::Done ? now()->subDay() : null,
                'reopened_count' => $reopened,
                'is_blocked' => $isBlocked,
                'blocked_reason' => $blockedReason,
                'blocked_owner_id' => $blockedOwnerId,
                'blocked_at' => $isBlocked ? now()->subWeekdays(4) : null,
            ]);
        }

        // Planned Sprint 15 items (13 pts > 10 capacity => triggers over-capacity checklist note requirement)
        $tmp->workItems()->create([
            'sprint_id' => $sprint15->id,
            'epic_id' => $epic3->id,
            'key' => 'TMP-25',
            'title' => '5x5 Risk heat map matrix (probability x impact)',
            'type' => WorkItemType::Story,
            'status' => WorkItemStatus::Todo,
            'priority' => Priority::High,
            'points' => 8,
            'position' => 1,
            'assignee_id' => $qa->id,
            'reporter_id' => $po->id,
        ]);

        $tmp->workItems()->create([
            'sprint_id' => $sprint15->id,
            'epic_id' => $epic3->id,
            'key' => 'TMP-26',
            'title' => 'Sprint burndown and velocity chart',
            'type' => WorkItemType::Story,
            'status' => WorkItemStatus::Todo,
            'priority' => Priority::Medium,
            'points' => 5,
            'position' => 2,
            'assignee_id' => $dev->id,
            'reporter_id' => $po->id,
        ]);

        // Backlog items for TMP
        $tmp->workItems()->create([
            'sprint_id' => null,
            'epic_id' => $epic2->id,
            'key' => 'TMP-24',
            'title' => 'CSV export truncates long epic titles',
            'type' => WorkItemType::Bug,
            'status' => WorkItemStatus::Todo,
            'priority' => Priority::High,
            'severity' => BugSeverity::S3,
            'points' => 2,
            'position' => 1,
            'needs_triage' => true,
            'reporter_id' => $qa->id,
        ]);

        $tmp->workItems()->create([
            'sprint_id' => null,
            'epic_id' => $epic2->id,
            'key' => 'TMP-27',
            'title' => 'Log time entries against work items',
            'type' => WorkItemType::Task,
            'status' => WorkItemStatus::Todo,
            'priority' => Priority::Low,
            'points' => 3,
            'position' => 2,
            'assignee_id' => $dev->id,
            'reporter_id' => $po->id,
        ]);

        // Sample risks for TMP
        $tmp->risks()->create([
            'title' => 'SSL cert renewal delay blocks staging QA',
            'probability' => 4,
            'impact' => 4,
            'mitigation' => 'Escalate to DevOps and provision fallback wildcard cert.',
            'owner_id' => $dev->id,
            'status' => RiskStatus::Open,
        ]);

        $tmp->risks()->create([
            'title' => 'Scope creep on Sprint 15 reporting widgets',
            'probability' => 3,
            'impact' => 3,
            'mitigation' => 'Freeze sprint scope after PO sign-off.',
            'owner_id' => $pm->id,
            'status' => RiskStatus::Open,
        ]);

        $tmp->risks()->create([
            'title' => 'Minor CSV formatting variance in Excel',
            'probability' => 2,
            'impact' => 2,
            'mitigation' => 'Add UTF-8 BOM header to exported CSV.',
            'owner_id' => $qa->id,
            'status' => RiskStatus::Mitigated,
        ]);
    }
}
