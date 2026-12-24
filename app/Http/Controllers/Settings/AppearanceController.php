<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AppearanceController extends Controller
{
    /**
     * @var list<string>
     */
    public const VALID_THEMES = [
        'none',
        'emerald_aura',
        'midnight_aurora',
        'solar_flare',
        'deep_ocean',
        'kinetic_grid',
        'carbon_weave',
        'sakura_dusk',
        'volcanic_forge',
        'arctic_mist',
        'sunlit_meadow',
        'terracotta_sun',
        'nordic_blueprint',
        'botanical_linen',
        'lavender_paper',
        'soft_lagoon',
        'horizon_tide',
        'coral_cove',
        'gallery_mesh',
        'kinetic_triad',
        'sunlit_wash',
        'apricot_horizon',
        'velvet_sunset',
    ];

    /**
     * Show the user's appearance settings page.
     */
    public function edit(): Response
    {
        return Inertia::render('settings/Appearance');
    }

    /**
     * Update the user's color mode and/or background theme preference.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'appearance' => ['sometimes', 'string', Rule::in(['light', 'dark', 'system'])],
            'theme' => ['sometimes', 'string', Rule::in(self::VALID_THEMES)],
        ]);

        $user = $request->user();
        if (array_key_exists('appearance', $validated)) {
            $user->appearance = $validated['appearance'];
        }
        if (array_key_exists('theme', $validated)) {
            $user->theme = $validated['theme'];
        }
        $user->save();

        return back();
    }
}
