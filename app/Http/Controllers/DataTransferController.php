<?php

namespace App\Http\Controllers;

use App\Services\DataTransferService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DataTransferController extends Controller
{
    public function exportJson(Request $request, DataTransferService $service): StreamedResponse
    {
        $payload = $service->exportJson($request->user());
        $filename = 'momentum-backup-'.now()->format('Y-m-d').'.json';

        return response()->streamDownload(function () use ($payload) {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }, $filename, ['Content-Type' => 'application/json']);
    }

    public function exportCsv(Request $request, DataTransferService $service): StreamedResponse
    {
        $csv = $service->exportCsv($request->user());
        $filename = 'momentum-logs-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($csv) {
            echo $csv;
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function previewImport(Request $request, DataTransferService $service): JsonResponse
    {
        $payload = $this->extractPayloadFromUpload($request, $service);

        return response()->json([
            'summary' => $service->importJson($request->user(), $payload, dryRun: true),
        ]);
    }

    public function import(Request $request, DataTransferService $service): RedirectResponse
    {
        $payload = $this->extractPayloadFromUpload($request, $service);
        $summary = $service->importJson($request->user(), $payload, dryRun: false);

        return back()->with(
            'status',
            "Imported {$summary['logs_imported']} sets, {$summary['exercises_created']} exercises, {$summary['programs_created']} programmes ({$summary['logs_skipped']} duplicates skipped)."
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function extractPayloadFromUpload(Request $request, DataTransferService $service): array
    {
        $request->validate([
            'file' => ['required', 'file', 'max:10240'],
        ]);

        $file = $request->file('file');
        $content = file_get_contents($file->getRealPath()) ?: '';
        $ext = mb_strtolower($file->getClientOriginalExtension());

        if ($ext === 'csv' || str_contains((string) $file->getMimeType(), 'csv')) {
            return $service->parseCsvToPayload($content);
        }

        $decoded = json_decode($content, true);
        if (! is_array($decoded)) {
            abort(422, 'Invalid JSON backup file.');
        }

        return $decoded;
    }
}
