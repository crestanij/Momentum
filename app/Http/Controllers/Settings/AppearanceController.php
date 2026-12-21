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
     * Show the user's appearance and artwork settings page.
     */
    public function edit(): Response
    {
        return Inertia::render('settings/Appearance');
    }

    /**
     * Update the user's color mode and artwork style preferences.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'appearance' => ['sometimes', 'string', Rule::in(['light', 'dark', 'system'])],
            'art_style' => ['sometimes', 'string', Rule::in(['classic', 'concept_a'])],
        ]);

        $user = $request->user();

        if (array_key_exists('appearance', $validated)) {
            $user->appearance = $validated['appearance'];
        }

        if (array_key_exists('art_style', $validated)) {
            $user->art_style = $validated['art_style'];
        }

        $user->save();

        return back();
    }
}
