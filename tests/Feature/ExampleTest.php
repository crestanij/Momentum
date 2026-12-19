<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects_guests_to_login_and_serves_today_for_users(): void
    {
        $this->get('/')->assertRedirect('/login');

        $user = User::factory()->create();
        $this->actingAs($user)->get('/')->assertStatus(200);
    }
}
