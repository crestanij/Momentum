<?php

namespace App\Console\Commands;

use App\Services\UserManagementService;
use DomainException;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class UserAdminCommand extends Command
{
    protected $signature = 'user:admin
        {user? : User ID or email address}
        {--revoke : Revoke administrator privileges instead of granting them}';

    protected $description = 'Grant or revoke administrator privileges for a Momentum user';

    public function handle(UserManagementService $userManagement): int
    {
        $identifier = (string) ($this->argument('user') ?: $this->ask('User ID or email address'));

        try {
            $user = $userManagement->resolveUser($identifier);
        } catch (ModelNotFoundException) {
            $this->error("No user found matching '{$identifier}'.");

            return self::FAILURE;
        }

        $grant = ! (bool) $this->option('revoke');

        try {
            $userManagement->setAdmin($user, $grant);
        } catch (DomainException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if ($grant) {
            $this->info("Granted administrator privileges to {$user->email}.");
        } else {
            $this->info("Revoked administrator privileges from {$user->email}.");
        }

        return self::SUCCESS;
    }
}
