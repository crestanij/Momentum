<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class XlsxReader
{
    private const MAX_COLUMNS = 256;
    /**
     * Read all sheets from an .xlsx or .csv file.
     *
     * @return array<string, list<list<string>>> Map of sheet name => rows (each row is a 0-indexed list of cell strings)
     */
    public function readFile(string $path, ?string $originalExtension = null): array
    {
        $ext = mb_strtolower($originalExtension ?? pathinfo($path, PATHINFO_EXTENSION));

        if ($ext === 'csv') {
            return ['CSV' => $this->readCsv($path)];
        }

        if ($ext === 'xlsx') {
            return $this->readXlsx($path);
        }

        throw new RuntimeException("Unsupported spreadsheet format: .{$ext}. Please upload an .xlsx or .csv file.");
    }

    /**
     * @return list<list<string>>
     */
    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw new RuntimeException('Unable to open uploaded CSV file.');
        }

        $rows = [];
        while (($row = fgetcsv($handle)) !== false) {
            $rows[] = array_map(
                fn ($cell) => $cell === null ? '' : trim((string) $cell),
                $row
            );
        }
        fclose($handle);

        // Strip UTF-8 BOM from first cell if present
        if (isset($rows[0][0])) {
            $rows[0][0] = ltrim($rows[0][0], "\xEF\xBB\xBF");
        }

        return $rows;
    }

    /**
     * Parse an OOXML .xlsx workbook using native ZipArchive + SimpleXML.
     *
     * @return array<string, list<list<string>>>
     */
    private function readXlsx(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Unable to open .xlsx file. Ensure it is a valid Excel workbook.');
        }

        try {
            $sharedStrings = $this->parseSharedStrings($zip);
            $sheetTargets = $this->parseWorkbookSheets($zip);

            if ($sheetTargets === []) {
                throw new RuntimeException('No worksheets found inside the .xlsx workbook.');
            }

            $sheets = [];
            foreach ($sheetTargets as $sheetName => $xmlPath) {
                $sheetXml = $zip->getFromName($xmlPath);
                if ($sheetXml === false) {
                    continue;
                }
                $sheets[$sheetName] = $this->parseSheetRows($sheetXml, $sharedStrings);
            }

            return $sheets;
        } finally {
            $zip->close();
        }
    }

    /**
     * @return list<string>
     */
    private function parseSharedStrings(ZipArchive $zip): array
    {
        $xmlContent = $zip->getFromName('xl/sharedStrings.xml');
        if ($xmlContent === false) {
            return [];
        }

        $xml = $this->loadXml($xmlContent);
        if (! $xml) {
            return [];
        }

        $strings = [];
        foreach ($xml->si as $si) {
            if (isset($si->t)) {
                $strings[] = (string) $si->t;
            } elseif (isset($si->r)) {
                $combined = '';
                foreach ($si->r as $run) {
                    $combined .= (string) ($run->t ?? '');
                }
                $strings[] = $combined;
            } else {
                $strings[] = '';
            }
        }

        return $strings;
    }

    /**
     * Map sheet display names to their internal zip paths (e.g. "Sessions" => "xl/worksheets/sheet1.xml").
     *
     * @return array<string, string>
     */
    private function parseWorkbookSheets(ZipArchive $zip): array
    {
        $workbookContent = $zip->getFromName('xl/workbook.xml');
        $relsContent = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if ($workbookContent === false || $relsContent === false) {
            throw new RuntimeException('Invalid .xlsx workbook: missing workbook metadata.');
        }

        $workbookXml = $this->loadXml($workbookContent);
        $relsXml = $this->loadXml($relsContent);

        if (! $workbookXml || ! $relsXml) {
            throw new RuntimeException('Invalid .xlsx workbook: malformed XML.');
        }

        $relMap = [];
        foreach ($relsXml->Relationship as $rel) {
            $id = (string) ($rel['Id'] ?? '');
            $target = (string) ($rel['Target'] ?? '');
            if ($id !== '' && $target !== '') {
                $normalized = ltrim($target, '/');
                if (! str_starts_with($normalized, 'xl/')) {
                    $normalized = 'xl/'.ltrim($normalized, './');
                }
                $relMap[$id] = $normalized;
            }
        }

        $sheets = [];
        $rNs = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

        if (isset($workbookXml->sheets->sheet)) {
            foreach ($workbookXml->sheets->sheet as $sheet) {
                $name = (string) ($sheet['name'] ?? '');
                $rAttrs = $sheet->attributes($rNs);
                $relId = (string) ($rAttrs['id'] ?? '');

                if ($name !== '' && isset($relMap[$relId])) {
                    $sheets[$name] = $relMap[$relId];
                }
            }
        }

        return $sheets;
    }

    /**
     * @param  list<string>  $sharedStrings
     * @return list<list<string>>
     */
    private function parseSheetRows(string $sheetXml, array $sharedStrings): array
    {
        $xml = $this->loadXml($sheetXml);
        if (! $xml || ! isset($xml->sheetData->row)) {
            return [];
        }

        $rows = [];
        foreach ($xml->sheetData->row as $rowEl) {
            $rowCells = [];
            $maxCol = -1;

            foreach ($rowEl->c as $cell) {
                $ref = (string) ($cell['r'] ?? '');
                $colIndex = $ref !== '' ? $this->columnLettersToIndex($ref) : ($maxCol + 1);
                if ($colIndex >= self::MAX_COLUMNS) {
                    continue;
                }
                $maxCol = max($maxCol, $colIndex);

                $type = (string) ($cell['t'] ?? '');
                $value = '';

                if ($type === 's') {
                    $idx = (int) ($cell->v ?? -1);
                    $value = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    if (isset($cell->is->t)) {
                        $value = (string) $cell->is->t;
                    } elseif (isset($cell->is->r)) {
                        foreach ($cell->is->r as $run) {
                            $value .= (string) ($run->t ?? '');
                        }
                    }
                } elseif ($type === 'b') {
                    $value = ((string) ($cell->v ?? '0')) === '1' ? 'true' : 'false';
                } else {
                    $value = isset($cell->v) ? (string) $cell->v : '';
                }

                $rowCells[$colIndex] = trim($value);
            }

            if ($maxCol < 0) {
                continue;
            }

            $denseRow = [];
            for ($i = 0; $i <= $maxCol; $i++) {
                $denseRow[] = $rowCells[$i] ?? '';
            }
            $rows[] = $denseRow;
        }

        return $rows;
    }

    /**
     * Convert an Excel cell reference (e.g. "C14" or "AA2") to a 0-based column index.
     */
    private function columnLettersToIndex(string $cellRef): int
    {
        $letters = preg_replace('/[^A-Z]/i', '', $cellRef) ?? '';
        $letters = strtoupper($letters);
        $index = 0;

        for ($i = 0, $len = strlen($letters); $i < $len; $i++) {
            $index = ($index * 26) + (ord($letters[$i]) - ord('A') + 1);
        }

        return max(0, $index - 1);
    }

    /**
     * Convert an Excel numeric serial date/datetime (1900 date system) to a Carbon instance.
     */
    public static function excelSerialToCarbon(float $serial): Carbon
    {
        $days = (int) floor($serial);
        $seconds = (int) round(($serial - $days) * 86400);

        // Excel's 1900 leap year bug means day 1 = 1900-01-01, day 61 = 1900-03-01 (epoch 1899-12-30)
        return Carbon::create(1899, 12, 30, 0, 0, 0, 'UTC')
            ->addDays($days)
            ->addSeconds($seconds);
    }

    private function loadXml(string $content): ?SimpleXMLElement
    {
        $previous = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($content, SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $xml instanceof SimpleXMLElement ? $xml : null;
    }
}
