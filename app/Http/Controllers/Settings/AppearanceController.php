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
            'theme' => ['sometimes', 'string', Rule::in(['none', 'emerald_aura', 'midnight_aurora'])],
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
