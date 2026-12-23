<?php

namespace Tests\Feature\Admin;

use App\Models\Exercise;
use App\Models\User;
use App\Models\WorkoutLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;
use ZipArchive;

class LegacyImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_and_guests_cannot_access_legacy_import_routes(): void
    {
        $user = User::factory()->create();

        $this->get('/admin/legacy-import')->assertRedirect('/login');
        $this->actingAs($user)->get('/admin/legacy-import')->assertForbidden();
        $this->actingAs($user)->postJson('/admin/legacy-import/upload')->assertForbidden();
        $this->actingAs($user)->postJson('/admin/legacy-import/preview')->assertForbidden();
        $this->actingAs($user)->postJson('/admin/legacy-import/execute')->assertForbidden();
    }

    public function test_admin_can_view_legacy_import_page(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin/legacy-import')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin/LegacyImport')
                ->has('users', 1)
            );
    }

    public function test_admin_can_upload_preview_switch_sheets_and_execute_xlsx_import_idempotently(): void
    {
        $admin = User::factory()->admin()->create();
        $targetUser = User::factory()->create(['name' => 'Jeremy']);

        // Existing exercises in v2 to test both exact and fuzzy smart-matching
        $pushUp = Exercise::create([
            'user_id' => $targetUser->id,
            'name' => 'Push Up',
            'type' => Exercise::TYPE_REPS,
            'laterality' => Exercise::LATERALITY_BILATERAL,
            'default_weight_kg' => 0,
        ]);

        $calfRaise = Exercise::create([
            'user_id' => $targetUser->id,
            'name' => 'Single Leg Calf Raise',
            'type' => Exercise::TYPE_REPS,
            'laterality' => Exercise::LATERALITY_UNILATERAL,
            'default_weight_kg' => 14.5,
        ]);

        $xlsxPath = $this->createSampleLegacyXlsx();
        $xlsxPath2 = null;

        try {
            $upload = new UploadedFile(
                $xlsxPath,
                'momentum-legacy-export.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true,
            );

            $uploadRes = $this->actingAs($admin)->post('/admin/legacy-import/upload', [
                'file' => $upload,
                'target_user_id' => $targetUser->id,
            ]);

            $uploadRes->assertOk();
            $data = $uploadRes->json();

            $this->assertSame(['Sessions', 'Sheet1'], $data['sheets']);
            $this->assertSame('Sessions', $data['selected_sheet']);
            $this->assertNotEmpty($data['token']);

            // Sessions sheet has 8 data rows:
            // - Push-up (both): ["10","15"] => 2 sets
            // - Plank (both): ["1:05","2:07"] => 2 sets
            // - Wall Sit (both): ["0:00","1:03"] => 1 valid set, 1 zero set skipped
            // - Single Leg Calf Raise (Left) left: ["30","30"] @ 14.5 => 2 sets
            // - Single Leg Calf Raise (Left) right: ["30","35"] @ 14.5 => 2 sets
            // - Hip Flexor Stretch left: ["0:30"] => 1 set
            // - Sit Up (both): sets=0, [] => skipped empty row
            // - Tibialis Raise (left): sets=0, [] => skipped empty row
            // Total valid sets = 10
            $this->assertSame(8, $data['analysis']['stats']['total_rows']);
            $this->assertSame(2, $data['analysis']['stats']['empty_rows_skipped']);
            $this->assertSame(1, $data['analysis']['stats']['zero_sets_skipped']);
            $this->assertSame(10, $data['analysis']['stats']['total_sets']);
            $this->assertSame(5, $data['analysis']['stats']['distinct_exercises']);

            $exercisesByName = collect($data['analysis']['exercises'])->keyBy('legacy_name');

            // Fuzzy match: Push-up -> Push Up
            $this->assertSame('fuzzy', $exercisesByName['Push-up']['match_kind']);
            $this->assertSame('map', $exercisesByName['Push-up']['suggested_action']);
            $this->assertSame($pushUp->id, $exercisesByName['Push-up']['suggested_exercise_id']);

            // Fuzzy match: Single Leg Calf Raise (Left) -> Single Leg Calf Raise
            $this->assertSame('fuzzy', $exercisesByName['Single Leg Calf Raise (Left)']['match_kind']);
            $this->assertSame($calfRaise->id, $exercisesByName['Single Leg Calf Raise (Left)']['suggested_exercise_id']);
            $this->assertSame('unilateral', $exercisesByName['Single Leg Calf Raise (Left)']['inferred_laterality']);

            // Inferred types for new exercises
            $this->assertSame('timed_hold', $exercisesByName['Plank']['inferred_type']);
            $this->assertSame('timed_hold', $exercisesByName['Wall Sit']['inferred_type']);
            $this->assertSame('stretch', $exercisesByName['Hip Flexor Stretch']['inferred_type']);
            $this->assertSame('unilateral', $exercisesByName['Hip Flexor Stretch']['inferred_laterality']);

            // Preview switching to Sheet1
            $previewRes = $this->actingAs($admin)->postJson('/admin/legacy-import/preview', [
                'token' => $data['token'],
                'target_user_id' => $targetUser->id,
                'sheet' => 'Sheet1',
            ]);
            $previewRes->assertOk();
            $this->assertSame('Sheet1', $previewRes->json('selected_sheet'));
            $this->assertSame(2, $previewRes->json('analysis.stats.total_sets'));

            // Execute import on Sessions sheet
            $mappings = [
                [
                    'legacy_name' => 'Push-up',
                    'action' => 'map',
                    'target_exercise_id' => $pushUp->id,
                ],
                [
                    'legacy_name' => 'Single Leg Calf Raise (Left)',
                    'action' => 'map',
                    'target_exercise_id' => $calfRaise->id,
                ],
                [
                    'legacy_name' => 'Plank',
                    'action' => 'create',
                    'new_name' => 'Plank',
                    'new_type' => 'timed_hold',
                    'new_laterality' => 'bilateral',
                    'new_is_archived' => false,
                ],
                [
                    'legacy_name' => 'Hip Flexor Stretch',
                    'action' => 'create',
                    'new_name' => 'Hip Flexor Stretch',
                    'new_type' => 'stretch',
                    'new_laterality' => 'unilateral',
                    'new_is_archived' => true,
                ],
                [
                    'legacy_name' => 'Wall Sit',
                    'action' => 'skip',
                ],
            ];

            $execRes = $this->actingAs($admin)->postJson('/admin/legacy-import/execute', [
                'token' => $data['token'],
                'sheet' => 'Sessions',
                'target_user_id' => $targetUser->id,
                'mappings' => $mappings,
            ]);

            $execRes->assertOk();
            $summary = $execRes->json('summary');

            // 10 valid sets - 1 skipped Wall Sit set = 9 imported
            $this->assertSame(9, $summary['logs_imported']);
            $this->assertSame(1, $summary['logs_skipped']);
            $this->assertSame(2, $summary['exercises_created']);
            $this->assertSame(2, $summary['exercises_mapped']);
            $this->assertSame(1, $summary['exercises_skipped']);

            $this->assertSame(9, WorkoutLog::where('user_id', $targetUser->id)->count());

            // Verify Plank duration parsing & PB recomputation (1:05 = 65s, 2:07 = 127s — both chronological PBs)
            $plank = Exercise::where('user_id', $targetUser->id)->where('name', 'Plank')->firstOrFail();
            $plankLogs = WorkoutLog::where('exercise_id', $plank->id)->orderBy('set_number')->get();
            $this->assertCount(2, $plankLogs);
            $this->assertSame(65, $plankLogs[0]->duration_seconds);
            $this->assertNull($plankLogs[0]->reps);
            $this->assertTrue($plankLogs[0]->is_pb);
            $this->assertSame(127, $plankLogs[1]->duration_seconds);
            $this->assertTrue($plankLogs[1]->is_pb);

            // Verify archived flag on Hip Flexor Stretch
            $stretch = Exercise::where('user_id', $targetUser->id)->where('name', 'Hip Flexor Stretch')->firstOrFail();
            $this->assertTrue($stretch->is_archived);
            $this->assertSame(Exercise::TYPE_STRETCH, $stretch->type);

            // Verify idempotency: re-uploading & re-executing skips all 9 already-imported sets
            $xlsxPath2 = $this->createSampleLegacyXlsx();
            $upload2 = new UploadedFile(
                $xlsxPath2,
                'momentum-legacy-export.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true,
            );
            $reuploadRes = $this->actingAs($admin)->post('/admin/legacy-import/upload', [
                'file' => $upload2,
                'target_user_id' => $targetUser->id,
            ]);
            $reuploadRes->assertOk();
            $this->assertSame(9, $reuploadRes->json('analysis.stats.estimated_duplicates'));

            $reexecRes = $this->actingAs($admin)->postJson('/admin/legacy-import/execute', [
                'token' => $reuploadRes->json('token'),
                'sheet' => 'Sessions',
                'target_user_id' => $targetUser->id,
                'mappings' => $mappings,
            ]);
            $reexecRes->assertOk();
            $this->assertSame(0, $reexecRes->json('summary.logs_imported'));
            $this->assertSame(10, $reexecRes->json('summary.logs_skipped'));
            $this->assertSame(9, WorkoutLog::where('user_id', $targetUser->id)->count());
        } finally {
            @unlink($xlsxPath);
            if ($xlsxPath2) {
                @unlink($xlsxPath2);
            }
        }
    }

    /**
     * Build a genuine minimal .xlsx archive matching the legacy Momentum workbook format.
     */
    private function createSampleLegacyXlsx(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'legacy_xlsx_').'.xlsx';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $zip->addFromString('[Content_Types].xml', <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
</Types>
XML);

        $zip->addFromString('_rels/.rels', <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>
XML);

        $zip->addFromString('xl/workbook.xml', <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets>
    <sheet name="Sessions" sheetId="1" r:id="rId1"/>
    <sheet name="Sheet1" sheetId="2" r:id="rId2"/>
  </sheets>
</workbook>
XML);

        $zip->addFromString('xl/_rels/workbook.xml.rels', <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>
</Relationships>
XML);

        $sessionsRows = [
            ['Momentum Export'],
            ['date', 'exercise_name', 'side', 'sets', 'set_log', 'weight', 'notes', 'updated_at'],
            ['2026-06-05', 'Push-up', 'both', '2', '["10","15"]', '', '', '2026-06-05 13:05:39'],
            ['2026-06-09', 'Plank', 'both', '2', '["1:05","2:07"]', '', '', '2026-06-09 13:16:31'],
            ['2026-08-04', 'Wall Sit', 'both', '2', '["0:00","1:03"]', '', '', '2026-08-03 13:32:26'],
            ['2026-06-13', 'Single Leg Calf Raise (Left)', 'left', '2', '["30","30"]', '14.5', '', '2026-06-13 10:45:48'],
            ['2026-06-13', 'Single Leg Calf Raise (Left)', 'right', '2', '["30","35"]', '14.5', '', '2026-06-13 10:45:48'],
            ['2026-07-11', 'Hip Flexor Stretch', 'left', '1', '["0:30"]', '', 'Felt tight', '2026-07-11 11:46:20'],
            ['2026-06-13', 'Sit Up', 'both', '0', '[]', '', '', '2026-06-13 10:45:48'],
            ['2026-06-13', 'Tibialis Raise', 'left', '0', '[]', '8.0', '', '2026-06-13 10:45:48'],
        ];

        $sheet1Rows = [
            ['date', 'exercise_name', 'side', 'sets', 'set_log', 'weight', 'notes', 'updated_at'],
            ['2026-06-05', 'Push Up', 'both', '2', '["10","15"]', '', '', '2026-06-05 13:05:39'],
        ];

        $zip->addFromString('xl/worksheets/sheet1.xml', $this->buildWorksheetXml($sessionsRows));
        $zip->addFromString('xl/worksheets/sheet2.xml', $this->buildWorksheetXml($sheet1Rows));
        $zip->close();

        return $path;
    }

    /**
     * @param  list<list<string>>  $rows
     */
    private function buildWorksheetXml(array $rows): string
    {
        $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
        $xml = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';

        foreach ($rows as $rowIndex => $cells) {
            $rowNum = $rowIndex + 1;
            $xml .= "<row r=\"{$rowNum}\">";
            foreach ($cells as $colIndex => $value) {
                if ($value === '') {
                    continue;
                }
                $ref = $cols[$colIndex].$rowNum;
                $escaped = htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $xml .= "<c r=\"{$ref}\" t=\"inlineStr\"><is><t>{$escaped}</t></is></c>";
            }
            $xml .= '</row>';
        }

        $xml .= '</sheetData></worksheet>';

        return $xml;
    }
}
