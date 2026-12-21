<?php

namespace App\Services;

use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserManagementService
{
    /**
     * Create a user account. When $isAdmin is null, the first user created is automatically promoted to admin.
     */
    public function createUser(
        string $name,
        string $email,
        string $password,
        ?bool $isAdmin = null,
        bool $markEmailVerified = false,
    ): User {
        $normalizedEmail = $this->normalizeEmail($email);

        return DB::transaction(function () use ($name, $normalizedEmail, $password, $isAdmin, $markEmailVerified): User {
            $shouldBeAdmin = $isAdmin ?? User::query()->doesntExist();

            $user = new User([
                'name' => trim($name),
                'email' => $normalizedEmail,
                'password' => Hash::make($password),
            ]);

            $user->is_admin = $shouldBeAdmin;
            $user->email_verified_at = $markEmailVerified ? now() : null;
            $user->save();

            return $user;
        });
    }

    /**
     * Update a user's profile attributes and optionally their admin flag.
     */
    public function updateUser(User $user, string $name, string $email, ?bool $isAdmin = null): User
    {
        $normalizedEmail = $this->normalizeEmail($email);

        return DB::transaction(function () use ($user, $name, $normalizedEmail, $isAdmin): User {
            if ($isAdmin === false && $this->isLastAdmin($user)) {
                throw new DomainException('Cannot remove admin access from the last remaining admin.');
            }

            $emailChanged = mb_strtolower($user->email) !== $normalizedEmail;

            $user->name = trim($name);
            $user->email = $normalizedEmail;

            if ($emailChanged) {
                $user->email_verified_at = null;
            }

            if ($isAdmin !== null) {
                $user->is_admin = $isAdmin;
            }

            $user->save();

            return $user;
        });
    }

    /**
     * Set a new password for the given user and revoke all active sessions.
     */
    public function resetPassword(User $user, string $password): void
    {
        DB::transaction(function () use ($user, $password): void {
            $user->forceFill([
                'password' => Hash::make($password),
                'remember_token' => Str::random(60),
            ])->save();

            DB::table('sessions')->where('user_id', $user->id)->delete();
        });
    }

    /**
     * Grant or revoke admin privileges for the given user.
     */
    public function setAdmin(User $user, bool $isAdmin): User
    {
        return DB::transaction(function () use ($user, $isAdmin): User {
            if (! $isAdmin && $this->isLastAdmin($user)) {
                throw new DomainException('Cannot revoke admin access from the last remaining admin.');
            }

            $user->is_admin = $isAdmin;
            $user->save();

            return $user;
        });
    }

    public function assertCanDeleteUser(User $user, ?User $actingUser = null, bool $allowLastUserDeletion = false): void
    {
        if ($actingUser !== null && $actingUser->id === $user->id) {
            throw new DomainException('You cannot delete your own account from the admin panel.');
        }

        if ($this->isLastAdmin($user)) {
            $otherUsersExist = User::query()->where('id', '!=', $user->id)->exists();
            if (! $allowLastUserDeletion || $otherUsersExist) {
                throw new DomainException('Cannot delete the last remaining admin while other accounts exist.');
            }
        }
    }

    /**
     * Delete a user account and revoke active sessions while protecting against locking out all admins.
     */
    public function deleteUser(User $user, ?User $actingUser = null, bool $allowLastUserDeletion = false): void
    {
        DB::transaction(function () use ($user, $actingUser, $allowLastUserDeletion): void {
            $this->assertCanDeleteUser($user, $actingUser, $allowLastUserDeletion);

            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->delete();
        });
    }

    /**
     * Resolve a user by numeric ID or case-insensitive email address.
     */
    public function resolveUser(string $identifier): User
    {
        $trimmed = trim($identifier);

        if ($trimmed !== '' && ctype_digit($trimmed)) {
            $byId = User::query()->find((int) $trimmed);
            if ($byId !== null) {
                return $byId;
            }
        }

        $normalized = $this->normalizeEmail($trimmed);
        $byEmail = User::query()->whereRaw('LOWER(email) = ?', [$normalized])->first();
        if ($byEmail === null) {
            throw (new ModelNotFoundException)->setModel(User::class, [$identifier]);
        }

        return $byEmail;
    }

    public function isLastAdmin(User $user): bool
    {
        if (! $user->is_admin) {
            return false;
        }

        return User::query()
            ->where('is_admin', true)
            ->where('id', '!=', $user->id)
            ->doesntExist();
    }

    public function generateRandomPassword(int $length = 16): string
    {
        return Str::password($length);
    }

    public function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }
}
