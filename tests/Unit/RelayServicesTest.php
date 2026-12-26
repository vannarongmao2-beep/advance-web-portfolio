<?php

namespace Tests\Unit;

use App\Enums\BugSeverity;
use App\Enums\Criticality;
use App\Enums\ProjectProfile;
use App\Enums\WorkItemStatus;
use App\Enums\WorkItemType;
use App\Models\Project;
use App\Models\Risk;
use App\Models\User;
use App\Models\WorkItem;
use App\Services\AttentionFeedService;
use App\Services\ProjectProfileService;
use App\Services\WorkingDayService;
use Carbon\Carbon;
use Tests\TestCase;

class RelayServicesTest extends TestCase
{
    public function test_suggests_formal_when_external_customer(): void
    {
        $result = (new ProjectProfileService)->suggest(2, 3, Criticality::Low, true, false);
        $this->assertSame(ProjectProfile::Formal, $result['profile']);
    }

    public function test_suggests_formal_when_formal_contract(): void
    {
        $result = (new ProjectProfileService)->suggest(2, 3, Criticality::Low, false, true);
        $this->assertSame(ProjectProfile::Formal, $result['profile']);
    }

    public function test_suggests_formal_when_high_criticality(): void
    {
        $result = (new ProjectProfileService)->suggest(2, 3, Criticality::High, false, false);
        $this->assertSame(ProjectProfile::Formal, $result['profile']);
    }

    public function test_suggests_lite_when_small_team_and_short_duration(): void
    {
        $result = (new ProjectProfileService)->suggest(3, 6, Criticality::Low, false, false);
        $this->assertSame(ProjectProfile::Lite, $result['profile']);
    }

    public function test_suggests_standard_otherwise(): void
    {
        $result = (new ProjectProfileService)->suggest(4, 8, Criticality::Medium, false, false);
        $this->assertSame(ProjectProfile::Standard, $result['profile']);
    }

    public function test_working_day_service_skips_weekends(): void
    {
        $friday = Carbon::create(2026, 12, 18); // Friday
        $tuesday = Carbon::create(2026, 12, 22); // Tuesday (Mon + Tue = 2 working days)

        $this->assertSame(2, (new WorkingDayService)->between($friday, $tuesday));
    }

    public function test_working_day_service_returns_zero_when_same_or_earlier(): void
    {
        $day = Carbon::create(2026, 12, 18);
        $this->assertSame(0, (new WorkingDayService)->between($day, $day));
        $this->assertSame(0, (new WorkingDayService)->between($day->copy()->addDay(), $day));
    }

    public function test_attention_feed_detects_wip_exceeded_and_open_s1_bug(): void
    {
        $project = new Project([
            'wip_todo' => 4,
            'wip_in_progress' => 1,
            'wip_review' => 3,
        ]);

        $items = collect([
            new WorkItem(['key' => 'TMP-1', 'title' => 'Item 1', 'type' => WorkItemType::Story, 'status' => WorkItemStatus::InProgress]),
            new WorkItem(['key' => 'TMP-2', 'title' => 'Crash', 'type' => WorkItemType::Bug, 'severity' => BugSeverity::S1, 'status' => WorkItemStatus::InProgress]),
        ]);

        $warnings = (new AttentionFeedService)->detectForBoard($project, $items);
        $types = array_column($warnings, 'type');

        $this->assertContains('wip', $types);
        $this->assertContains('s1', $types);
    }

    public function test_attention_feed_detects_blocked_over_3_working_days(): void
    {
        $project = new Project(['wip_todo' => 4, 'wip_in_progress' => 3, 'wip_review' => 3]);

        $blocked = new WorkItem([
            'key' => 'TMP-19',
            'title' => 'OAuth',
            'type' => WorkItemType::Bug,
            'status' => WorkItemStatus::InProgress,
            'is_blocked' => true,
            'blocked_reason' => 'SSL cert',
            'blocked_at' => Carbon::now()->subDays(10),
        ]);
        $blocked->setRelation('blockedOwner', new User(['name' => 'Alex Rivera']));

        $warnings = (new AttentionFeedService)->detectForBoard($project, collect([$blocked]));

        $this->assertCount(1, $warnings);
        $this->assertSame('blocked', $warnings[0]['type']);
    }

    public function test_risk_level_thresholds(): void
    {
        $this->assertSame('critical', (new Risk(['score' => 16]))->level());
        $this->assertSame('high', (new Risk(['score' => 9]))->level());
        $this->assertSame('medium', (new Risk(['score' => 6]))->level());
        $this->assertSame('low', (new Risk(['score' => 2]))->level());
    }
}
