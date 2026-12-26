<?php

namespace Tests\Feature;

use App\Models\DeloadWeek;
use App\Models\Exercise;
use App\Models\Program;
use App\Models\ProgramItem;
use App\Models\User;
use App\Models\WorkoutLog;
use App\Services\InsightsService;
use App\Services\StatsService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OverviewFlexibleInsightsTest extends TestCase
{
    use RefreshDatabase;

    public function test_flexible_programme_scheduling_deload_weeks_and_catch_up_missed_sessions(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $pullups = Exercise::create([
            'user_id' => $user->id,
            'name' => 'Pull-ups',
            'type' => Exercise::TYPE_REPS,
            'laterality' => Exercise::LATERALITY_BILATERAL,
            'default_weight_kg' => 0,
        ]);

        $plank = Exercise::create([
            'user_id' => $user->id,
            'name' => 'Plank',
            'type' => Exercise::TYPE_TIMED_HOLD,
            'laterality' => Exercise::LATERALITY_BILATERAL,
            'default_weight_kg' => 0,
            'target_duration_seconds' => 60,
        ]);

        $program = Program::create([
            'user_id' => $user->id,
            'name' => 'Hybrid Block',
            'is_active' => true,
        ]);

        // Create a flexible item (3x/week)
        $this->actingAs($user)
            ->post("/programs/{$program->id}/items", [
                'exercise_id' => $pullups->id,
                'schedule_mode' => 'flexible',
                'weekly_target_sessions' => 3,
                'target_sets' => 3,
                'target_reps' => 8,
                'target_weight_kg' => 0,
            ])
            ->assertRedirect();

        $flexItem = ProgramItem::where('exercise_id', $pullups->id)->firstOrFail();
        $this->assertSame(ProgramItem::SCHEDULE_FLEXIBLE, $flexItem->schedule_mode);
        $this->assertSame(3, $flexItem->weekly_target_sessions);
        $this->assertSame([], $flexItem->days_of_week);

        // Create a fixed Monday item so Wednesday shows it under missedItemsThisWeek
        ProgramItem::create([
            'program_id' => $program->id,
            'exercise_id' => $plank->id,
            'schedule_mode' => ProgramItem::SCHEDULE_FIXED,
            'days_of_week' => [1],
            'target_sets' => 3,
            'target_duration_seconds' => 60,
            'target_weight_kg' => 0,
        ]);

        $wednesday = CarbonImmutable::today()->startOfWeek(CarbonImmutable::MONDAY)->addDays(2)->format('Y-m-d');

        $this->actingAs($user)
            ->get("/today?date={$wednesday}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Today')
                ->where('deload.is_deload_week', false)
                ->has('scheduledItems', 1)
                ->where('scheduledItems.0.schedule_mode', 'flexible')
                ->has('missedItemsThisWeek', 1)
                ->where('missedItemsThisWeek.0.exercise.name', 'Plank')
            );

        // Activate deload week -> missedItemsThisWeek should be cleared and deload flag active
        $mondayStr = CarbonImmutable::today()->startOfWeek(CarbonImmutable::MONDAY)->format('Y-m-d');
        $this->actingAs($user)
            ->post('/programs/deload/toggle', ['week_start_date' => $mondayStr])
            ->assertRedirect();

        $this->assertDatabaseHas('deload_weeks', [
            'user_id' => $user->id,
            'week_start_date' => $mondayStr,
        ]);

        $this->actingAs($user)
            ->get("/today?date={$wednesday}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('deload.is_deload_week', true)
                ->has('missedItemsThisWeek', 0)
            );

        // Other user cannot apply progression to this user's item
        $this->actingAs($other)
            ->post("/program-items/{$flexItem->id}/apply-progression", ['target_reps' => 10])
            ->assertForbidden();

        // Owner can apply one-click progression
        $this->actingAs($user)
            ->post("/program-items/{$flexItem->id}/apply-progression", ['target_reps' => 10])
            ->assertRedirect();

        $this->assertSame(10, $flexItem->fresh()->target_reps);
    }

    public function test_global_overview_stats_and_deload_protected_weekly_streak(): void
    {
        $user = User::factory()->create();
        $ex = Exercise::create([
            'user_id' => $user->id,
            'name' => 'Push-ups',
            'type' => Exercise::TYPE_REPS,
            'laterality' => Exercise::LATERALITY_BILATERAL,
            'default_weight_kg' => 0,
        ]);

        $thisMonday = CarbonImmutable::today()->startOfWeek(CarbonImmutable::MONDAY);
        $lastMonday = $thisMonday->subWeek();
        $twoWeeksAgoMonday = $thisMonday->subWeeks(2);

        // Log this week & 2 weeks ago; mark last week as Deload -> streak should be 2 weeks (not broken!)
        WorkoutLog::create([
            'user_id' => $user->id,
            'exercise_id' => $ex->id,
            'logged_for_date' => $thisMonday->format('Y-m-d'),
            'logged_at' => $thisMonday->setTime(9, 0),
            'side' => WorkoutLog::SIDE_BOTH,
            'set_number' => 1,
            'reps' => 20,
            'weight_kg' => 0,
            'is_pb' => true,
        ]);

        DeloadWeek::create([
            'user_id' => $user->id,
            'week_start_date' => $lastMonday->format('Y-m-d'),
        ]);

        WorkoutLog::create([
            'user_id' => $user->id,
            'exercise_id' => $ex->id,
            'logged_for_date' => $twoWeeksAgoMonday->format('Y-m-d'),
            'logged_at' => $twoWeeksAgoMonday->setTime(9, 0),
            'side' => WorkoutLog::SIDE_BOTH,
            'set_number' => 1,
            'reps' => 15,
            'weight_kg' => 0,
            'is_pb' => true,
        ]);

        $overview = app(StatsService::class)->getGlobalOverview($user);
        $this->assertSame(2, $overview['kpis']['weekly_streak']);
        $this->assertSame(2, $overview['kpis']['sets_all_time']);
        $this->assertCount(12, $overview['weekly_trend']);
        $this->assertNotEmpty($overview['recent_pbs']);

        // Default /stats renders Overview mode
        $this->actingAs($user)
            ->get('/stats')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Stats')
                ->where('view', 'overview')
                ->where('overview.kpis.weekly_streak', 2)
            );

        // Requesting explicit exercise_id renders Exercise Detail mode
        $this->actingAs($user)
            ->get("/stats?exercise_id={$ex->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Stats')
                ->where('view', 'exercise')
                ->where('stats.exercise.id', $ex->id)
            );
    }

    public function test_insights_flags_high_risk_left_right_strength_imbalance_and_rep_pb_readiness(): void
    {
        $user = User::factory()->create();
        $today = CarbonImmutable::today();

        // Unilateral strength exercise with 30% Left weakness -> High Risk injury alert
        $splitSquat = Exercise::create([
            'user_id' => $user->id,
            'name' => 'Bulgarian Split Squat',
            'type' => Exercise::TYPE_REPS,
            'laterality' => Exercise::LATERALITY_UNILATERAL,
            'default_weight_kg' => 20,
        ]);

        // Right: 10 reps @ 30kg (e1RM = 40kg)
        WorkoutLog::create([
            'user_id' => $user->id,
            'exercise_id' => $splitSquat->id,
            'logged_for_date' => $today->subDays(2)->format('Y-m-d'),
            'logged_at' => $today->subDays(2)->setTime(10, 0),
            'side' => WorkoutLog::SIDE_RIGHT,
            'set_number' => 1,
            'reps' => 10,
            'weight_kg' => 30,
        ]);

        // Left: 10 reps @ 20kg (e1RM = 26.67kg -> ~33% weaker)
        WorkoutLog::create([
            'user_id' => $user->id,
            'exercise_id' => $splitSquat->id,
            'logged_for_date' => $today->subDays(2)->format('Y-m-d'),
            'logged_at' => $today->subDays(2)->setTime(10, 5),
            'side' => WorkoutLog::SIDE_LEFT,
            'set_number' => 1,
            'reps' => 10,
            'weight_kg' => 20,
        ]);

        // Bilateral reps exercise near all-time PB -> Rep-based PB Readiness Radar
        $bench = Exercise::create([
            'user_id' => $user->id,
            'name' => 'Bench Press',
            'type' => Exercise::TYPE_REPS,
            'laterality' => Exercise::LATERALITY_BILATERAL,
            'default_weight_kg' => 60,
        ]);

        // Older PB: 10 reps @ 75kg (e1RM = 100kg)
        WorkoutLog::create([
            'user_id' => $user->id,
            'exercise_id' => $bench->id,
            'logged_for_date' => $today->subDays(45)->format('Y-m-d'),
            'logged_at' => $today->subDays(45)->setTime(10, 0),
            'side' => WorkoutLog::SIDE_BOTH,
            'set_number' => 1,
            'reps' => 10,
            'weight_kg' => 75,
            'is_pb' => true,
        ]);

        // Recent: 8 reps @ 75kg (e1RM = 95kg -> within 5% of 100kg PB)
        WorkoutLog::create([
            'user_id' => $user->id,
            'exercise_id' => $bench->id,
            'logged_for_date' => $today->subDays(3)->format('Y-m-d'),
            'logged_at' => $today->subDays(3)->setTime(10, 0),
            'side' => WorkoutLog::SIDE_BOTH,
            'set_number' => 1,
            'reps' => 8,
            'weight_kg' => 75,
        ]);

        $payload = app(InsightsService::class)->buildInsights($user, 30);

        $this->assertSame(1, $payload['summary']['high_risk_imbalances']);
        $this->assertCount(1, $payload['strength_imbalance_alerts']);
        $alert = $payload['strength_imbalance_alerts'][0];
        $this->assertSame('high', $alert['risk_level']);
        $this->assertSame('Left', $alert['weaker_side']);
        $this->assertGreaterThanOrEqual(30, $alert['gap_pct']);

        $categories = array_column($payload['insights'], 'category');
        $this->assertContains('imbalance_strength', $categories);
        $this->assertContains('pb_readiness', $categories);

        $this->actingAs($user)
            ->get('/insights?days=90')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Insights')
                ->where('days', 90)
                ->where('summary.high_risk_imbalances', 1)
                ->has('strength_imbalance_alerts', 1)
            );
    }
}
