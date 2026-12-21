<?php

namespace App\Console\Commands;

use App\Services\UserManagementService;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules;

class UserResetPasswordCommand extends Command
{
    protected $signature = 'user:reset-password
        {user? : User ID or email address}
        {--password= : New password}
        {--generate : Generate a secure random password}';

    protected $description = 'Reset a Momentum user password locally and revoke active sessions';

    public function handle(UserManagementService $userManagement): int
    {
        $identifier = (string) ($this->argument('user') ?: $this->ask('User ID or email address'));

        try {
            $user = $userManagement->resolveUser($identifier);
        } catch (ModelNotFoundException) {
            $this->error("No user found matching '{$identifier}'.");

            return self::FAILURE;
        }

        $generatedPassword = null;
        if ($this->option('generate')) {
            $generatedPassword = $userManagement->generateRandomPassword();
            $password = $generatedPassword;
            $passwordConfirmation = $generatedPassword;
        } elseif ($this->option('password') !== null) {
            $password = (string) $this->option('password');
            $passwordConfirmation = $password;
        } else {
            $password = (string) $this->secret("New password for {$user->email}");
            $passwordConfirmation = (string) $this->secret('Confirm new password');
        }

        $validator = Validator::make([
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $userManagement->resetPassword($user, $password);

        $this->info("Password updated for {$user->email} and active sessions revoked.");

        if ($generatedPassword !== null) {
            $this->line("Generated password: {$generatedPassword}");
        }

        return self::SUCCESS;
    }
}
