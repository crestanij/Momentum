<?php

namespace Tests\Feature\Admin;

use App\Models\Exercise;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_registered_user_becomes_admin_and_second_does_not(): void
    {
        $this->post('/register', [
            'name' => 'First User',
            'email' => 'first@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('today', absolute: false));

        $first = User::where('email', 'first@example.com')->firstOrFail();
        $this->assertTrue($first->is_admin);

        $this->post('/logout');

        $this->post('/register', [
            'name' => 'Second User',
            'email' => 'second@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_admin' => true, // Attempt privilege escalation via mass assignment
        ])->assertRedirect(route('today', absolute: false));

        $second = User::where('email', 'second@example.com')->firstOrFail();
        $this->assertFalse($second->is_admin);
    }

    public function test_non_admin_cannot_access_admin_routes(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin/users')->assertForbidden();
        $this->actingAs($user)->post('/admin/users', [
            'name' => 'Nope',
            'email' => 'nope@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertForbidden();
        $this->actingAs($user)->patch("/admin/users/{$admin->id}", [
            'name' => 'Hacked',
            'email' => $admin->email,
            'is_admin' => false,
        ])->assertForbidden();
        $this->actingAs($user)->post("/admin/users/{$admin->id}/reset-password", [
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertForbidden();
        $this->actingAs($user)->delete("/admin/users/{$admin->id}")->assertForbidden();
    }

    public function test_admin_can_view_create_update_reset_password_and_delete_users(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'admin@example.com']);
        $member = User::factory()->create(['email' => 'member@example.com']);

        Exercise::create([
            'user_id' => $member->id,
            'name' => 'Squat',
            'type' => 'reps',
            'laterality' => 'bilateral',
            'default_weight_kg' => 60,
        ]);

        // View admin page
        $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin/Users')
                ->has('users', 2)
                ->where('stats.total_users', 2)
                ->where('stats.admin_count', 1)
            );

        // Create user
        $this->actingAs($admin)
            ->post('/admin/users', [
                'name' => 'New Athlete',
                'email' => 'NEW@example.com',
                'password' => 'strongpass123',
                'password_confirmation' => 'strongpass123',
                'is_admin' => true,
            ])
            ->assertRedirect();

        $created = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertTrue($created->is_admin);
        $this->assertNotNull($created->email_verified_at);

        // Update user (demote new user back to standard)
        $this->actingAs($admin)
            ->patch("/admin/users/{$created->id}", [
                'name' => 'Updated Athlete',
                'email' => 'updated@example.com',
                'is_admin' => false,
            ])
            ->assertRedirect();

        $created->refresh();
        $this->assertSame('Updated Athlete', $created->name);
        $this->assertSame('updated@example.com', $created->email);
        $this->assertFalse($created->is_admin);

        // Seed an active session for $member and reset password
        DB::table('sessions')->insert([
            'id' => 'member-session-id',
            'user_id' => $member->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => base64_encode('test'),
            'last_activity' => time(),
        ]);

        $this->actingAs($admin)
            ->post("/admin/users/{$member->id}/reset-password", [
                'password' => 'reset-pass-999',
                'password_confirmation' => 'reset-pass-999',
            ])
            ->assertRedirect();

        $member->refresh();
        $this->assertTrue(Hash::check('reset-pass-999', $member->password));
        $this->assertDatabaseMissing('sessions', ['user_id' => $member->id]);

        // Delete $member (cascades exercises)
        $this->actingAs($admin)
            ->delete("/admin/users/{$member->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('users', ['id' => $member->id]);
        $this->assertDatabaseMissing('exercises', ['user_id' => $member->id]);
    }

    public function test_last_admin_cannot_be_demoted_or_deleted_while_other_users_exist(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create();

        // Cannot demote last admin
        $this->actingAs($admin)
            ->from('/admin/users')
            ->patch("/admin/users/{$admin->id}", [
                'name' => $admin->name,
                'email' => $admin->email,
                'is_admin' => false,
            ])
            ->assertSessionHasErrors('is_admin');

        $this->assertTrue($admin->refresh()->is_admin);

        // Cannot self-delete via admin panel
        $this->actingAs($admin)
            ->from('/admin/users')
            ->delete("/admin/users/{$admin->id}")
            ->assertSessionHasErrors('user');

        // Cannot self-delete via profile settings while other users exist
        $this->actingAs($admin)
            ->from('/settings/profile')
            ->delete('/settings/profile', [
                'password' => 'password',
            ])
            ->assertSessionHasErrors('password');

        $this->assertNotNull($admin->fresh());
    }
}
