<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\Program;
use App\Models\User;
use App\Models\WorkoutLog;
use App\Services\DataTransferService;
use App\Services\InsightsService;
use App\Services\PersonalBestService;
use App\Services\StatsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MomentumTest extends TestCase
{
    use RefreshDatabase;

    public function test_epley_e1rm_and_bodyweight_pb_rules(): void
    {
        $user = User::factory()->create();
        $pbService = app(PersonalBestService::class);

        $squat = Exercise::create([
            'user_id' => $user->id,
            'name' => 'Squats',
            'type' => Exercise::TYPE_REPS,
            'laterality' => Exercise::LATERALITY_BILATERAL,
            'default_weight_kg' => 0,
        ]);

        // 30 reps @ 5kg -> Epley = 5 * (1 + 30/30) = 10.0kg
        $this->assertSame(10.0, PersonalBestService::epleyE1rm(5, 30));
        // 20 reps @ 10kg -> Epley = 10 * (1 + 20/30) = 16.67kg
        $this->assertSame(16.67, PersonalBestService::epleyE1rm(10, 20));

        // Bodyweight (0kg) tracks pure reps
        $this->actingAs($user)->post('/logs', [
            'exercise_id' => $squat->id,
            'reps' => 25,
            'weight_kg' => 0,
        ])->assertRedirect();

        // Weighted sets: 30 @ 5kg, then 20 @ 10kg, then 32 @ 5kg (milestone PB at 5kg!)
        $this->actingAs($user)->post('/logs', [
            'exercise_id' => $squat->id,
            'reps' => 30,
            'weight_kg' => 5,
        ])->assertRedirect();

        $this->actingAs($user)->post('/logs', [
            'exercise_id' => $squat->id,
            'reps' => 20,
            'weight_kg' => 10,
        ])->assertRedirect();

        $this->actingAs($user)->post('/logs', [
            'exercise_id' => $squat->id,
            'reps' => 32,
            'weight_kg' => 5,
        ])->assertRedirect();

        $pbs = $pbService->getExercisePbs($user, $squat)['both'];
        $this->assertSame(25, $pbs['bodyweight_pb']['reps']);
        $this->assertSame(16.67, $pbs['weighted_e1rm_pb']['e1rm']);
        $this->assertSame(20, $pbs['weighted_e1rm_pb']['reps']);
        $this->assertSame(32, $pbs['per_weight_pbs']['5']['value']);
        $this->assertSame(20, $pbs['per_weight_pbs']['10']['value']);
    }

    public function test_unilateral_left_and_right_pbs_and_imbalance_insights_are_independent(): void
    {
        $user = User::factory()->create();
        $pbService = app(PersonalBestService::class);
        $insightsService = app(InsightsService::class);

        $stretch = Exercise::create([
            'user_id' => $user->id,
            'name' => 'Hip Flexor Stretch',
            'type' => Exercise::TYPE_STRETCH,
            'laterality' => Exercise::LATERALITY_UNILATERAL,
            'default_weight_kg' => 0,
        ]);

        // Log Left = 70s, Right = 40s
        $this->actingAs($user)->post('/logs', [
            'exercise_id' => $stretch->id,
            'side' => 'left',
            'duration_seconds' => 70,
            'weight_kg' => 0,
        ])->assertRedirect();

        $this->actingAs($user)->post('/logs', [
            'exercise_id' => $stretch->id,
            'side' => 'right',
            'duration_seconds' => 40,
            'weight_kg' => 0,
        ])->assertRedirect();

        $pbs = $pbService->getExercisePbs($user, $stretch);
        $this->assertSame(70, $pbs['left']['overall_duration_pb']['duration_seconds']);
        $this->assertSame(40, $pbs['right']['overall_duration_pb']['duration_seconds']);

        $insights = $insightsService->buildInsights($user);
        $volumeImbalance = collect($insights['insights'])->firstWhere('category', 'imbalance_volume');
        $strengthImbalance = collect($insights['insights'])->firstWhere('category', 'imbalance_strength');
        $this->assertNotNull($volumeImbalance);
        $this->assertNotNull($strengthImbalance);
        $this->assertStringContainsString('Right side trails', $volumeImbalance['title']);
        $this->assertStringContainsString('Right side is', $strengthImbalance['title']);
    }

    public function test_multi_user_isolation_prevents_cross_user_access(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();

        $aliceEx = Exercise::create([
            'user_id' => $alice->id,
            'name' => 'Alice Plank',
            'type' => Exercise::TYPE_TIMED_HOLD,
            'laterality' => Exercise::LATERALITY_BILATERAL,
            'default_weight_kg' => 0,
        ]);

        $aliceProg = Program::create([
            'user_id' => $alice->id,
            'name' => 'Alice Programme',
            'is_active' => true,
        ]);

        $aliceLog = WorkoutLog::create([
            'user_id' => $alice->id,
            'exercise_id' => $aliceEx->id,
            'logged_for_date' => now()->toDateString(),
            'logged_at' => now(),
            'side' => 'both',
            'set_number' => 1,
            'duration_seconds' => 45,
            'weight_kg' => 0,
            'is_pb' => true,
        ]);

        $this->actingAs($bob)->get("/timer/{$aliceEx->id}")->assertStatus(403);
        $this->actingAs($bob)->patch("/exercises/{$aliceEx->id}", [
            'name' => 'Hacked',
            'type' => 'reps',
            'laterality' => 'bilateral',
        ])->assertStatus(403);
        $this->actingAs($bob)->delete("/programs/{$aliceProg->id}")->assertStatus(403);
        $this->actingAs($bob)->delete("/logs/{$aliceLog->id}")->assertStatus(403);
        $this->actingAs($bob)->post('/logs', [
            'exercise_id' => $aliceEx->id,
            'duration_seconds' => 30,
            'weight_kg' => 0,
        ])->assertSessionHasErrors('exercise_id');
    }

    public function test_stats_and_json_export_import_round_trip(): void
    {
        $user = User::factory()->create();
        $ex = Exercise::create([
            'user_id' => $user->id,
            'name' => 'Pushups',
            'type' => Exercise::TYPE_REPS,
            'laterality' => Exercise::LATERALITY_BILATERAL,
            'default_weight_kg' => 0,
        ]);

        $this->actingAs($user)->post('/logs', [
            'exercise_id' => $ex->id,
            'logged_for_date' => now()->toDateString(),
            'reps' => 20,
            'weight_kg' => 0,
        ])->assertRedirect();

        $stats = app(StatsService::class)->getExerciseStats($user, $ex);
        $this->assertSame(20.0, $stats['kpis']['current_month_total']);
        $this->assertNotEmpty($stats['worm']['series']);

        $transfer = app(DataTransferService::class);
        $backup = $transfer->exportJson($user);
        $this->assertSame('Momentum', $backup['app']);
        $this->assertCount(1, $backup['workout_logs']);

        // Import into a second user cleanly
        $secondUser = User::factory()->create();
        $dryRun = $transfer->importJson($secondUser, $backup, dryRun: true);
        $this->assertSame(1, $dryRun['exercises_created']);
        $this->assertSame(1, $dryRun['logs_imported']);

        $executed = $transfer->importJson($secondUser, $backup, dryRun: false);
        $this->assertSame(1, $executed['logs_imported']);
        $this->assertSame(1, WorkoutLog::where('user_id', $secondUser->id)->count());

        // Second dry-run preview should report the duplicate as skipped
        $duplicateDryRun = $transfer->importJson($secondUser, $backup, dryRun: true);
        $this->assertSame(0, $duplicateDryRun['logs_imported']);
        $this->assertSame(1, $duplicateDryRun['logs_skipped']);
    }

    public function test_stats_and_history_handle_short_months_on_day_31_and_last_day_of_month(): void
    {
        $this->travelTo(\Carbon\CarbonImmutable::parse('2026-03-31 12:00:00'));

        $user = User::factory()->create();
        $ex = Exercise::create([
            'user_id' => $user->id,
            'name' => 'Dead Bug',
            'type' => Exercise::TYPE_REPS,
            'laterality' => Exercise::LATERALITY_BILATERAL,
            'default_weight_kg' => 5,
        ]);

        // Zero logs: best_month should be null
        $emptyStats = app(StatsService::class)->getExerciseStats($user, $ex, barMonth: '2026-02');
        $this->assertNull($emptyStats['kpis']['best_month']);
        $this->assertSame('February 2026', $emptyStats['daily_bars']['label']);
        $this->assertCount(28, $emptyStats['daily_bars']['days']);

        // Log on Feb 28 (last day of month)
        WorkoutLog::create([
            'user_id' => $user->id,
            'exercise_id' => $ex->id,
            'logged_for_date' => '2026-02-28',
            'logged_at' => '2026-02-28 18:00:00',
            'side' => 'both',
            'set_number' => 1,
            'reps' => 15,
            'weight_kg' => 5,
            'is_pb' => true,
        ]);

        $response = $this->actingAs($user)->get('/history?month=2026-02');
        $response->assertOk();
        $props = $response->original->getData()['page']['props'];
        $this->assertSame('February 2026', $props['selectedMonthLabel']);
        $this->assertArrayHasKey('2026-02-28', $props['activeDatesInMonth']);
        $this->assertCount(1, $props['days']);
    }

    public function test_program_item_update_preserves_sort_order_and_timer_sanitizes_return_to(): void
    {
        $user = User::factory()->create();
        $ex = Exercise::create([
            'user_id' => $user->id,
            'name' => 'Plank',
            'type' => Exercise::TYPE_TIMED_HOLD,
            'laterality' => Exercise::LATERALITY_BILATERAL,
            'default_weight_kg' => 0,
        ]);

        $program = Program::create([
            'user_id' => $user->id,
            'name' => 'Core',
            'is_active' => true,
        ]);

        $item = $program->items()->create([
            'exercise_id' => $ex->id,
            'days_of_week' => [1, 3, 5],
            'sort_order' => 4,
            'target_sets' => 3,
            'target_duration_seconds' => 45,
            'target_weight_kg' => 0,
        ]);

        $this->actingAs($user)->patch("/program-items/{$item->id}", [
            'exercise_id' => $ex->id,
            'days_of_week' => [1, 3, 5],
            'target_sets' => 4,
            'target_duration_seconds' => 60,
            'target_weight_kg' => 0,
        ])->assertRedirect();

        $this->assertSame(4, $item->fresh()->sort_order);

        $timerResponse = $this->actingAs($user)->get("/timer/{$ex->id}?return_to=https://evil.example/phish");
        $timerResponse->assertOk();
        $this->assertSame('/today', $timerResponse->original->getData()['page']['props']['returnTo']);
    }

    public function test_timed_exercises_support_target_duration_seconds_across_crud_timer_programs_and_transfer(): void
    {
        $user = User::factory()->create();

        // Timed hold with target duration
        $this->actingAs($user)->post('/exercises', [
            'name' => 'Dead Hang',
            'type' => Exercise::TYPE_TIMED_HOLD,
            'laterality' => Exercise::LATERALITY_BILATERAL,
            'default_weight_kg' => 0,
            'target_duration_seconds' => 60,
        ])->assertRedirect();

        $hang = Exercise::where('user_id', $user->id)->where('name', 'Dead Hang')->firstOrFail();
        $this->assertSame(60, $hang->target_duration_seconds);

        // Stretch with target duration
        $this->actingAs($user)->post('/exercises', [
            'name' => 'Pigeon Stretch',
            'type' => Exercise::TYPE_STRETCH,
            'laterality' => Exercise::LATERALITY_UNILATERAL,
            'default_weight_kg' => 0,
            'target_duration_seconds' => 90,
        ])->assertRedirect();

        $stretch = Exercise::where('user_id', $user->id)->where('name', 'Pigeon Stretch')->firstOrFail();
        $this->assertSame(90, $stretch->target_duration_seconds);

        // Reps exercise ignores target_duration_seconds
        $this->actingAs($user)->post('/exercises', [
            'name' => 'Pullups',
            'type' => Exercise::TYPE_REPS,
            'laterality' => Exercise::LATERALITY_BILATERAL,
            'default_weight_kg' => 0,
            'target_duration_seconds' => 45,
        ])->assertRedirect();

        $pullups = Exercise::where('user_id', $user->id)->where('name', 'Pullups')->firstOrFail();
        $this->assertNull($pullups->target_duration_seconds);

        // Validation rejects out-of-range duration
        $this->actingAs($user)->post('/exercises', [
            'name' => 'Invalid Hold',
            'type' => Exercise::TYPE_TIMED_HOLD,
            'laterality' => Exercise::LATERALITY_BILATERAL,
            'target_duration_seconds' => 0,
        ])->assertSessionHasErrors('target_duration_seconds');

        // Timer receives exercise target_duration_seconds
        $timerResponse = $this->actingAs($user)->get("/timer/{$hang->id}");
        $timerResponse->assertOk();
        $this->assertSame(60, $timerResponse->original->getData()['page']['props']['exercise']['target_duration_seconds']);

        // Program item defaults to exercise target_duration_seconds when omitted
        $program = Program::create([
            'user_id' => $user->id,
            'name' => 'Mobility',
            'is_active' => true,
        ]);

        $this->actingAs($user)->post("/programs/{$program->id}/items", [
            'exercise_id' => $stretch->id,
            'days_of_week' => [1, 3, 5],
            'target_sets' => 2,
            'target_weight_kg' => 0,
        ])->assertRedirect();

        $this->assertSame(90, $program->items()->firstOrFail()->target_duration_seconds);

        // JSON export/import round-trip preserves target_duration_seconds
        $transfer = app(DataTransferService::class);
        $backup = $transfer->exportJson($user);
        $secondUser = User::factory()->create();
        $transfer->importJson($secondUser, $backup, dryRun: false);

        $importedHang = Exercise::where('user_id', $secondUser->id)->where('name', 'Dead Hang')->firstOrFail();
        $this->assertSame(60, $importedHang->target_duration_seconds);

        // Updating a timed exercise to reps clears target_duration_seconds
        $this->actingAs($user)->patch("/exercises/{$hang->id}", [
            'name' => 'Dead Hang',
            'type' => Exercise::TYPE_REPS,
            'laterality' => Exercise::LATERALITY_BILATERAL,
            'default_weight_kg' => 0,
            'target_duration_seconds' => 60,
        ])->assertRedirect();

        $this->assertNull($hang->fresh()->target_duration_seconds);
    }
}
