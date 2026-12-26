<?php

namespace Tests\Feature;

use App\Enums\Criticality;
use App\Enums\ProjectProfile;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RelayAuthAndProjectsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_login_page_shows_demo_quick_login_for_all_5_roles(): void
    {
        $response = $this->get(route('login'));
        $response->assertOk();
        $response->assertSee('Admin');
        $response->assertSee('Project Manager');
        $response->assertSee('Product Owner');
        $response->assertSee('Developer');
        $response->assertSee('QA Engineer');
    }

    public function test_quick_login_authenticates_selected_role(): void
    {
        $response = $this->post(route('login.quick', UserRole::PM->value));
        $response->assertRedirect(route('projects.index'));
        $this->assertAuthenticated();
        $this->assertSame(UserRole::PM, auth()->user()->role);
    }

    public function test_developer_only_sees_assigned_projects(): void
    {
        $dev = User::where('role', UserRole::Developer->value)->firstOrFail();

        $response = $this->actingAs($dev)->get(route('projects.index'));
        $response->assertOk();
        $response->assertSee('TaskMaster Pro');
        $response->assertDontSee('Internal Docs');
        $response->assertDontSee('Core Gateway');
    }

    public function test_qa_cannot_create_project(): void
    {
        $qa = User::where('role', UserRole::QA->value)->firstOrFail();

        $response = $this->actingAs($qa)->post(route('projects.store'), [
            'key' => 'NEW',
            'name' => 'Unauthorized',
            'team_size' => 3,
            'duration_weeks' => 4,
            'criticality' => Criticality::Low->value,
        ]);

        $response->assertForbidden();
    }

    public function test_pm_can_create_project_and_override_suggested_profile(): void
    {
        $pm = User::where('role', UserRole::PM->value)->firstOrFail();

        $response = $this->actingAs($pm)->post(route('projects.store'), [
            'key' => 'PAY',
            'name' => 'Billing Portal',
            'team_size' => 2,
            'duration_weeks' => 4,
            'criticality' => Criticality::Low->value,
            'profile' => ProjectProfile::Formal->value,
        ]);

        $response->assertRedirect(route('projects.index'));
        $this->assertDatabaseHas('projects', [
            'key' => 'PAY',
            'suggested_profile' => ProjectProfile::Lite->value,
            'profile' => ProjectProfile::Formal->value,
            'status' => ProjectStatus::Draft->value,
        ]);
    }

    public function test_pm_can_activate_draft_project(): void
    {
        $pm = User::where('role', UserRole::PM->value)->firstOrFail();
        $api = Project::where('key', 'API')->firstOrFail();

        $this->actingAs($pm)
            ->post(route('projects.activate', $api))
            ->assertRedirect(route('projects.index'));

        $this->assertSame(ProjectStatus::Active, $api->fresh()->status);
    }

    public function test_lite_project_hides_sprints_in_sidebar(): void
    {
        $pm = User::where('role', UserRole::PM->value)->firstOrFail();
        $int = Project::where('key', 'INT')->firstOrFail();

        $response = $this->actingAs($pm)->get(route('board.index', $int));
        $response->assertOk();
        $response->assertDontSee('Backlog &amp; Sprints', false);
    }

    public function test_developer_cannot_create_sprint(): void
    {
        $dev = User::where('role', UserRole::Developer->value)->firstOrFail();
        $tmp = Project::where('key', 'TMP')->firstOrFail();

        $response = $this->actingAs($dev)->post(route('sprints.store', $tmp), [
            'name' => 'Sprint 16',
            'start_date' => '2027-02-01',
            'end_date' => '2027-02-14',
            'capacity_points' => 20,
        ]);

        $response->assertForbidden();
    }
}
