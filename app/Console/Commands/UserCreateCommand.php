<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;

class UserCreateCommand extends Command
{
    protected $signature = 'user:create
        {--name= : Full name of the user}
        {--email= : Email address of the user}
        {--password= : Password for the account}
        {--admin : Grant administrator privileges}
        {--no-admin : Explicitly create as a standard user}
        {--generate : Generate a secure random password}';

    protected $description = 'Create a new Momentum user account';

    public function handle(UserManagementService $userManagement): int
    {
        $name = (string) ($this->option('name') ?: $this->ask('Name'));
        $email = (string) ($this->option('email') ?: $this->ask('Email address'));

        $generatedPassword = null;
        if ($this->option('generate')) {
            $generatedPassword = $userManagement->generateRandomPassword();
            $password = $generatedPassword;
            $passwordConfirmation = $generatedPassword;
        } elseif ($this->option('password') !== null) {
            $password = (string) $this->option('password');
            $passwordConfirmation = $password;
        } else {
            $password = (string) $this->secret('Password');
            $passwordConfirmation = (string) $this->secret('Confirm password');
        }

        $validator = Validator::make([
            'name' => trim($name),
            'email' => $userManagement->normalizeEmail($email),
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $isAdmin = null;
        if ($this->option('admin')) {
            $isAdmin = true;
        } elseif ($this->option('no-admin')) {
            $isAdmin = false;
        }

        $user = $userManagement->createUser(
            name: $validator->validated()['name'],
            email: $validator->validated()['email'],
            password: $password,
            isAdmin: $isAdmin,
            markEmailVerified: true,
        );

        $roleLabel = $user->is_admin ? 'admin' : 'standard user';
        $this->info("Created {$roleLabel} account #{$user->id} ({$user->email}).");

        if ($generatedPassword !== null) {
            $this->line("Generated password: {$generatedPassword}");
        }

        return self::SUCCESS;
    }
}
