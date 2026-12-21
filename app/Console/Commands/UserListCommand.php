<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class UserListCommand extends Command
{
    protected $signature = 'user:list';

    protected $description = 'List all Momentum users and their roles';

    public function handle(): int
    {
        $users = User::query()
            ->withCount(['exercises', 'programs', 'workoutLogs'])
            ->orderBy('id')
            ->get();

        if ($users->isEmpty()) {
            $this->info('No users found.');

            return self::SUCCESS;
        }

        $rows = $users->map(fn (User $user): array => [
            $user->id,
            $user->name,
            $user->email,
            $user->is_admin ? 'yes' : 'no',
            $user->exercises_count,
            $user->programs_count,
            $user->workout_logs_count,
            $user->created_at?->format('Y-m-d H:i') ?? '-',
        ])->all();

        $this->table(
            ['ID', 'Name', 'Email', 'Admin', 'Exercises', 'Programmes', 'Logs', 'Created'],
            $rows,
        );

        return self::SUCCESS;
    }
}
