<?php

function spreadsheetColumnIndex(string $cellRef): int {
    preg_match('/^[A-Z]+/i', $cellRef, $match);
    $letters = strtoupper($match[0] ?? 'A');
    $index = 0;
    for ($i = 0; $i < strlen($letters); $i++) {
        $index = ($index * 26) + (ord($letters[$i]) - 64);
    }
    return max(0, $index - 1);
}

function loadSpreadsheetXml(string $xml): SimpleXMLElement {
    $previous = libxml_use_internal_errors(true);
    $parsed = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOBLANKS);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    if ($parsed === false) throw new RuntimeException('Isi XML pada file XLSX tidak valid.');
    return $parsed;
}

function readSpreadsheetRows(string $path, string $extension): array {
    $extension = strtolower($extension);
    if ($extension === 'csv' || $extension === 'txt') {
        $input = fopen($path, 'rb');
        if (!$input) throw new RuntimeException('File tidak dapat dibaca.');
        $first = fgets($input);
        if ($first === false) {
            fclose($input);
            throw new RuntimeException('File kosong.');
        }
        $first = preg_replace('/^\xEF\xBB\xBF/', '', $first);
        $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        rewind($input);
        $rows = [];
        while (($row = fgetcsv($input, 0, $delimiter)) !== false) {
            if (count(array_filter($row, static fn($v) => trim((string)$v) !== '')) > 0) {
                $rows[] = array_map(static fn($v) => trim((string)$v), $row);
            }
            if (count($rows) > 10001) {
                fclose($input);
                throw new RuntimeException('Maksimal 10.000 baris data per impor.');
            }
        }
        fclose($input);
        return ['rows' => $rows, 'delimiter' => $delimiter];
    }

    if ($extension !== 'xlsx') {
        throw new RuntimeException('Format file harus CSV atau Excel .xlsx.');
    }
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('Ekstensi PHP ZipArchive belum aktif sehingga file XLSX belum dapat dibaca.');
    }

    $zip = new ZipArchive();
    if ($zip->open($path) !== true) throw new RuntimeException('File XLSX tidak valid atau rusak.');
    try {
        $expandedSize = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $expandedSize += (int)($stat['size'] ?? 0);
            if ($expandedSize > 30 * 1024 * 1024) {
                throw new RuntimeException('Isi XLSX terlalu besar setelah diekstrak.');
            }
        }
        $sheetPath = 'xl/worksheets/sheet1.xml';
        $workbookXml = $zip->getFromName('xl/workbook.xml');
        $relationshipsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($workbookXml !== false && $relationshipsXml !== false) {
            $workbook = loadSpreadsheetXml($workbookXml);
            $relationships = loadSpreadsheetXml($relationshipsXml);
            $sheets = $workbook->xpath('//*[local-name()="sheets"]/*[local-name()="sheet"]') ?: [];
            if (isset($sheets[0])) {
                $sheetAttrs = $sheets[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                $relationId = (string)($sheetAttrs['id'] ?? '');
                foreach ($relationships->xpath('//*[local-name()="Relationship"]') ?: [] as $relation) {
                    $attrs = $relation->attributes();
                    if ((string)($attrs['Id'] ?? '') !== $relationId) continue;
                    $target = ltrim((string)($attrs['Target'] ?? ''), '/');
                    $sheetPath = str_starts_with($target, 'xl/') ? $target : 'xl/' . $target;
                    break;
                }
            }
        }
        $sheetXml = $zip->getFromName($sheetPath);
        if ($sheetXml === false) throw new RuntimeException('Sheet pertama pada file XLSX tidak ditemukan.');
        $sharedStrings = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $shared = loadSpreadsheetXml($sharedXml);
            foreach ($shared->si as $item) {
                $text = '';
                foreach ($item->xpath('.//*[local-name()="t"]') ?: [] as $part) $text .= (string)$part;
                $sharedStrings[] = $text;
            }
        }
        $sheet = loadSpreadsheetXml($sheetXml);
        $rows = [];
        foreach ($sheet->xpath('//*[local-name()="sheetData"]/*[local-name()="row"]') ?: [] as $xmlRow) {
            $row = [];
            foreach ($xmlRow->xpath('./*[local-name()="c"]') ?: [] as $cell) {
                $attributes = $cell->attributes();
                $column = spreadsheetColumnIndex((string)($attributes['r'] ?? 'A'));
                $type = (string)($attributes['t'] ?? '');
                $value = '';
                if ($type === 'inlineStr') {
                    foreach ($cell->xpath('.//*[local-name()="t"]') ?: [] as $part) $value .= (string)$part;
                } else {
                    $raw = (string)($cell->v ?? '');
                    $value = $type === 's' ? ($sharedStrings[(int)$raw] ?? '') : $raw;
                }
                $row[$column] = trim($value);
            }
            if (!$row) continue;
            $max = max(array_keys($row));
            $normalized = array_fill(0, $max + 1, '');
            foreach ($row as $index => $value) $normalized[$index] = $value;
            if (count(array_filter($normalized, static fn($v) => trim((string)$v) !== '')) > 0) {
                $rows[] = $normalized;
            }
            if (count($rows) > 10001) throw new RuntimeException('Maksimal 10.000 baris data per impor.');
        }
        return ['rows' => $rows, 'delimiter' => ','];
    } finally {
        $zip->close();
    }
}

function spreadsheetRowsAsStream(array $rows, string $delimiter = ',') {
    $stream = fopen('php://temp', 'w+b');
    foreach ($rows as $row) fputcsv($stream, $row, $delimiter);
    rewind($stream);
    return $stream;
}

function validateSpreadsheetUpload(array $file): string {
    if (!isset($file['tmp_name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('File CSV/XLSX wajib diunggah dan harus terbaca.');
    }
    if (($file['size'] ?? 0) > 10 * 1024 * 1024) {
        throw new RuntimeException('Ukuran file maksimal 10 MB.');
    }
    $extension = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
    if (!in_array($extension, ['csv', 'txt', 'xlsx'], true)) {
        throw new RuntimeException('Format file harus CSV atau Excel .xlsx.');
    }
    return $extension;
}

