<?php

namespace Tests\Feature\Console;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserCommandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_list_and_user_create_commands(): void
    {
        $this->artisan('user:list')
            ->expectsOutput('No users found.')
            ->assertExitCode(0);

        // First user created without --admin is automatically promoted to admin
        $this->artisan('user:create', [
            '--name' => 'First Admin',
            '--email' => 'Admin@Example.com',
            '--password' => 'secret1234',
        ])->assertExitCode(0);

        $first = User::where('email', 'admin@example.com')->firstOrFail();
        $this->assertTrue($first->is_admin);
        $this->assertNotNull($first->email_verified_at);

        // Second user created without --admin is standard user
        $this->artisan('user:create', [
            '--name' => 'Second User',
            '--email' => 'second@example.com',
            '--generate' => true,
        ])->assertExitCode(0);

        $second = User::where('email', 'second@example.com')->firstOrFail();
        $this->assertFalse($second->is_admin);

        // Duplicate email fails
        $this->artisan('user:create', [
            '--name' => 'Dup',
            '--email' => 'admin@example.com',
            '--password' => 'secret1234',
        ])->assertExitCode(1);

        $this->artisan('user:list')->assertExitCode(0);
    }

    public function test_user_reset_password_command(): void
    {
        $user = User::factory()->create([
            'email' => 'athlete@example.com',
        ]);

        DB::table('sessions')->insert([
            'id' => 'cli-session-id',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => base64_encode('test'),
            'last_activity' => time(),
        ]);

        $this->artisan('user:reset-password', [
            'user' => 'athlete@example.com',
            '--password' => 'new-cli-password',
        ])->assertExitCode(0);

        $user->refresh();
        $this->assertTrue(Hash::check('new-cli-password', $user->password));
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);

        // Unknown user fails
        $this->artisan('user:reset-password', [
            'user' => 'missing@example.com',
            '--password' => 'new-cli-password',
        ])->assertExitCode(1);
    }

    public function test_user_admin_and_delete_commands_enforce_last_admin_guard(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'boss@example.com']);
        $member = User::factory()->create(['email' => 'member@example.com']);

        // Cannot revoke last admin
        $this->artisan('user:admin', [
            'user' => (string) $admin->id,
            '--revoke' => true,
        ])->assertExitCode(1);

        $this->assertTrue($admin->refresh()->is_admin);

        // Promote member to admin
        $this->artisan('user:admin', [
            'user' => 'member@example.com',
        ])->assertExitCode(0);

        $this->assertTrue($member->refresh()->is_admin);

        // Now revoking member succeeds
        $this->artisan('user:admin', [
            'user' => 'member@example.com',
            '--revoke' => true,
        ])->assertExitCode(0);

        $this->assertFalse($member->refresh()->is_admin);

        // Cannot delete last admin while member exists
        $this->artisan('user:delete', [
            'user' => 'boss@example.com',
            '--force' => true,
        ])->assertExitCode(1);

        // Can delete member
        $this->artisan('user:delete', [
            'user' => 'member@example.com',
            '--force' => true,
        ])->assertExitCode(0);

        $this->assertDatabaseMissing('users', ['id' => $member->id]);
    }
}
