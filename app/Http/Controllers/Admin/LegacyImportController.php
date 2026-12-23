<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LegacyImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class LegacyImportController extends Controller
{
    public function index(): Response
    {
        $users = User::query()
            ->with(['exercises' => fn ($q) => $q->orderBy('name')])
            ->withCount(['exercises', 'workoutLogs'])
            ->orderBy('name')
            ->get()
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_admin' => (bool) $user->is_admin,
                'exercises_count' => $user->exercises_count,
                'workout_logs_count' => $user->workout_logs_count,
                'exercises' => $user->exercises->map(fn ($ex) => [
                    'id' => $ex->id,
                    'name' => $ex->name,
                    'type' => $ex->type,
                    'laterality' => $ex->laterality,
                    'is_archived' => (bool) $ex->is_archived,
                ])->values()->all(),
            ])
            ->values()
            ->all();

        return Inertia::render('admin/LegacyImport', [
            'users' => $users,
        ]);
    }

    public function upload(Request $request, LegacyImportService $service): JsonResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'max:20480'],
            'target_user_id' => ['required', 'integer', 'exists:users,id'],
            'sheet' => ['nullable', 'string', 'max:120'],
        ]);

        $file = $request->file('file');
        $ext = mb_strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, ['xlsx', 'csv'], true)) {
            return response()->json([
                'message' => 'Please upload an .xlsx or .csv spreadsheet.',
            ], 422);
        }

        $this->purgeStaleUploads();

        $token = (string) Str::uuid();
        $dir = $this->stagingDir();
        File::ensureDirectoryExists($dir);
        $stagedPath = $dir.DIRECTORY_SEPARATOR."{$token}.{$ext}";
        $file->move($dir, "{$token}.{$ext}");

        try {
            $workbook = $service->readWorkbook($stagedPath, $ext);
            $selectedSheet = isset($validated['sheet']) && isset($workbook['rows_by_sheet'][$validated['sheet']])
                ? $validated['sheet']
                : $workbook['default_sheet'];

            $targetUser = User::findOrFail((int) $validated['target_user_id']);
            $analysis = $service->analyzeSheet($targetUser, $workbook['rows_by_sheet'][$selectedSheet]);

            return response()->json([
                'token' => $token,
                'filename' => $file->getClientOriginalName(),
                'sheets' => $workbook['sheets'],
                'selected_sheet' => $selectedSheet,
                'analysis' => $analysis,
            ]);
        } catch (RuntimeException $e) {
            File::delete($stagedPath);

            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function preview(Request $request, LegacyImportService $service): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'uuid'],
            'target_user_id' => ['required', 'integer', 'exists:users,id'],
            'sheet' => ['nullable', 'string', 'max:120'],
        ]);

        $staged = $this->resolveStagedFile($validated['token']);
        if (! $staged) {
            return response()->json([
                'message' => 'Uploaded file session expired. Please upload the spreadsheet again.',
            ], 422);
        }

        try {
            $workbook = $service->readWorkbook($staged['path'], $staged['ext']);
            $selectedSheet = isset($validated['sheet']) && isset($workbook['rows_by_sheet'][$validated['sheet']])
                ? $validated['sheet']
                : $workbook['default_sheet'];

            $targetUser = User::findOrFail((int) $validated['target_user_id']);
            $analysis = $service->analyzeSheet($targetUser, $workbook['rows_by_sheet'][$selectedSheet]);

            return response()->json([
                'token' => $validated['token'],
                'sheets' => $workbook['sheets'],
                'selected_sheet' => $selectedSheet,
                'analysis' => $analysis,
            ]);
        } catch (RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function execute(Request $request, LegacyImportService $service): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'uuid'],
            'sheet' => ['required', 'string', 'max:120'],
            'target_user_id' => ['required', 'integer', 'exists:users,id'],
            'mappings' => ['required', 'array', 'min:1'],
            'mappings.*.legacy_name' => ['required', 'string', 'max:200'],
            'mappings.*.action' => ['required', 'in:map,create,skip'],
            'mappings.*.target_exercise_id' => ['nullable', 'integer'],
            'mappings.*.new_name' => ['nullable', 'string', 'max:120'],
            'mappings.*.new_type' => ['nullable', 'in:reps,timed_hold,stretch'],
            'mappings.*.new_laterality' => ['nullable', 'in:bilateral,unilateral'],
            'mappings.*.new_is_archived' => ['nullable', 'boolean'],
            'mappings.*.default_weight_kg' => ['nullable', 'numeric', 'min:0'],
        ]);

        $staged = $this->resolveStagedFile($validated['token']);
        if (! $staged) {
            return response()->json([
                'message' => 'Uploaded file session expired. Please upload the spreadsheet again.',
            ], 422);
        }

        try {
            $workbook = $service->readWorkbook($staged['path'], $staged['ext']);
            if (! isset($workbook['rows_by_sheet'][$validated['sheet']])) {
                return response()->json([
                    'message' => "Sheet '{$validated['sheet']}' was not found in the workbook.",
                ], 422);
            }

            $targetUser = User::findOrFail((int) $validated['target_user_id']);

            $mappingsByName = [];
            foreach ($validated['mappings'] as $item) {
                $mappingsByName[$item['legacy_name']] = $item;
            }

            $summary = $service->executeImport(
                $targetUser,
                $workbook['rows_by_sheet'][$validated['sheet']],
                $mappingsByName,
            );

            File::delete($staged['path']);

            return response()->json([
                'summary' => $summary,
                'target_user' => [
                    'id' => $targetUser->id,
                    'name' => $targetUser->name,
                    'email' => $targetUser->email,
                ],
            ]);
        } catch (RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    private function stagingDir(): string
    {
        return storage_path('app/private/legacy-imports');
    }

    /**
     * @return ?array{path: string, ext: string}
     */
    private function resolveStagedFile(string $token): ?array
    {
        if (! Str::isUuid($token)) {
            return null;
        }

        $dir = $this->stagingDir();
        foreach (['xlsx', 'csv'] as $ext) {
            $path = $dir.DIRECTORY_SEPARATOR."{$token}.{$ext}";
            if (is_file($path)) {
                return ['path' => $path, 'ext' => $ext];
            }
        }

        return null;
    }

    private function purgeStaleUploads(): void
    {
        $dir = $this->stagingDir();
        if (! is_dir($dir)) {
            return;
        }

        $cutoff = time() - 7200; // 2 hours
        foreach (File::files($dir) as $file) {
            if ($file->getMTime() < $cutoff) {
                File::delete($file->getPathname());
            }
        }
    }
}
