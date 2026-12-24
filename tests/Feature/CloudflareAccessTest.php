<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CloudflareAccessTest extends TestCase
{
    use RefreshDatabase;

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public function test_cloudflare_access_blocks_missing_jwt_and_allows_valid_rs256_jwt(): void
    {
        Cache::forget('cf_access_jwks');

        $configArgs = [
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];
        $winOpensslCnf = dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'openssl.cnf';
        if (is_file($winOpensslCnf)) {
            $configArgs['config'] = $winOpensslCnf;
        }

        $privateKey = openssl_pkey_new($configArgs);
        $this->assertNotFalse($privateKey);
        $details = openssl_pkey_get_details($privateKey);
        $teamDomain = 'https://momentum-test.cloudflareaccess.com';
        $aud = 'test-aud-123';

        config()->set('services.cloudflare_access.enabled', true);
        config()->set('services.cloudflare_access.team_domain', $teamDomain);
        config()->set('services.cloudflare_access.aud', $aud);

        // Missing header returns 401
        $this->get('/today')->assertStatus(401);

        Http::fake([
            "{$teamDomain}/cdn-cgi/access/certs" => Http::response([
                'keys' => [
                    [
                        'kid' => 'key-1',
                        'kty' => 'RSA',
                        'n' => $this->base64UrlEncode($details['rsa']['n']),
                        'e' => $this->base64UrlEncode($details['rsa']['e']),
                    ],
                ],
            ], 200),
        ]);

        $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'kid' => 'key-1'], JSON_THROW_ON_ERROR));
        $payload = $this->base64UrlEncode(json_encode([
            'iss' => $teamDomain,
            'aud' => [$aud],
            'email' => 'athlete@example.com',
            'name' => 'Athlete One',
            'exp' => time() + 600,
            'nbf' => time() - 10,
        ], JSON_THROW_ON_ERROR));

        $signature = '';
        openssl_sign("{$header}.{$payload}", $signature, $privateKey, OPENSSL_ALGO_SHA256);
        $jwt = "{$header}.{$payload}.".$this->base64UrlEncode($signature);

        // Token missing exp claim must be rejected
        $payloadWithoutExp = $this->base64UrlEncode(json_encode([
            'iss' => $teamDomain,
            'aud' => [$aud],
            'email' => 'athlete@example.com',
            'nbf' => time() - 10,
        ], JSON_THROW_ON_ERROR));
        $sigNoExp = '';
        openssl_sign("{$header}.{$payloadWithoutExp}", $sigNoExp, $privateKey, OPENSSL_ALGO_SHA256);
        $jwtWithoutExp = "{$header}.{$payloadWithoutExp}.".$this->base64UrlEncode($sigNoExp);
        $this->withHeader('Cf-Access-Jwt-Assertion', $jwtWithoutExp)->get('/today')->assertStatus(401);

        $response = $this->withHeader('Cf-Access-Jwt-Assertion', $jwt)->get('/today');
        $response->assertStatus(200);

        $this->assertDatabaseHas('users', ['email' => 'athlete@example.com']);
        $this->assertAuthenticatedAs(User::where('email', 'athlete@example.com')->first());
    }
}
