<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    public function __construct(private readonly UserManagementService $userManagement) {}

    /**
     * Show the registration page (only available when no users exist yet).
     */
    public function create(): Response|RedirectResponse
    {
        if (User::query()->exists()) {
            return to_route('login')->with(
                'status',
                'Momentum is invite-only. Please ask an administrator to create your account.',
            );
        }

        return Inertia::render('auth/Register');
    }

    /**
     * Handle an incoming registration request (only allowed for initial admin setup).
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        if (User::query()->exists()) {
            abort(403, 'Momentum is invite-only. Only an administrator can create new accounts.');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:'.User::class,
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = $this->userManagement->createUser(
            name: (string) $request->name,
            email: (string) $request->email,
            password: (string) $request->password,
            isAdmin: true,
        );

        event(new Registered($user));

        Auth::login($user, remember: true);

        return to_route('today');
    }
}
