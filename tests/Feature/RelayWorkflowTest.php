<?php

namespace Tests\Feature;

use App\Enums\BugSeverity;
use App\Enums\SprintStatus;
use App\Enums\UserRole;
use App\Enums\WorkItemStatus;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\User;
use App\Models\WorkItem;
use App\Notifications\BugTriagedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RelayWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_backlog_drag_and_drop_reorder_persists(): void
    {
        $pm = User::where('role', UserRole::PM->value)->firstOrFail();
        $tmp = Project::where('key', 'TMP')->firstOrFail();
        $items = $tmp->workItems()->whereNull('sprint_id')->orderBy('position')->get();
        $reversed = $items->pluck('id')->reverse()->values()->all();

        $this->actingAs($pm)
            ->postJson(route('backlog.reorder', $tmp), ['ordered_ids' => $reversed])
            ->assertOk();

        $this->assertSame(1, WorkItem::find($reversed[0])->position);
    }

    public function test_sprint_rejects_overlapping_dates(): void
    {
        $pm = User::where('role', UserRole::PM->value)->firstOrFail();
        $tmp = Project::where('key', 'TMP')->firstOrFail();

        $response = $this->actingAs($pm)->post(route('sprints.store', $tmp), [
            'name' => 'Overlap Sprint',
            'start_date' => '2026-12-20',
            'end_date' => '2026-12-28',
            'capacity_points' => 20,
        ]);

        $response->assertSessionHasErrors('start_date');
    }

    public function test_cannot_start_second_active_sprint(): void
    {
        $pm = User::where('role', UserRole::PM->value)->firstOrFail();
        $tmp = Project::where('key', 'TMP')->firstOrFail();
        $sprint15 = $tmp->sprints()->where('name', 'Sprint 15')->firstOrFail();

        $response = $this->actingAs($pm)->post(route('sprints.start', [$tmp, $sprint15]), [
            'over_capacity_note' => 'QA pairing',
        ]);

        $response->assertSessionHasErrors('sprint');
    }

    public function test_starting_over_capacity_sprint_requires_note(): void
    {
        $pm = User::where('role', UserRole::PM->value)->firstOrFail();
        $tmp = Project::where('key', 'TMP')->firstOrFail();
        $sprint14 = $tmp->sprints()->where('name', 'Sprint 14')->firstOrFail();
        $sprint15 = $tmp->sprints()->where('name', 'Sprint 15')->firstOrFail();

        $sprint14->update(['status' => SprintStatus::Completed]);

        $response = $this->actingAs($pm)->post(route('sprints.start', [$tmp, $sprint15]));
        $response->assertSessionHasErrors('over_capacity_note');
    }

    public function test_complete_sprint_moves_unfinished_items_to_backlog_and_marks_completed(): void
    {
        $pm = User::where('role', UserRole::PM->value)->firstOrFail();
        $tmp = Project::where('key', 'TMP')->firstOrFail();
        $sprint14 = $tmp->sprints()->where('name', 'Sprint 14')->firstOrFail();
        $unfinishedItem = $sprint14->workItems()->where('status', '!=', WorkItemStatus::Done->value)->firstOrFail();

        $this->actingAs($pm)
            ->post(route('sprints.complete', [$tmp, $sprint14]))
            ->assertRedirect(route('backlog.index', $tmp));

        $this->assertSame(SprintStatus::Completed, $sprint14->fresh()->status);
        $this->assertNull($unfinishedItem->fresh()->sprint_id);
    }

    public function test_deleting_planned_sprint_returns_items_to_top_of_backlog(): void
    {
        $pm = User::where('role', UserRole::PM->value)->firstOrFail();
        $tmp = Project::where('key', 'TMP')->firstOrFail();
        $sprint15 = $tmp->sprints()->where('name', 'Sprint 15')->firstOrFail();
        $firstItem = $sprint15->workItems()->orderBy('position')->firstOrFail();

        $this->actingAs($pm)
            ->delete(route('sprints.destroy', [$tmp, $sprint15]))
            ->assertRedirect(route('backlog.index', $tmp));

        $this->assertNull(Sprint::find($sprint15->id));
        $this->assertNull($firstItem->fresh()->sprint_id);
        $this->assertSame(1, $firstItem->fresh()->position);
    }

    public function test_reopening_done_item_clears_done_at_and_increments_reopened_count(): void
    {
        $pm = User::where('role', UserRole::PM->value)->firstOrFail();
        $tmp = Project::where('key', 'TMP')->firstOrFail();
        $doneItem = $tmp->workItems()->where('key', 'TMP-10')->firstOrFail();

        $this->assertNotNull($doneItem->done_at);
        $this->assertSame(0, $doneItem->reopened_count);

        $this->actingAs($pm)
            ->patch(route('board.move', [$tmp, $doneItem]), ['status' => WorkItemStatus::InProgress->value])
            ->assertRedirect(route('board.index', $tmp));

        $fresh = $doneItem->fresh();
        $this->assertNull($fresh->done_at);
        $this->assertSame(1, $fresh->reopened_count);
    }

    public function test_s1_bug_routes_to_active_sprint_and_notifies_pm_po_and_dev(): void
    {
        Notification::fake();

        $qa = User::where('role', UserRole::QA->value)->firstOrFail();
        $pm = User::where('role', UserRole::PM->value)->firstOrFail();
        $po = User::where('role', UserRole::PO->value)->firstOrFail();
        $dev = User::where('role', UserRole::Developer->value)->firstOrFail();
        $tmp = Project::where('key', 'TMP')->firstOrFail();
        $related = $tmp->workItems()->where('key', 'TMP-15')->firstOrFail();

        $this->actingAs($qa)
            ->post(route('bugs.store', $tmp), [
                'title' => 'Prod crash on login',
                'severity' => BugSeverity::S1->value,
                'related_item_id' => $related->id,
            ])
            ->assertRedirect(route('board.index', $tmp));

        $bug = WorkItem::where('title', 'Prod crash on login')->firstOrFail();
        $this->assertNotNull($bug->sprint_id);

        Notification::assertSentTo([$pm, $po, $dev], BugTriagedNotification::class);
    }

    public function test_s2_bug_flags_for_planning_and_notifies_pm_and_po(): void
    {
        Notification::fake();

        $qa = User::where('role', UserRole::QA->value)->firstOrFail();
        $pm = User::where('role', UserRole::PM->value)->firstOrFail();
        $po = User::where('role', UserRole::PO->value)->firstOrFail();
        $tmp = Project::where('key', 'TMP')->firstOrFail();

        $this->actingAs($qa)
            ->post(route('bugs.store', $tmp), [
                'title' => 'Checkout tax mismatch',
                'severity' => BugSeverity::S2->value,
            ])
            ->assertRedirect(route('backlog.index', $tmp));

        $bug = WorkItem::where('title', 'Checkout tax mismatch')->firstOrFail();
        $this->assertTrue($bug->flagged_for_planning);
        $this->assertNull($bug->sprint_id);
        $this->assertSame(1, $bug->position);

        Notification::assertSentTo([$pm, $po], BugTriagedNotification::class);
    }

    public function test_s3_bug_goes_to_top_of_backlog_labeled_needs_triage(): void
    {
        $qa = User::where('role', UserRole::QA->value)->firstOrFail();
        $tmp = Project::where('key', 'TMP')->firstOrFail();

        $this->actingAs($qa)
            ->post(route('bugs.store', $tmp), [
                'title' => 'Minor alignment glitch',
                'severity' => BugSeverity::S3->value,
            ])
            ->assertRedirect(route('backlog.index', $tmp));

        $bug = WorkItem::where('title', 'Minor alignment glitch')->firstOrFail();
        $this->assertTrue($bug->needs_triage);
        $this->assertNull($bug->sprint_id);
        $this->assertSame(1, $bug->position);
    }

    public function test_bug_preview_endpoint_returns_recipients_json(): void
    {
        $pm = User::where('role', UserRole::PM->value)->firstOrFail();
        $tmp = Project::where('key', 'TMP')->firstOrFail();

        $this->actingAs($pm)
            ->getJson(route('bugs.preview', [$tmp, 'severity' => 's2']))
            ->assertOk()
            ->assertJsonStructure(['destination', 'flag', 'recipients']);
    }

    public function test_risk_log_calculates_score_and_renders_heatmap(): void
    {
        $pm = User::where('role', UserRole::PM->value)->firstOrFail();
        $tmp = Project::where('key', 'TMP')->firstOrFail();

        $this->actingAs($pm)
            ->post(route('risks.store', $tmp), [
                'title' => 'Database failover test gap',
                'probability' => 4,
                'impact' => 5,
            ])
            ->assertRedirect(route('risks.index', $tmp));

        $this->assertDatabaseHas('risks', [
            'title' => 'Database failover test gap',
            'score' => 20,
        ]);

        $this->actingAs($pm)
            ->get(route('risks.index', $tmp))
            ->assertOk()
            ->assertSee('Probability × Impact Matrix');
    }
}
