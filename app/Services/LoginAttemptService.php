<?php

namespace App\Services;

use App\Models\LoginAttempt;
use App\Models\User;
use Illuminate\Http\Request;

class LoginAttemptService
{
    public function record(
        Request $request,
        string $email,
        string $status,
        ?User $user = null,
        string $authMethod = LoginAttempt::METHOD_PASSWORD,
        ?string $failureReason = null,
    ): LoginAttempt {
        $normalizedEmail = mb_strtolower(trim($email));

        if ($user === null && $normalizedEmail !== '') {
            $user = User::query()->whereRaw('LOWER(email) = ?', [$normalizedEmail])->first();
        }

        $ipAddress = $this->resolveClientIp($request);
        $userAgent = $request->userAgent();

        return LoginAttempt::create([
            'user_id' => $user?->id,
            'email' => $normalizedEmail !== '' ? $normalizedEmail : '(unknown)',
            'status' => $status,
            'auth_method' => $authMethod,
            'failure_reason' => $failureReason,
            'ip_address' => $ipAddress ? mb_substr($ipAddress, 0, 45) : null,
            'user_agent' => $userAgent ? mb_substr($userAgent, 0, 1000) : null,
            'attempted_at' => now(),
        ]);
    }

    public function resolveClientIp(Request $request): ?string
    {
        $cfIp = $request->header('CF-Connecting-IP');
        if (is_string($cfIp) && trim($cfIp) !== '') {
            return trim($cfIp);
        }

        return $request->ip();
    }

    public static function summarizeUserAgent(?string $userAgent): string
    {
        if (! is_string($userAgent) || trim($userAgent) === '') {
            return 'Unknown device';
        }

        $ua = $userAgent;

        $browser = match (true) {
            str_contains($ua, 'Edg/') || str_contains($ua, 'Edge/') => 'Edge',
            str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'Firefox/') || str_contains($ua, 'FxiOS/') => 'Firefox',
            str_contains($ua, 'Chrome/') || str_contains($ua, 'CriOS/') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            str_contains($ua, 'curl/') => 'cURL',
            default => 'Browser',
        };

        $os = match (true) {
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') || str_contains($ua, 'CPU OS') => 'iOS',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Macintosh') || str_contains($ua, 'Mac OS X') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Unknown OS',
        };

        return "{$browser} · {$os}";
    }
}
