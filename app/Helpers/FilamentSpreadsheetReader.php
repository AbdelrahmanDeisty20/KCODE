<?php

namespace App\Helpers;

use ZipArchive;

class FilamentSpreadsheetReader
{
    /**
     * Extract column header names from row 1 of a CSV or XLSX file.
     *
     * @return array<int, string>
     */
    public static function extractHeaders(string $filePath): array
    {
        $rows = self::readRawRows($filePath, maxRows: 1);
        if (empty($rows) || !is_array($rows[0])) {
            return [];
        }

        return array_values(array_filter(array_map(static function ($header): string {
            return trim(str_replace(['"', "'", "\xEF\xBB\xBF"], '', (string) $header));
        }, $rows[0]), static fn (string $h): bool => $h !== ''));
    }

    /**
     * Read all rows (including header row 0) from CSV or XLSX cleanly.
     *
     * @return array<int, array<int, string>>
     */
    public static function readRawRows(string $filePath, ?int $maxRows = null): array
    {
        if (!file_exists($filePath) || !is_readable($filePath)) {
            return [];
        }

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $headBytes = (string) file_get_contents($filePath, false, null, 0, 4);

        // Legacy binary BIFF .xls (OLE2 compound document) cannot be parsed as CSV or ZIP XML
        if ($headBytes === "\xD0\xCF\x11\xE0") {
            return [];
        }

        // Real Excel .xlsx files are ZIP archives starting with PK\x03\x04
        if ($ext === 'xlsx' || str_starts_with($headBytes, "PK\x03\x04")) {
            return self::readXlsxRows($filePath, $maxRows);
        }

        return self::readCsvRows($filePath, $maxRows);
    }

    /**
     * Detect whether a file is an unsupported legacy binary .xls workbook.
     */
    public static function isLegacyBinaryXls(string $filePath): bool
    {
        if (!file_exists($filePath) || !is_readable($filePath)) {
            return false;
        }

        return file_get_contents($filePath, false, null, 0, 4) === "\xD0\xCF\x11\xE0";
    }

    /**
     * Parse delimited CSV/TSV files with UTF-8 BOM stripping and delimiter auto-detection.
     *
     * @return array<int, array<int, string>>
     */
    private static function readCsvRows(string $filePath, ?int $maxRows = null): array
    {
        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            return [];
        }

        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        $firstLine = fgets($handle);
        rewind($handle);
        if ($bom === "\xEF\xBB\xBF") {
            fread($handle, 3);
        }

        $delimiter = ',';
        if ($firstLine !== false) {
            if (substr_count($firstLine, ';') > substr_count($firstLine, ',')) {
                $delimiter = ';';
            } elseif (substr_count($firstLine, "\t") > substr_count($firstLine, ',')) {
                $delimiter = "\t";
            }
        }

        $rows = [];
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $rows[] = array_map(static fn ($cell): string => (string) ($cell ?? ''), $row);
            if ($maxRows !== null && count($rows) >= $maxRows) {
                break;
            }
        }

        fclose($handle);

        return $rows;
    }

    /**
     * Parse real Office Open XML (.xlsx) first worksheet without requiring external packages.
     *
     * @return array<int, array<int, string>>
     */
    private static function readXlsxRows(string $filePath, ?int $maxRows = null): array
    {
        if (!class_exists(ZipArchive::class) || !class_exists(\SimpleXMLElement::class)) {
            return [];
        }

        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            return [];
        }

        $sharedStrings = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $ss = @simplexml_load_string($sharedXml);
            if ($ss !== false) {
                foreach ($ss->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } else {
                        $combined = '';
                        foreach ($si->r as $run) {
                            $combined .= (string) ($run->t ?? '');
                        }
                        $sharedStrings[] = $combined;
                    }
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            return [];
        }

        $sheet = @simplexml_load_string($sheetXml);
        if ($sheet === false || !isset($sheet->sheetData->row)) {
            return [];
        }

        $rows = [];
        foreach ($sheet->sheetData->row as $xmlRow) {
            $rowValues = [];
            $maxColIdx = -1;

            foreach ($xmlRow->c as $cell) {
                $ref = (string) ($cell['r'] ?? '');
                $colLetters = preg_replace('/\d+/', '', $ref) ?: '';
                $colIdx = $colLetters !== '' ? self::columnLettersToIndex($colLetters) : ($maxColIdx + 1);
                $maxColIdx = max($maxColIdx, $colIdx);

                $type = (string) ($cell['t'] ?? '');
                $value = '';
                if ($type === 's') {
                    $idx = (int) ($cell->v ?? 0);
                    $value = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    if (isset($cell->is->t)) {
                        $value = (string) $cell->is->t;
                    } else {
                        foreach ($cell->is->r ?? [] as $run) {
                            $value .= (string) ($run->t ?? '');
                        }
                    }
                } else {
                    $value = (string) ($cell->v ?? '');
                }

                $rowValues[$colIdx] = $value;
            }

            if ($maxColIdx < 0) {
                continue;
            }

            $denseRow = [];
            for ($i = 0; $i <= $maxColIdx; $i++) {
                $denseRow[] = $rowValues[$i] ?? '';
            }

            $rows[] = $denseRow;
            if ($maxRows !== null && count($rows) >= $maxRows) {
                break;
            }
        }

        return $rows;
    }

    /**
     * Convert Excel column letters (e.g. A -> 0, Z -> 25, AA -> 26) to 0-based index.
     */
    private static function columnLettersToIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $index = 0;
        for ($i = 0, $len = strlen($letters); $i < $len; $i++) {
            $index = ($index * 26) + (ord($letters[$i]) - ord('A') + 1);
        }

        return max(0, $index - 1);
    }
}
