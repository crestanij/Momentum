<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\UserManagementService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function __construct(private readonly UserManagementService $userManagement) {}

    public function index(): Response
    {
        $users = User::query()
            ->withCount(['exercises', 'programs', 'workoutLogs'])
            ->orderByDesc('is_admin')
            ->orderBy('id')
            ->get()
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_admin' => (bool) $user->is_admin,
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                'created_at' => $user->created_at?->toIso8601String(),
                'exercises_count' => (int) $user->exercises_count,
                'programs_count' => (int) $user->programs_count,
                'workout_logs_count' => (int) $user->workout_logs_count,
            ])
            ->values();

        return Inertia::render('admin/Users', [
            'users' => $users,
            'stats' => [
                'total_users' => $users->count(),
                'admin_count' => $users->where('is_admin', true)->count(),
                'total_logs' => $users->sum('workout_logs_count'),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => $this->userManagement->normalizeEmail((string) $request->input('email', '')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'is_admin' => ['sometimes', 'boolean'],
        ]);

        $user = $this->userManagement->createUser(
            name: $validated['name'],
            email: $validated['email'],
            password: $validated['password'],
            isAdmin: (bool) ($validated['is_admin'] ?? false),
            markEmailVerified: true,
        );

        return back()->with('status', "Created account for {$user->email}.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $request->merge([
            'email' => $this->userManagement->normalizeEmail((string) $request->input('email', '')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($user->id),
            ],
            'is_admin' => ['required', 'boolean'],
        ]);

        try {
            $updated = $this->userManagement->updateUser(
                user: $user,
                name: $validated['name'],
                email: $validated['email'],
                isAdmin: (bool) $validated['is_admin'],
            );
        } catch (DomainException $e) {
            throw ValidationException::withMessages([
                'is_admin' => [$e->getMessage()],
            ]);
        }

        return back()->with('status', "Updated {$updated->name}.");
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $this->userManagement->resetPassword($user, $validated['password']);

        return back()->with('status', "Password updated for {$user->email}.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $email = $user->email;

        try {
            $this->userManagement->deleteUser($user, actingUser: $request->user());
        } catch (DomainException $e) {
            throw ValidationException::withMessages([
                'user' => [$e->getMessage()],
            ]);
        }

        return back()->with('status', "Deleted account {$email}.");
    }
}
