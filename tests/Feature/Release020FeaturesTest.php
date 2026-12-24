<?php

namespace Tests\Feature;

use App\Http\Controllers\Settings\AppearanceController;
use App\Models\Exercise;
use App\Models\LoginAttempt;
use App\Models\User;
use App\Models\WorkoutLog;
use App\Services\InsightsService;
use App\Services\PersonalBestService;
use App\Services\StatsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class Release020FeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_version_file_and_admin_about_page(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $member = User::factory()->create(['is_admin' => false]);

        $expectedVersion = trim((string) file_get_contents(base_path('VERSION')));
        $this->assertMatchesRegularExpression('/^\d+\.\d+\.\d+$/', $expectedVersion);
        $this->assertSame($expectedVersion, config('app.version'));

        $this->actingAs($member)->get('/admin/about')->assertForbidden();

        $this->actingAs($admin)
            ->get('/admin/about')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin/About')
                ->where('about.version', $expectedVersion)
                ->where('about.invite_only', true)
            );
    }

    public function test_registration_is_invite_only_after_first_user(): void
    {
        // First user registers and becomes admin
        $this->get('/register')->assertOk();
        $this->post('/register', [
            'name' => 'First Admin',
            'email' => 'admin@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('today', absolute: false));

        $first = User::where('email', 'admin@example.com')->firstOrFail();
        $this->assertTrue($first->isAdmin());

        auth()->logout();

        // Subsequent registration is blocked
        $this->get('/register')->assertRedirect(route('login'));
        $this->post('/register', [
            'name' => 'Second User',
            'email' => 'second@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'second@example.com']);

        // Login page advertises canRegister=false
        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('auth/Login')
                ->where('canRegister', false)
            );
    }

    public function test_login_attempts_are_recorded_and_can_be_viewed_and_cleared_by_admin(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'secret-pass',
            'is_admin' => true,
        ]);

        // Failed login attempt
        $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'wrong-pass',
        ])->assertSessionHasErrors('email');

        // Successful login attempt
        $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'secret-pass',
        ])->assertRedirect(route('today', absolute: false));

        $this->assertSame(2, LoginAttempt::count());
        $this->assertDatabaseHas('login_attempts', [
            'email' => 'admin@example.com',
            'status' => LoginAttempt::STATUS_FAILED,
            'failure_reason' => 'invalid_credentials',
        ]);
        $this->assertDatabaseHas('login_attempts', [
            'email' => 'admin@example.com',
            'user_id' => $admin->id,
            'status' => LoginAttempt::STATUS_SUCCESS,
        ]);

        $this->actingAs($admin)
            ->get('/admin/login-logs')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin/LoginLogs')
                ->where('summary.total_attempts', 2)
                ->where('summary.success_30d', 1)
                ->where('summary.failed_30d', 1)
            );

        $this->actingAs($admin)
            ->delete('/admin/login-logs')
            ->assertRedirect();

        $this->assertSame(0, LoginAttempt::count());
    }

    public function test_exercise_library_json_export_and_import_skips_existing_by_name(): void
    {
        $user = User::factory()->create();

        Exercise::create([
            'user_id' => $user->id,
            'name' => 'Pull-Ups',
            'type' => Exercise::TYPE_REPS,
            'laterality' => Exercise::LATERALITY_BILATERAL,
            'default_weight_kg' => 0,
        ]);

        $exportRes = $this->actingAs($user)->get('/exercises/export');
        $exportRes->assertOk();
        $exported = $exportRes->json();
        $this->assertSame('exercise_library', $exported['kind']);
        $this->assertCount(1, $exported['exercises']);

        $importPayload = json_encode([
            'app' => 'Momentum',
            'kind' => 'exercise_library',
            'version' => 1,
            'exercises' => [
                [
                    'name' => 'pull-ups', // case-insensitive collision -> should skip
                    'type' => 'reps',
                    'laterality' => 'bilateral',
                    'default_weight_kg' => 10,
                ],
                [
                    'name' => 'Dead Hang',
                    'type' => 'timed_hold',
                    'laterality' => 'bilateral',
                    'default_weight_kg' => 0,
                    'target_duration_seconds' => 60,
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $previewFile = UploadedFile::fake()->createWithContent('library.json', $importPayload);
        $this->actingAs($user)
            ->post('/exercises/import/preview', ['file' => $previewFile])
            ->assertOk()
            ->assertJsonPath('summary.exercises_created', 1)
            ->assertJsonPath('summary.exercises_skipped', 1);

        $importFile = UploadedFile::fake()->createWithContent('library.json', $importPayload);
        $this->actingAs($user)
            ->post('/exercises/import', ['file' => $importFile])
            ->assertRedirect();

        $this->assertSame(2, Exercise::where('user_id', $user->id)->count());
        $this->assertDatabaseHas('exercises', [
            'user_id' => $user->id,
            'name' => 'Dead Hang',
            'type' => 'timed_hold',
            'target_duration_seconds' => 60,
        ]);
        // Existing exercise was skipped, not overwritten
        $this->assertDatabaseHas('exercises', [
            'user_id' => $user->id,
            'name' => 'Pull-Ups',
            'default_weight_kg' => 0,
        ]);
    }

    public function test_stats_defaults_to_total_reps_when_no_weighted_logs_and_pbs_include_headline_date(): void
    {
        $user = User::factory()->create();
        $ex = Exercise::create([
            'user_id' => $user->id,
            'name' => 'Push-Ups',
            'type' => Exercise::TYPE_REPS,
            'laterality' => Exercise::LATERALITY_BILATERAL,
            'default_weight_kg' => 0,
        ]);

        WorkoutLog::create([
            'user_id' => $user->id,
            'exercise_id' => $ex->id,
            'logged_for_date' => '2026-12-10',
            'logged_at' => '2026-12-10 09:00:00',
            'side' => WorkoutLog::SIDE_BOTH,
            'set_number' => 1,
            'reps' => 25,
            'weight_kg' => 0,
            'is_pb' => true,
        ]);

        $stats = app(StatsService::class)->getExerciseStats($user, $ex, 'combined', 'load');
        $this->assertSame('volume', $stats['filters']['metric']);
        $this->assertSame('2026-12-10', $stats['kpis']['pbs']['both']['headline_date']);

        $pbs = app(PersonalBestService::class)->getExercisePbs($user, $ex);
        $this->assertSame('2026-12-10', $pbs['both']['headline_date']);
    }

    public function test_insights_tags_lr_balance_volume_and_strength_for_reps_and_timed_holds(): void
    {
        $user = User::factory()->create();

        $curls = Exercise::create([
            'user_id' => $user->id,
            'name' => 'Single-Arm Dumbbell Row',
            'type' => Exercise::TYPE_REPS,
            'laterality' => Exercise::LATERALITY_UNILATERAL,
            'default_weight_kg' => 20,
        ]);

        $hold = Exercise::create([
            'user_id' => $user->id,
            'name' => 'One-Arm Hang',
            'type' => Exercise::TYPE_TIMED_HOLD,
            'laterality' => Exercise::LATERALITY_UNILATERAL,
            'default_weight_kg' => 0,
        ]);

        $today = now()->toDateString();

        // Equal volume (10 reps each), but Right is significantly stronger (30kg vs 20kg)
        WorkoutLog::create([
            'user_id' => $user->id,
            'exercise_id' => $curls->id,
            'logged_for_date' => $today,
            'logged_at' => now(),
            'side' => WorkoutLog::SIDE_LEFT,
            'set_number' => 1,
            'reps' => 10,
            'weight_kg' => 20,
        ]);
        WorkoutLog::create([
            'user_id' => $user->id,
            'exercise_id' => $curls->id,
            'logged_for_date' => $today,
            'logged_at' => now(),
            'side' => WorkoutLog::SIDE_RIGHT,
            'set_number' => 1,
            'reps' => 10,
            'weight_kg' => 30,
        ]);

        // Timed hold: Right has both higher volume and longer peak hold
        WorkoutLog::create([
            'user_id' => $user->id,
            'exercise_id' => $hold->id,
            'logged_for_date' => $today,
            'logged_at' => now(),
            'side' => WorkoutLog::SIDE_LEFT,
            'set_number' => 1,
            'duration_seconds' => 30,
            'weight_kg' => 0,
        ]);
        WorkoutLog::create([
            'user_id' => $user->id,
            'exercise_id' => $hold->id,
            'logged_for_date' => $today,
            'logged_at' => now(),
            'side' => WorkoutLog::SIDE_RIGHT,
            'set_number' => 1,
            'duration_seconds' => 45,
            'weight_kg' => 0,
        ]);

        $result = app(InsightsService::class)->buildInsights($user);
        $categories = collect($result['insights'])->pluck('category')->all();

        $this->assertContains('imbalance_strength', $categories);
        $this->assertContains('imbalance_volume', $categories);
        $this->assertNotContains('imbalance', $categories);
        $this->assertNotContains('worm_pace', $categories);
    }

    public function test_user_can_update_background_theme_in_appearance_settings(): void
    {
        $user = User::factory()->create();
        $this->assertSame('emerald_aura', $user->theme);

        $this->assertCount(23, AppearanceController::VALID_THEMES);

        foreach (['midnight_aurora', 'solar_flare', 'terracotta_sun', 'soft_lagoon', 'gallery_mesh', 'velvet_sunset'] as $theme) {
            $this->actingAs($user)
                ->patch('/settings/appearance', ['theme' => $theme])
                ->assertSessionHasNoErrors()
                ->assertRedirect();

            $this->assertSame($theme, $user->refresh()->theme);
        }

        $this->actingAs($user)
            ->patch('/settings/appearance', ['theme' => 'invalid_theme'])
            ->assertSessionHasErrors('theme');
    }
}
