<?php
// =============================================
// Helper: Parse XLSX (Excel) file
// PHP-native parser (no external library)
// SIM-MAGANG ICON+
// =============================================

function parseXlsx(string $filePath): array {
    $zip = new ZipArchive();
    if ($zip->open($filePath) !== TRUE) {
        throw new RuntimeException('Gagal membuka file Excel.');
    }

    // 1. Read shared strings
    $strings = [];
    $ssXml = $zip->getFromName('xl/sharedStrings.xml');
    if ($ssXml) {
        $ssDoc = new SimpleXMLElement($ssXml);
        foreach ($ssDoc->si as $si) {
            $text = '';
            if (isset($si->t)) {
                $text = (string)$si->t;
            } elseif (isset($si->r)) {
                foreach ($si->r as $r) {
                    $text .= (string)$r->t;
                }
            }
            $strings[] = $text;
        }
    }

    // 2. Default sheet
    $sheetFile = 'xl/worksheets/sheet1.xml';

    // 3. Read sheet data
    $sheetXml = $zip->getFromName($sheetFile);
    if (!$sheetXml) {
        $zip->close();
        throw new RuntimeException('Sheet tidak ditemukan dalam file Excel.');
    }

    $sheetDoc = new SimpleXMLElement($sheetXml);

    // 4. Parse rows
    $rows = [];
    foreach ($sheetDoc->sheetData->row as $row) {
        $rowData = [];
        foreach ($row->c as $cell) {
            $ref = (string)$cell['r'];
            preg_match('/^([A-Z]+)(\d+)$/', $ref, $m);
            $colLetter = $m[1] ?? '';
            $colIndex = colLetterToIndex($colLetter);

            $type = (string)$cell['t'];
            $val  = (string)($cell->v ?? '');

            if ($type === 's') {
                $val = $strings[(int)$val] ?? '';
            } elseif ($type === 'inlineStr') {
                $val = (string)($cell->is->t ?? '');
            } elseif ($type === 'b') {
                $val = $val ? 'TRUE' : 'FALSE';
            }

            $rowData[$colIndex] = $val;
        }
        if (!empty($rowData)) {
            ksort($rowData);
            $rowNum = (int)$row['r'];
            $rows[$rowNum] = array_values($rowData);
        }
    }

    $zip->close();
    return $rows;
}

function colLetterToIndex(string $letters): int {
    $letters = strtoupper($letters);
    $index = 0;
    $len = strlen($letters);
    for ($i = 0; $i < $len; $i++) {
        $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
    }
    return $index - 1;
}

/**
 * Parse Excel and return [ headers[], rows[][] ]
 */
function parseXlsxWithHeaders(string $filePath): array {
    $rawRows = parseXlsx($filePath);
    if (empty($rawRows)) return [[], []];

    $rowNumbers = array_keys($rawRows);
    $firstRow = $rawRows[$rowNumbers[0]];
    $headers = array_map('trim', $firstRow);

    $dataRows = [];
    for ($i = 1; $i < count($rowNumbers); $i++) {
        $rn = $rowNumbers[$i];
        $row = $rawRows[$rn];
        $assoc = [];
        foreach ($headers as $col => $hdr) {
            $assoc[$hdr] = $row[$col] ?? '';
        }
        if (array_filter($assoc)) {
            $dataRows[] = $assoc;
        }
    }

    return [$headers, $dataRows];
}
