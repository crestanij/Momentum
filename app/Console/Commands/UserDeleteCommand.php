<?php

namespace App\Console\Commands;

use App\Services\UserManagementService;
use DomainException;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class UserDeleteCommand extends Command
{
    protected $signature = 'user:delete
        {user? : User ID or email address}
        {--force : Skip confirmation prompt}';

    protected $description = 'Delete a Momentum user account and all of its workout data';

    public function handle(UserManagementService $userManagement): int
    {
        $identifier = (string) ($this->argument('user') ?: $this->ask('User ID or email address'));

        try {
            $user = $userManagement->resolveUser($identifier);
        } catch (ModelNotFoundException) {
            $this->error("No user found matching '{$identifier}'.");

            return self::FAILURE;
        }

        if (! $this->option('force')) {
            $confirmed = $this->confirm(
                "Delete user #{$user->id} ({$user->email}) and all of their exercises, programmes, and workout logs?",
                false,
            );

            if (! $confirmed) {
                $this->info('Deletion cancelled.');

                return self::SUCCESS;
            }
        }

        $email = $user->email;

        try {
            $userManagement->deleteUser($user, allowLastUserDeletion: true);
        } catch (DomainException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Deleted user {$email}.");

        return self::SUCCESS;
    }
}
