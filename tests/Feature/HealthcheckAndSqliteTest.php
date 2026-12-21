<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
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

    public function test_inertia_page_paths_and_component_casing_match_case_sensitive_filesystems(): void
    {
        $expectedPath = resource_path('js/pages');

        $this->assertSame([$expectedPath], config('inertia.page_paths'));
        $this->assertSame([$expectedPath], config('inertia.testing.page_paths'));

        $directories = [app_path('Http/Controllers'), base_path('routes')];
        $checked = 0;

        foreach ($directories as $directory) {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));
            foreach ($iterator as $file) {
                if (! $file->isFile() || $file->getExtension() !== 'php') {
                    continue;
                }

                $contents = file_get_contents($file->getPathname()) ?: '';
                if (! preg_match_all("/Inertia::render\(\s*'([^']+)'/", $contents, $matches)) {
                    continue;
                }

                foreach ($matches[1] as $component) {
                    $this->assertExactCaseRelativePathExists(
                        $expectedPath,
                        $component.'.vue',
                        "Inertia component [{$component}] referenced in {$file->getFilename()}",
                    );
                    $checked++;
                }
            }
        }

        $this->assertGreaterThan(0, $checked);
    }

    private function assertExactCaseRelativePathExists(string $baseDir, string $relativePath, string $context): void
    {
        $currentDir = $baseDir;
        foreach (explode('/', $relativePath) as $segment) {
            $entries = scandir($currentDir);
            $this->assertIsArray($entries, "{$context}: unreadable directory {$currentDir}");
            $this->assertContains(
                $segment,
                $entries,
                "{$context}: exact-case entry [{$segment}] missing in {$currentDir}",
            );
            $currentDir .= DIRECTORY_SEPARATOR.$segment;
        }
    }
}
