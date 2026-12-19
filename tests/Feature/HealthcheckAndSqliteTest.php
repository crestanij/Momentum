<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HealthcheckAndSqliteTest extends TestCase
{
    use RefreshDatabase;

    public function test_up_healthcheck_returns_200_even_when_cloudflare_access_is_enabled(): void
    {
        config()->set('services.cloudflare_access.enabled', true);

        $this->get('/up')->assertStatus(200);
    }

    public function test_authenticated_pages_send_private_no_store_headers_for_edge_safety(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/today');
        $response->assertStatus(200);
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('X-Inertia', (string) $response->headers->get('Vary'));
    }

    public function test_file_sqlite_connection_enforces_wal_mode_and_foreign_keys(): void
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'momentum_wal_');
        @unlink($tmpFile);
        $sqlitePath = $tmpFile.'.sqlite';
        touch($sqlitePath);

        try {
            config()->set('database.connections.sqlite_wal_test', [
                'driver' => 'sqlite',
                'database' => $sqlitePath,
                'prefix' => '',
                'foreign_key_constraints' => true,
                'busy_timeout' => 5000,
                'journal_mode' => 'WAL',
                'synchronous' => 'NORMAL',
            ]);

            $conn = DB::connection('sqlite_wal_test');
            $journalMode = strtolower((string) ($conn->selectOne('PRAGMA journal_mode')->journal_mode ?? ''));
            $foreignKeys = (int) ($conn->selectOne('PRAGMA foreign_keys')->foreign_keys ?? 0);

            $this->assertSame('wal', $journalMode);
            $this->assertSame(1, $foreignKeys);
        } finally {
            DB::purge('sqlite_wal_test');
            @unlink($sqlitePath);
            @unlink($sqlitePath.'-wal');
            @unlink($sqlitePath.'-shm');
        }
    }
}
