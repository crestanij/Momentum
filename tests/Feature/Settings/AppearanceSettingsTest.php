<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppearanceSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_appearance_settings_page_is_displayed_for_authenticated_users(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/settings/appearance');

        $response->assertOk();
    }

    public function test_guests_cannot_access_appearance_settings(): void
    {
        $this->get('/settings/appearance')->assertRedirect('/login');
        $this->patch('/settings/appearance', ['appearance' => 'dark'])->assertRedirect('/login');
    }

    public function test_user_can_switch_color_mode(): void
    {
        $user = User::factory()->create();

        $this->assertSame('system', $user->appearance);

        $response = $this
            ->actingAs($user)
            ->from('/settings/appearance')
            ->patch('/settings/appearance', [
                'appearance' => 'light',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/settings/appearance');

        $this->assertSame('light', $user->refresh()->appearance);

        $this
            ->actingAs($user)
            ->from('/settings/appearance')
            ->patch('/settings/appearance', [
                'appearance' => 'dark',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('dark', $user->refresh()->appearance);
    }

    public function test_invalid_appearance_is_rejected(): void
    {
        $user = User::factory()->create();

        $this
            ->actingAs($user)
            ->patch('/settings/appearance', [
                'appearance' => 'neon',
            ])
            ->assertSessionHasErrors(['appearance']);
    }
}
