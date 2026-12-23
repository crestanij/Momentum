<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Exercise;
use App\Models\Program;
use App\Models\User;
use App\Models\WorkoutLog;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AboutController extends Controller
{
    public function index(): Response
    {
        $sqliteVersion = null;
        try {
            $row = DB::selectOne('select sqlite_version() as version');
            $sqliteVersion = $row->version ?? null;
        } catch (\Throwable) {
            $sqliteVersion = null;
        }

        $buildSha = config('app.build_sha');
        $shortSha = is_string($buildSha) && trim($buildSha) !== ''
            ? substr(trim($buildSha), 0, 7)
            : null;

        return Inertia::render('admin/About', [
            'about' => [
                'app_name' => config('app.name', 'Momentum'),
                'version' => config('app.version', '0.2.0'),
                'build_sha' => $shortSha,
                'build_date' => config('app.build_date') ?: null,
                'environment' => config('app.env'),
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
                'sqlite_version' => $sqliteVersion,
                'invite_only' => User::query()->exists(),
                'cloudflare_access_enabled' => (bool) config('services.cloudflare_access.enabled'),
                'counts' => [
                    'users' => User::query()->count(),
                    'exercises' => Exercise::query()->count(),
                    'programs' => Program::query()->count(),
                    'workout_logs' => WorkoutLog::query()->count(),
                ],
            ],
        ]);
    }
}
