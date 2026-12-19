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
        $imbalance = collect($insights['insights'])->firstWhere('category', 'imbalance');
        $this->assertNotNull($imbalance);
        $this->assertStringContainsString('Right side trails', $imbalance['title']);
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
    }
}
