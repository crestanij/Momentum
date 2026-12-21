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
        $this->patch('/settings/appearance', ['art_style' => 'classic'])->assertRedirect('/login');
    }

    public function test_user_can_switch_color_mode_and_artwork_style(): void
    {
        $user = User::factory()->create();

        $this->assertSame('system', $user->appearance);
        $this->assertSame('concept_a', $user->art_style);

        $response = $this
            ->actingAs($user)
            ->from('/settings/appearance')
            ->patch('/settings/appearance', [
                'appearance' => 'light',
                'art_style' => 'classic',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/settings/appearance');

        $user->refresh();
        $this->assertSame('light', $user->appearance);
        $this->assertSame('classic', $user->art_style);

        $this
            ->actingAs($user)
            ->from('/settings/appearance')
            ->patch('/settings/appearance', [
                'appearance' => 'dark',
                'art_style' => 'concept_a',
            ])
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('dark', $user->appearance);
        $this->assertSame('concept_a', $user->art_style);
    }

    public function test_invalid_appearance_or_art_style_is_rejected(): void
    {
        $user = User::factory()->create();

        $this
            ->actingAs($user)
            ->patch('/settings/appearance', [
                'appearance' => 'neon',
                'art_style' => 'unknown',
            ])
            ->assertSessionHasErrors(['appearance', 'art_style']);
    }
}
