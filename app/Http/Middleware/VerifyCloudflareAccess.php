<?php

namespace App\Http\Middleware;

use App\Models\LoginAttempt;
use App\Models\User;
use App\Services\LoginAttemptService;
use App\Services\UserManagementService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class VerifyCloudflareAccess
{
    public function __construct(
        private readonly UserManagementService $userManagement,
        private readonly LoginAttemptService $loginAttempts,
    ) {}
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('services.cloudflare_access.enabled') || $request->is('up')) {
            return $next($request);
        }

        $jwt = $request->header('Cf-Access-Jwt-Assertion') ?: $request->cookie('CF_Authorization');
        if (! is_string($jwt) || $jwt === '') {
            return $this->unauthorized($request, 'Cloudflare Access token missing.');
        }

        $teamDomain = rtrim((string) config('services.cloudflare_access.team_domain'), '/');
        $aud = (string) config('services.cloudflare_access.aud');
        if ($teamDomain === '' || $aud === '') {
            return $this->unauthorized($request, 'Cloudflare Access is not fully configured.');
        }

        $claims = $this->verifyJwt($jwt, $teamDomain, $aud);
        if ($claims === null) {
            return $this->unauthorized($request, 'Invalid or expired Cloudflare Access token.');
        }

        $email = isset($claims['email']) && is_string($claims['email'])
            ? mb_strtolower(trim($claims['email']))
            : null;

        $request->attributes->set('cf_access_email', $email);

        if ($email !== null && $email !== '' && (! Auth::check() || mb_strtolower((string) Auth::user()?->email) !== $email)) {
            $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
            if (! $user) {
                if (User::query()->exists()) {
                    $this->loginAttempts->record(
                        request: $request,
                        email: $email,
                        status: LoginAttempt::STATUS_FAILED,
                        authMethod: LoginAttempt::METHOD_CLOUDFLARE_ACCESS,
                        failureReason: 'invite_only_unregistered',
                    );

                    return $this->unauthorized(
                        $request,
                        'Momentum is invite-only. Please ask an administrator to create your account.',
                    );
                }

                $user = $this->userManagement->createUser(
                    name: (string) ($claims['name'] ?? Str::before($email, '@')),
                    email: $email,
                    password: Str::random(48),
                    isAdmin: true,
                    markEmailVerified: true,
                );
            }

            Auth::login($user, remember: true);

            $this->loginAttempts->record(
                request: $request,
                email: $user->email,
                status: LoginAttempt::STATUS_SUCCESS,
                user: $user,
                authMethod: LoginAttempt::METHOD_CLOUDFLARE_ACCESS,
            );
        }

        return $next($request);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function verifyJwt(string $jwt, string $teamDomain, string $aud): ?array
    {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            return null;
        }

        [$headerB64, $payloadB64, $signatureB64] = $parts;
        $header = json_decode($this->base64UrlDecode($headerB64), true);
        $claims = json_decode($this->base64UrlDecode($payloadB64), true);
        $signature = $this->base64UrlDecode($signatureB64);

        if (! is_array($header) || ! is_array($claims) || $signature === '') {
            return null;
        }

        if (($header['alg'] ?? '') !== 'RS256') {
            return null;
        }

        $kid = $header['kid'] ?? null;
        $jwks = Cache::remember('cf_access_jwks', 3600, function () use ($teamDomain) {
            $response = Http::timeout(5)->get("{$teamDomain}/cdn-cgi/access/certs");
            if (! $response->successful()) {
                return null;
            }

            return $response->json();
        });

        if (! is_array($jwks) || empty($jwks['keys']) || ! is_array($jwks['keys'])) {
            Cache::forget('cf_access_jwks');

            return null;
        }

        $matchedKey = null;
        foreach ($jwks['keys'] as $jwk) {
            if (($jwk['kty'] ?? '') !== 'RSA') {
                continue;
            }
            if ($kid === null || ($jwk['kid'] ?? null) === $kid) {
                $matchedKey = $jwk;
                break;
            }
        }

        if (! is_array($matchedKey) || empty($matchedKey['n']) || empty($matchedKey['e'])) {
            return null;
        }

        $pem = $this->jwkToPem($matchedKey['n'], $matchedKey['e']);
        if ($pem === null) {
            return null;
        }

        $verified = openssl_verify("{$headerB64}.{$payloadB64}", $signature, $pem, OPENSSL_ALGO_SHA256);
        if ($verified !== 1) {
            return null;
        }

        $now = time();
        if (! isset($claims['exp']) || (int) $claims['exp'] <= $now) {
            return null;
        }
        if (isset($claims['nbf']) && (int) $claims['nbf'] > ($now + 30)) {
            return null;
        }
        if (($claims['iss'] ?? '') !== $teamDomain) {
            return null;
        }

        $claimAud = $claims['aud'] ?? [];
        $audList = is_array($claimAud) ? $claimAud : [$claimAud];
        if (! in_array($aud, $audList, true)) {
            return null;
        }

        return $claims;
    }

    private function jwkToPem(string $nB64, string $eB64): ?string
    {
        $modulus = $this->base64UrlDecode($nB64);
        $exponent = $this->base64UrlDecode($eB64);
        if ($modulus === '' || $exponent === '') {
            return null;
        }

        if (ord($modulus[0]) > 0x7F) {
            $modulus = "\x00".$modulus;
        }
        if (ord($exponent[0]) > 0x7F) {
            $exponent = "\x00".$exponent;
        }

        $modEncoded = "\x02".$this->asn1Length(strlen($modulus)).$modulus;
        $expEncoded = "\x02".$this->asn1Length(strlen($exponent)).$exponent;
        $rsaKey = "\x30".$this->asn1Length(strlen($modEncoded.$expEncoded)).$modEncoded.$expEncoded;

        $bitString = "\x03".$this->asn1Length(strlen($rsaKey) + 1)."\x00".$rsaKey;
        $algId = "\x30\x0d\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00";
        $spki = "\x30".$this->asn1Length(strlen($algId.$bitString)).$algId.$bitString;

        return "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($spki), 64, "\n")."-----END PUBLIC KEY-----\n";
    }

    private function asn1Length(int $length): string
    {
        if ($length <= 0x7F) {
            return chr($length);
        }

        $temp = ltrim(pack('N', $length), "\x00");

        return chr(0x80 | strlen($temp)).$temp;
    }

    private function base64UrlDecode(string $input): string
    {
        $remainder = strlen($input) % 4;
        if ($remainder > 0) {
            $input .= str_repeat('=', 4 - $remainder);
        }

        return base64_decode(strtr($input, '-_', '+/'), true) ?: '';
    }

    private function unauthorized(Request $request, string $message): Response
    {
        if ($request->expectsJson() || $request->header('X-Inertia')) {
            return response()->json(['message' => $message], 401);
        }

        return response($message, 401);
    }
}
