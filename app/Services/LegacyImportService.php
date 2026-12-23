<?php

namespace App\Services;

use App\Models\Exercise;
use App\Models\User;
use App\Models\WorkoutLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LegacyImportService
{
    private const REQUIRED_HEADERS = ['date', 'exercise_name', 'side', 'set_log'];

    public function __construct(
        private readonly XlsxReader $xlsxReader,
        private readonly PersonalBestService $pbService,
    ) {
    }

    /**
     * Read all sheets from a spreadsheet file and list available sheet names.
     *
     * @return array{sheets: list<string>, default_sheet: string, rows_by_sheet: array<string, list<list<string>>>}
     */
    public function readWorkbook(string $path, ?string $extension = null): array
    {
        $rowsBySheet = $this->xlsxReader->readFile($path, $extension);
        $sheetNames = array_keys($rowsBySheet);

        if ($sheetNames === []) {
            throw new RuntimeException('The uploaded spreadsheet does not contain any sheets.');
        }

        // Prefer "Sessions" if present and valid, otherwise first sheet with valid headers
        $defaultSheet = $sheetNames[0];
        if (isset($rowsBySheet['Sessions']) && $this->findHeaderRowIndex($rowsBySheet['Sessions']) !== null) {
            $defaultSheet = 'Sessions';
        } else {
            foreach ($sheetNames as $name) {
                if ($this->findHeaderRowIndex($rowsBySheet[$name]) !== null) {
                    $defaultSheet = $name;
                    break;
                }
            }
        }

        return [
            'sheets' => $sheetNames,
            'default_sheet' => $defaultSheet,
            'rows_by_sheet' => $rowsBySheet,
        ];
    }

    /**
     * Analyze a specific sheet for a target user and build a preview + suggested exercise mappings.
     *
     * @param  list<list<string>>  $rows
     * @return array<string, mixed>
     */
    public function analyzeSheet(User $targetUser, array $rows): array
    {
        $parsed = $this->parseSheetRows($rows);
        $existingExercises = Exercise::query()
            ->where('user_id', $targetUser->id)
            ->orderBy('name')
            ->get();

        $exactMap = $existingExercises->keyBy(fn (Exercise $e) => mb_strtolower(trim($e->name)));
        $normalizedMap = $existingExercises->keyBy(fn (Exercise $e) => $this->normalizeExerciseName($e->name));

        $existingDupKeys = $this->loadExistingDuplicateKeys($targetUser);

        $exerciseGroups = [];
        $duplicateCount = 0;

        foreach ($parsed['sets'] as $set) {
            $legacyName = $set['legacy_exercise_name'];
            if (! isset($exerciseGroups[$legacyName])) {
                $exerciseGroups[$legacyName] = [
                    'legacy_name' => $legacyName,
                    'set_count' => 0,
                    'dates' => [],
                    'sides' => [],
                    'timed_sets' => 0,
                    'reps_sets' => 0,
                    'last_weight_kg' => 0.0,
                    'sets' => [],
                ];
            }

            $group = &$exerciseGroups[$legacyName];
            $group['set_count']++;
            $group['dates'][$set['logged_for_date']] = true;
            $group['sides'][$set['side']] = true;
            if ($set['duration_seconds'] !== null) {
                $group['timed_sets']++;
            } else {
                $group['reps_sets']++;
            }
            if ($set['weight_kg'] > 0) {
                $group['last_weight_kg'] = $set['weight_kg'];
            }
            $group['sets'][] = $set;
            unset($group);
        }

        $exerciseSummaries = [];
        foreach ($exerciseGroups as $legacyName => $group) {
            $dates = array_keys($group['dates']);
            sort($dates);

            $sidesSeen = array_keys($group['sides']);
            sort($sidesSeen);

            $inferredLaterality = (in_array('left', $sidesSeen, true) || in_array('right', $sidesSeen, true))
                ? Exercise::LATERALITY_UNILATERAL
                : Exercise::LATERALITY_BILATERAL;

            $inferredType = $group['timed_sets'] > 0
                ? (str_contains(mb_strtolower($legacyName), 'stretch') ? Exercise::TYPE_STRETCH : Exercise::TYPE_TIMED_HOLD)
                : Exercise::TYPE_REPS;

            $exactKey = mb_strtolower(trim($legacyName));
            $normKey = $this->normalizeExerciseName($legacyName);

            /** @var ?Exercise $matched */
            $matched = $exactMap->get($exactKey);
            $matchKind = 'none';

            if ($matched) {
                $matchKind = 'exact';
            } elseif ($normalizedMap->has($normKey)) {
                $matched = $normalizedMap->get($normKey);
                $matchKind = 'fuzzy';
            }

            $groupDuplicates = 0;
            if ($matched) {
                foreach ($group['sets'] as $set) {
                    $dupKey = $this->duplicateKey(
                        $matched->id,
                        $set['logged_for_date'],
                        $set['logged_at']->format('Y-m-d H:i:s'),
                        $set['side'],
                        $set['set_number'],
                    );
                    if (isset($existingDupKeys[$dupKey])) {
                        $groupDuplicates++;
                        $duplicateCount++;
                    }
                }
            }

            $warnings = [];
            if ($matched) {
                if ($matched->laterality !== $inferredLaterality) {
                    $warnings[] = "Laterality mismatch: file has ".implode('/', $sidesSeen)." sets, but '{$matched->name}' is {$matched->laterality}.";
                }
                if ($matched->isTimed() !== ($inferredType !== Exercise::TYPE_REPS)) {
                    $warnings[] = "Type mismatch: file has ".($inferredType === Exercise::TYPE_REPS ? 'reps' : 'timed')." sets, but '{$matched->name}' is {$matched->type}.";
                }
            }

            $suggestedCleanName = $this->cleanSuggestedName($legacyName);

            $exerciseSummaries[] = [
                'legacy_name' => $legacyName,
                'set_count' => $group['set_count'],
                'duplicate_count' => $groupDuplicates,
                'session_count' => count($dates),
                'first_date' => $dates[0] ?? null,
                'last_date' => $dates !== [] ? $dates[count($dates) - 1] : null,
                'sides_seen' => $sidesSeen,
                'inferred_type' => $inferredType,
                'inferred_laterality' => $inferredLaterality,
                'default_weight_kg' => $group['last_weight_kg'],
                'match_kind' => $matchKind,
                'suggested_action' => $matched ? 'map' : 'create',
                'suggested_exercise_id' => $matched?->id,
                'suggested_new_name' => $suggestedCleanName,
                'warnings' => $warnings,
            ];
        }

        usort($exerciseSummaries, fn ($a, $b) => strcasecmp($a['legacy_name'], $b['legacy_name']));

        $allDates = array_values(array_unique(array_map(fn ($s) => $s['logged_for_date'], $parsed['sets'])));
        sort($allDates);

        return [
            'stats' => [
                'total_rows' => $parsed['total_rows'],
                'empty_rows_skipped' => $parsed['empty_rows_skipped'],
                'zero_sets_skipped' => $parsed['zero_sets_skipped'],
                'total_sets' => count($parsed['sets']),
                'estimated_duplicates' => $duplicateCount,
                'estimated_new_sets' => max(0, count($parsed['sets']) - $duplicateCount),
                'distinct_exercises' => count($exerciseSummaries),
                'first_date' => $allDates[0] ?? null,
                'last_date' => $allDates !== [] ? $allDates[count($allDates) - 1] : null,
            ],
            'exercises' => $exerciseSummaries,
            'warnings' => $parsed['warnings'],
        ];
    }

    /**
     * Execute the legacy import inside a transaction with explicit exercise mappings.
     *
     * @param  list<list<string>>  $rows
     * @param  array<string, array<string, mixed>>  $mappingsByLegacyName
     * @return array<string, int>
     */
    public function executeImport(User $targetUser, array $rows, array $mappingsByLegacyName): array
    {
        $parsed = $this->parseSheetRows($rows);

        $stats = [
            'exercises_created' => 0,
            'exercises_mapped' => 0,
            'exercises_skipped' => 0,
            'logs_imported' => 0,
            'logs_skipped' => 0,
            'zero_sets_skipped' => $parsed['zero_sets_skipped'],
            'empty_rows_skipped' => $parsed['empty_rows_skipped'],
        ];

        DB::transaction(function () use ($targetUser, $parsed, $mappingsByLegacyName, &$stats) {
            $userExercises = Exercise::query()
                ->where('user_id', $targetUser->id)
                ->get()
                ->keyBy('id');

            $userExercisesByLowerName = $userExercises->keyBy(fn (Exercise $e) => mb_strtolower(trim($e->name)));

            /** @var array<string, ?Exercise> $resolvedExercises */
            $resolvedExercises = [];

            foreach ($mappingsByLegacyName as $legacyName => $config) {
                $action = (string) ($config['action'] ?? 'skip');

                if ($action === 'skip') {
                    $resolvedExercises[$legacyName] = null;
                    $stats['exercises_skipped']++;

                    continue;
                }

                if ($action === 'map') {
                    $targetId = (int) ($config['target_exercise_id'] ?? 0);
                    $existing = $userExercises->get($targetId);
                    if (! $existing) {
                        throw new RuntimeException("Mapped exercise ID {$targetId} does not belong to the target user.");
                    }
                    $resolvedExercises[$legacyName] = $existing;
                    $stats['exercises_mapped']++;

                    continue;
                }

                // action === 'create'
                $newName = trim((string) ($config['new_name'] ?? $legacyName));
                if ($newName === '') {
                    $newName = $legacyName;
                }
                $lowerKey = mb_strtolower($newName);

                // If another mapping in this same import already created it (or it already exists), reuse it
                if ($userExercisesByLowerName->has($lowerKey)) {
                    $resolvedExercises[$legacyName] = $userExercisesByLowerName->get($lowerKey);
                    $stats['exercises_mapped']++;

                    continue;
                }

                $type = in_array($config['new_type'] ?? '', [
                    Exercise::TYPE_REPS,
                    Exercise::TYPE_TIMED_HOLD,
                    Exercise::TYPE_STRETCH,
                ], true) ? $config['new_type'] : Exercise::TYPE_REPS;

                $laterality = ($config['new_laterality'] ?? '') === Exercise::LATERALITY_UNILATERAL
                    ? Exercise::LATERALITY_UNILATERAL
                    : Exercise::LATERALITY_BILATERAL;

                $created = Exercise::create([
                    'user_id' => $targetUser->id,
                    'name' => $newName,
                    'type' => $type,
                    'laterality' => $laterality,
                    'default_weight_kg' => max(0.0, (float) ($config['default_weight_kg'] ?? 0)),
                    'is_archived' => (bool) ($config['new_is_archived'] ?? false),
                ]);

                $userExercises->put($created->id, $created);
                $userExercisesByLowerName->put($lowerKey, $created);
                $resolvedExercises[$legacyName] = $created;
                $stats['exercises_created']++;
            }

            $existingDupKeys = $this->loadExistingDuplicateKeys($targetUser);

            foreach ($parsed['sets'] as $set) {
                $legacyName = $set['legacy_exercise_name'];
                $exercise = $resolvedExercises[$legacyName] ?? null;

                if (! $exercise) {
                    $stats['logs_skipped']++;

                    continue;
                }

                $side = $set['side'];
                if ($exercise->isUnilateral() && $side === WorkoutLog::SIDE_BOTH) {
                    $side = WorkoutLog::SIDE_LEFT;
                } elseif (! $exercise->isUnilateral() && $side !== WorkoutLog::SIDE_BOTH) {
                    $side = WorkoutLog::SIDE_BOTH;
                }

                $dupKey = $this->duplicateKey(
                    $exercise->id,
                    $set['logged_for_date'],
                    $set['logged_at']->format('Y-m-d H:i:s'),
                    $side,
                    $set['set_number'],
                );

                if (isset($existingDupKeys[$dupKey])) {
                    $stats['logs_skipped']++;

                    continue;
                }

                WorkoutLog::create([
                    'user_id' => $targetUser->id,
                    'exercise_id' => $exercise->id,
                    'program_item_id' => null,
                    'logged_for_date' => $set['logged_for_date'],
                    'logged_at' => $set['logged_at'],
                    'side' => $side,
                    'set_number' => $set['set_number'],
                    'reps' => $set['reps'],
                    'duration_seconds' => $set['duration_seconds'],
                    'weight_kg' => $set['weight_kg'],
                    'is_pb' => false,
                    'notes' => $set['notes'],
                ]);

                $existingDupKeys[$dupKey] = true;
                $stats['logs_imported']++;
            }

            $this->pbService->recomputeUserPbs($targetUser);
        });

        return $stats;
    }

    /**
     * Parse raw sheet rows into normalized individual sets.
     *
     * @param  list<list<string>>  $rows
     * @return array{
     *     total_rows: int,
     *     empty_rows_skipped: int,
     *     zero_sets_skipped: int,
     *     sets: list<array{
     *         legacy_exercise_name: string,
     *         logged_for_date: string,
     *         logged_at: Carbon,
     *         side: string,
     *         set_number: int,
     *         reps: ?int,
     *         duration_seconds: ?int,
     *         weight_kg: float,
     *         notes: ?string
     *     }>,
     *     warnings: list<string>
     * }
     */
    private function parseSheetRows(array $rows): array
    {
        $headerRowIdx = $this->findHeaderRowIndex($rows);
        if ($headerRowIdx === null) {
            throw new RuntimeException(
                'Could not locate required legacy headers (date, exercise_name, side, set_log) in the selected sheet.'
            );
        }

        $headerCols = [];
        foreach ($rows[$headerRowIdx] as $colIdx => $label) {
            $normalized = mb_strtolower(trim($label));
            if ($normalized !== '') {
                $headerCols[$normalized] = $colIdx;
            }
        }

        $totalRows = 0;
        $emptyRowsSkipped = 0;
        $zeroSetsSkipped = 0;
        $sets = [];
        $warnings = [];

        $count = count($rows);
        for ($i = $headerRowIdx + 1; $i < $count; $i++) {
            $row = $rows[$i];
            $rawDate = trim((string) ($row[$headerCols['date']] ?? ''));
            $exerciseName = trim((string) ($row[$headerCols['exercise_name']] ?? ''));

            if ($rawDate === '' && $exerciseName === '') {
                continue;
            }

            $totalRows++;

            if ($rawDate === '' || $exerciseName === '') {
                $emptyRowsSkipped++;

                continue;
            }

            $rawSetLog = trim((string) ($row[$headerCols['set_log']] ?? ''));
            $decodedSets = $this->decodeSetLog($rawSetLog);

            if ($decodedSets === []) {
                $emptyRowsSkipped++;

                continue;
            }

            $loggedDate = $this->parseDateString($rawDate);
            if ($loggedDate === null) {
                $warnings[] = "Row ".($i + 1).": Could not parse date '{$rawDate}'.";
                $emptyRowsSkipped++;

                continue;
            }

            $rawUpdatedAt = isset($headerCols['updated_at']) ? trim((string) ($row[$headerCols['updated_at']] ?? '')) : '';
            $loggedAt = $this->parseTimestamp($rawUpdatedAt, $loggedDate);

            $rawSide = mb_strtolower(trim((string) ($row[$headerCols['side']] ?? 'both')));
            $side = in_array($rawSide, [WorkoutLog::SIDE_BOTH, WorkoutLog::SIDE_LEFT, WorkoutLog::SIDE_RIGHT], true)
                ? $rawSide
                : WorkoutLog::SIDE_BOTH;

            $rawWeight = isset($headerCols['weight']) ? trim((string) ($row[$headerCols['weight']] ?? '')) : '';
            $weightKg = is_numeric($rawWeight) ? max(0.0, (float) $rawWeight) : 0.0;

            $rawNotes = isset($headerCols['notes']) ? trim((string) ($row[$headerCols['notes']] ?? '')) : '';
            $notes = $rawNotes !== '' ? $rawNotes : null;

            $setNumber = 0;
            foreach ($decodedSets as $entry) {
                $parsedMetric = $this->parseSetEntry((string) $entry);
                if ($parsedMetric === null) {
                    $zeroSetsSkipped++;

                    continue;
                }

                $setNumber++;
                $sets[] = [
                    'legacy_exercise_name' => $exerciseName,
                    'logged_for_date' => $loggedDate,
                    'logged_at' => $loggedAt,
                    'side' => $side,
                    'set_number' => $setNumber,
                    'reps' => $parsedMetric['reps'],
                    'duration_seconds' => $parsedMetric['duration_seconds'],
                    'weight_kg' => $weightKg,
                    'notes' => $notes,
                ];
            }
        }

        if ($zeroSetsSkipped > 0) {
            $warnings[] = "Skipped {$zeroSetsSkipped} zero-value set ".($zeroSetsSkipped === 1 ? 'entry' : 'entries')." (e.g. \"0:00\" or \"0\").";
        }

        return [
            'total_rows' => $totalRows,
            'empty_rows_skipped' => $emptyRowsSkipped,
            'zero_sets_skipped' => $zeroSetsSkipped,
            'sets' => $sets,
            'warnings' => $warnings,
        ];
    }

    /**
     * Find the row index containing all required headers within the first 10 rows.
     *
     * @param  list<list<string>>  $rows
     */
    private function findHeaderRowIndex(array $rows): ?int
    {
        $limit = min(10, count($rows));
        for ($i = 0; $i < $limit; $i++) {
            $normalized = array_map(fn ($cell) => mb_strtolower(trim($cell)), $rows[$i]);
            $hasAll = true;
            foreach (self::REQUIRED_HEADERS as $required) {
                if (! in_array($required, $normalized, true)) {
                    $hasAll = false;
                    break;
                }
            }
            if ($hasAll) {
                return $i;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function decodeSetLog(string $raw): array
    {
        if ($raw === '' || $raw === '[]') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return array_values(array_map(fn ($v) => trim((string) $v), $decoded));
        }

        return [];
    }

    /**
     * Parse a single set_log item like "10" (reps) or "1:05" (duration).
     * Returns null for zero or invalid values.
     *
     * @return ?array{reps: ?int, duration_seconds: ?int}
     */
    private function parseSetEntry(string $entry): ?array
    {
        $trimmed = trim($entry);
        if ($trimmed === '') {
            return null;
        }

        // Timed format: M:SS or H:MM:SS
        if (preg_match('/^(\d+):(\d{1,2})(?::(\d{1,2}))?$/', $trimmed, $matches)) {
            if (isset($matches[3]) && $matches[3] !== '') {
                $seconds = ((int) $matches[1] * 3600) + ((int) $matches[2] * 60) + (int) $matches[3];
            } else {
                $seconds = ((int) $matches[1] * 60) + (int) $matches[2];
            }

            if ($seconds <= 0) {
                return null;
            }

            return ['reps' => null, 'duration_seconds' => $seconds];
        }

        // Numeric reps
        if (is_numeric($trimmed)) {
            $reps = (int) round((float) $trimmed);
            if ($reps <= 0) {
                return null;
            }

            return ['reps' => $reps, 'duration_seconds' => null];
        }

        return null;
    }

    private function parseDateString(string $raw): ?string
    {
        if (is_numeric($raw) && (float) $raw > 20000) {
            return XlsxReader::excelSerialToCarbon((float) $raw)->format('Y-m-d');
        }

        try {
            return Carbon::parse($raw)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    private function parseTimestamp(string $rawUpdatedAt, string $fallbackDate): Carbon
    {
        if ($rawUpdatedAt !== '') {
            if (is_numeric($rawUpdatedAt) && (float) $rawUpdatedAt > 20000) {
                return XlsxReader::excelSerialToCarbon((float) $rawUpdatedAt);
            }
            try {
                return Carbon::parse($rawUpdatedAt);
            } catch (\Throwable) {
                // Fall through to midday fallback
            }
        }

        return Carbon::parse($fallbackDate.' 12:00:00');
    }

    /**
     * Normalize an exercise name for fuzzy matching (strips punctuation, hyphens, trailing (Left)/(Right), and plural s).
     */
    private function normalizeExerciseName(string $name): string
    {
        $clean = mb_strtolower(trim($name));
        $clean = preg_replace('/\s*\((left|right)\)\s*$/i', '', $clean) ?? $clean;
        $clean = preg_replace('/[^a-z0-9]+/i', ' ', $clean) ?? $clean;
        $clean = trim($clean);
        if (str_ends_with($clean, 's') && strlen($clean) > 3) {
            $clean = substr($clean, 0, -1);
        }

        return $clean;
    }

    /**
     * Strip legacy "(Left)" / "(Right)" suffix when suggesting a clean name for a new unilateral exercise.
     */
    private function cleanSuggestedName(string $name): string
    {
        $cleaned = preg_replace('/\s*\((left|right)\)\s*$/i', '', trim($name)) ?? trim($name);

        return trim($cleaned) !== '' ? trim($cleaned) : trim($name);
    }

    /**
     * @return array<string, true>
     */
    private function loadExistingDuplicateKeys(User $user): array
    {
        $keys = [];
        $logs = WorkoutLog::query()
            ->where('user_id', $user->id)
            ->get(['exercise_id', 'logged_for_date', 'logged_at', 'side', 'set_number']);

        foreach ($logs as $log) {
            $key = $this->duplicateKey(
                $log->exercise_id,
                $log->logged_for_date->format('Y-m-d'),
                $log->logged_at->format('Y-m-d H:i:s'),
                $log->side,
                $log->set_number,
            );
            $keys[$key] = true;
        }

        return $keys;
    }

    private function duplicateKey(
        int $exerciseId,
        string $loggedDate,
        string $loggedAt,
        string $side,
        int $setNumber,
    ): string {
        return "{$exerciseId}|{$loggedDate}|{$loggedAt}|{$side}|{$setNumber}";
    }
}
