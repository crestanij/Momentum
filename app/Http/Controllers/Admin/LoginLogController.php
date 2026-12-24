<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoginAttempt;
use App\Services\LoginAttemptService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LoginLogController extends Controller
{
    public function index(Request $request): Response
    {
        $statusFilter = $request->string('status')->toString();
        if (! in_array($statusFilter, ['all', LoginAttempt::STATUS_SUCCESS, LoginAttempt::STATUS_FAILED, LoginAttempt::STATUS_THROTTLED], true)) {
            $statusFilter = 'all';
        }

        $search = trim($request->string('search')->toString());

        $query = LoginAttempt::query()
            ->with('user:id,name,email,is_admin')
            ->orderByDesc('attempted_at')
            ->orderByDesc('id');

        if ($statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($search));
            $like = '%'.$escaped.'%';
            $query->where(function ($q) use ($like) {
                $q->whereRaw("LOWER(email) LIKE ? ESCAPE '\\'", [$like])
                    ->orWhereRaw("LOWER(COALESCE(ip_address, '')) LIKE ? ESCAPE '\\'", [$like]);
            });
        }

        $paginator = $query->paginate(50)->withQueryString();

        $thirtyDaysAgo = now()->subDays(30);
        $summary = [
            'total_attempts' => LoginAttempt::query()->count(),
            'success_30d' => LoginAttempt::query()
                ->where('status', LoginAttempt::STATUS_SUCCESS)
                ->where('attempted_at', '>=', $thirtyDaysAgo)
                ->count(),
            'failed_30d' => LoginAttempt::query()
                ->whereIn('status', [LoginAttempt::STATUS_FAILED, LoginAttempt::STATUS_THROTTLED])
                ->where('attempted_at', '>=', $thirtyDaysAgo)
                ->count(),
            'unique_ips_30d' => LoginAttempt::query()
                ->where('attempted_at', '>=', $thirtyDaysAgo)
                ->whereNotNull('ip_address')
                ->distinct('ip_address')
                ->count('ip_address'),
        ];

        return Inertia::render('admin/LoginLogs', [
            'attempts' => [
                'data' => $paginator->getCollection()->map(fn (LoginAttempt $attempt): array => [
                    'id' => $attempt->id,
                    'email' => $attempt->email,
                    'status' => $attempt->status,
                    'auth_method' => $attempt->auth_method,
                    'failure_reason' => $attempt->failure_reason,
                    'ip_address' => $attempt->ip_address,
                    'user_agent' => $attempt->user_agent,
                    'device_summary' => LoginAttemptService::summarizeUserAgent($attempt->user_agent),
                    'attempted_at' => $attempt->attempted_at?->toIso8601String(),
                    'user' => $attempt->user ? [
                        'id' => $attempt->user->id,
                        'name' => $attempt->user->name,
                        'email' => $attempt->user->email,
                        'is_admin' => (bool) $attempt->user->is_admin,
                    ] : null,
                ])->values()->all(),
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'prev_page_url' => $paginator->previousPageUrl(),
                'next_page_url' => $paginator->nextPageUrl(),
            ],
            'filters' => [
                'status' => $statusFilter,
                'search' => $search,
            ],
            'summary' => $summary,
        ]);
    }

    public function clear(): RedirectResponse
    {
        $deleted = LoginAttempt::query()->delete();

        return back()->with('status', "Cleared {$deleted} login log ".($deleted === 1 ? 'entry' : 'entries').'.');
    }
}
