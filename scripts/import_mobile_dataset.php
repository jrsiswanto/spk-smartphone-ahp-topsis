<?php
declare(strict_types=1);

/**
 * Convert the Nov-2026 mobile XLSX to UTF-8 CSV and optionally import it.
 * Exact existing model matches keep their code/ID. New dataset records are
 * assigned after the current maximum code; unrelated legacy rows are never reused.
 */

const DEFAULT_INPUT = 'C:/Users/LENOVO/Downloads/Mobiles_Dataset_Complete_Nov2026_IDR.xlsx';
const CSV_OUTPUT = __DIR__ . '/../data/mobiles_dataset_normalized.csv';
const SCORES_OUTPUT = __DIR__ . '/../data/chipset_scores.csv';
const REFRESH_MAP = __DIR__ . '/../data/refresh_rate_map.csv';
const REPORT_OUTPUT = __DIR__ . '/../docs/laporan_perubahan_data.md';

function fail(string $message, int $exit = 1): never {
    fwrite(STDERR, $message . PHP_EOL);
    exit($exit);
}

function readWorkbook(string $path): array {
    if (!is_file($path)) fail("Workbook tidak ditemukan: {$path}");
    if (!class_exists(ZipArchive::class) || !class_exists(DOMDocument::class)) fail('PHP ZipArchive dan DOM harus aktif.');
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) fail('Workbook XLSX tidak dapat dibuka.');
    $ns = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
    $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
    if ($sheetXml === false) fail('Sheet pertama tidak ditemukan dalam workbook.');
    $shared = [];
    if ($sharedXml !== false) {
        $dom = new DOMDocument();
        $dom->loadXML($sharedXml, LIBXML_NONET | LIBXML_NOBLANKS);
        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('m', $ns);
        foreach ($xpath->query('//m:si') as $si) {
            $text = '';
            foreach ($xpath->query('.//m:t', $si) as $node) $text .= $node->textContent;
            $shared[] = $text;
        }
    }
    $dom = new DOMDocument();
    $dom->loadXML($sheetXml, LIBXML_NONET | LIBXML_NOBLANKS);
    $xpath = new DOMXPath($dom);
    $xpath->registerNamespace('m', $ns);
    $rows = [];
    foreach ($xpath->query('//m:sheetData/m:row') as $rowNode) {
        $row = [];
        foreach ($xpath->query('./m:c', $rowNode) as $cell) {
            if (!preg_match('/^([A-Z]+)[0-9]+$/', $cell->getAttribute('r'), $match)) continue;
            $column = 0;
            foreach (str_split($match[1]) as $letter) $column = $column * 26 + ord($letter) - 64;
            $column--;
            $valueNode = $xpath->query('./m:v', $cell)->item(0);
            $value = $valueNode?->textContent ?? '';
            if ($cell->getAttribute('t') === 's') $value = $shared[(int)$value] ?? '';
            if ($cell->getAttribute('t') === 'inlineStr') {
                $value = '';
                foreach ($xpath->query('./m:is//m:t', $cell) as $node) $value .= $node->textContent;
            }
            $row[$column] = trim((string)$value);
        }
        if ($row) {
            $complete = array_fill(0, max(array_keys($row)) + 1, '');
            foreach ($row as $i => $value) $complete[$i] = $value;
            $rows[] = $complete;
        }
    }
    $zip->close();
    if (count($rows) < 2) fail('Workbook tidak berisi baris data.');
    $headers = array_map(static fn($v) => trim((string)$v), $rows[0]);
    $records = [];
    foreach (array_slice($rows, 1) as $rowNumber => $values) {
        $record = [];
        foreach ($headers as $i => $header) if ($header !== '') $record[$header] = trim((string)($values[$i] ?? ''));
        if (trim($record['Company Name'] ?? '') === '' && trim($record['Model Name'] ?? '') === '') continue;
        $record['_source_row'] = $rowNumber + 2;
        $records[] = $record;
    }
    return $records;
}

function numberFrom(string $value): ?float {
    if (trim($value) === '') return null;
    if (!preg_match('/\d+(?:[,.]\d+)*/u', $value, $m)) return null;
    $number = str_replace(',', '', $m[0]);
    return is_numeric($number) ? (float)$number : null;
}

function canonicalBrand(string $brand, string $model = ''): string {
    $brand = trim($brand);
    if (strcasecmp($brand, 'Poco') === 0 || preg_match('/^poco\b/i', trim($model))) return 'POCO';
    return $brand;
}

function canonicalModel(string $brand, string $model): string {
    $model = mb_strtolower(trim($model), 'UTF-8');
    $prefixes = ['apple', 'samsung', 'oneplus', 'vivo', 'xiaomi', 'poco', 'google', 'motorola', 'huawei', 'honor', 'oppo', 'realme', 'tecno', 'infinix', 'nokia', 'sony', 'lenovo', 'iqoo'];
    foreach ($prefixes as $prefix) {
        if (str_starts_with($model, $prefix . ' ')) {
            $model = trim(substr($model, strlen($prefix)));
            break;
        }
    }
    $brand = mb_strtolower(trim($brand), 'UTF-8');
    if ($brand === 'xiaomi' && str_starts_with($model, 'poco ')) $model = trim(substr($model, 5));
    return preg_replace('/[^a-z0-9]+/u', '', $model) ?? $model;
}

function datasetKey(string $brand, string $model): string {
    $brand = canonicalBrand($brand, $model);
    return mb_strtolower($brand, 'UTF-8') . '|' . canonicalModel($brand, $model);
}

function dataIdentityKey(string $brand, string $model): string {
    $brand = canonicalBrand($brand, $model);
    $model = mb_strtolower(preg_replace('/\s+/u', ' ', trim($model)) ?? trim($model), 'UTF-8');
    return mb_strtolower($brand, 'UTF-8') . '|' . $model;
}

function imageSlug(string $brand, string $model): string {
    $base = preg_replace('/\b\d+(?:\.\d+)?\s*(?:GB|TB)\b/i', ' ', trim($model)) ?? $model;
    $text = mb_strtolower(canonicalBrand($brand, $model) . ' ' . $base, 'UTF-8');
    $slug = trim(preg_replace('/[^a-z0-9]+/u', '-', $text) ?? '', '-');
    return $slug !== '' ? $slug : 'smartphone';
}

function sourceRank(string $status): int {
    $s = mb_strtolower($status, 'UTF-8');
    if (str_contains($s, 'diverifikasi web')) return 4;
    if (str_contains($s, 'dikoreksi via web')) return 3;
    if (str_contains($s, 'dataset asli')) return 2;
    if (str_contains($s, 'ingatan')) return 1;
    return 0;
}

function normalizeRows(array $raw): array {
    $best = [];
    $duplicateKeys = [];
    foreach ($raw as $source) {
        $brand = canonicalBrand((string)($source['Company Name'] ?? ''), (string)($source['Model Name'] ?? ''));
        $model = trim((string)($source['Model Name'] ?? ''));
        if ($brand === '' || $model === '') continue;
        $weight = numberFrom((string)($source['Mobile Weight'] ?? ''));
        $rearCamera = numberFrom((string)($source['Back Camera'] ?? ''));
        $battery = numberFrom((string)($source['Battery Capacity'] ?? ''));
        $status = trim((string)($source['Data Status'] ?? ''));
        $verifiedUrl = '';
        $modelLower = mb_strtolower($model, 'UTF-8');
        $corrections = [
            ['realme', '~(?:^|\s)15\s+5g\b~i', ['weight' => 185.0], 'https://www.realme.com/global/realme-15-5g/specs'],
            ['motorola', '~edge\s+60\s+fusion~i', ['weight' => 180.1], 'https://id-id.support.motorola.com/app/answers/detail/a_id/184937/~/specifications---motorola-edge-60-fusion'],
            ['motorola', '~moto\s+g96\s+5g~i', ['weight' => 178.0], 'https://en-in.support.motorola.com/app/answers/detail/a_id/187674/p/1422%2C2690%2C2797%2C'],
            ['iqoo', '~z10\s+5g~i', ['weight' => 199.0], 'https://www.iqoo.com/my/products/param/z10-5g'],
            ['infinix', '~gt\s+30\s+pro~i', ['weight' => 188.0], 'https://wap.gulf.infinixmobility.com/specs/gt-30-pro'],
            ['google', '~pixel\s+11\s+pro\s+fold~i', ['weight' => 238.0, 'rear' => 48.0], 'https://store.google.com/us/product/pixel_11_pro_fold_specs?hl=en-US'],
            ['motorola', '~edge\s+70\s+neo~i', ['weight' => 204.0], 'https://www.motorola.com/in/blogs/press-news/moto-edge-70-neo'],
            ['apple', '~iphone\s+duo~i', ['battery' => 4883.0], 'https://www.macrumors.com/2026/10/18/iphone-duo-battery-capacity/'],
        ];
        foreach ($corrections as [$brandMatch, $pattern, $values, $url]) {
            if (strcasecmp($brand, $brandMatch) !== 0 || !preg_match($pattern, $modelLower)) continue;
            if (isset($values['weight']) && ($weight === null || $weight <= 0)) $weight = $values['weight'];
            if (isset($values['rear']) && ($rearCamera === null || $rearCamera <= 0)) $rearCamera = $values['rear'];
            if (isset($values['battery']) && ($battery === null || $battery <= 0)) $battery = $values['battery'];
            $status = 'Ditambahkan - dikoreksi via web';
            $verifiedUrl = $url;
            break;
        }
        $row = [
            'brand' => $brand,
            'model' => $model,
            'chipset' => trim((string)($source['Processor'] ?? '')),
            'year' => (int)(numberFrom((string)($source['Launched Year'] ?? '')) ?? 0),
            'price_idr' => numberFrom((string)($source['Launched Price (Indonesia)'] ?? '')),
            'ram_gb' => numberFrom((string)($source['RAM'] ?? '')),
            'battery_mah' => $battery,
            'camera_rear_mp' => $rearCamera,
            'camera_front_mp' => numberFrom((string)($source['Front Camera'] ?? '')),
            'c7_gerak_hz' => numberFrom((string)($source['Refresh Rate (Hz)'] ?? $source['Refresh Rate'] ?? $source['Display Refresh Rate'] ?? '')),
            'weight_g' => $weight,
            'screen_size_inch' => numberFrom((string)($source['Screen Size'] ?? '')),
            'data_status' => $status,
            'estimated_cells' => trim((string)($source['Estimated Cells'] ?? '')),
            'price_basis' => trim((string)($source['IDR Price Basis'] ?? '')),
            'verification_source_url' => $verifiedUrl,
            'match_key' => datasetKey($brand, $model),
            'dataset_key' => hash('sha256', dataIdentityKey($brand, $model)),
            'image_slug' => imageSlug($brand, $model),
            'source_row' => (int)$source['_source_row'],
        ];
        $key = $row['dataset_key'];
        $rank = sourceRank($row['data_status']);
        if (!isset($best[$key])) {
            $best[$key] = ['row' => $row, 'rank' => $rank];
        } else {
            $duplicateKeys[$key] = ($duplicateKeys[$key] ?? 1) + 1;
            if ($rank > $best[$key]['rank']) $best[$key] = ['row' => $row, 'rank' => $rank];
        }
    }
    $errors = [];
    foreach ($best as $item) {
        $row = $item['row'];
        foreach (['chipset', 'year', 'price_idr', 'ram_gb', 'battery_mah', 'camera_rear_mp', 'weight_g'] as $required) {
            $missing = $required === 'chipset' ? $row[$required] === '' : ($row[$required] === null || $row[$required] <= 0);
            if ($missing) $errors[] = "Excel row {$row['source_row']} {$row['brand']} {$row['model']}: {$required}";
        }
    }
    if ($errors) fail("Data required belum lengkap. Baris ini harus diverifikasi sebelum import:\n- " . implode("\n- ", $errors));
    $rows = array_map(static fn($item) => $item['row'], array_values($best));
    usort($rows, static fn($a, $b) => $a['source_row'] <=> $b['source_row']);
    return [$rows, $duplicateKeys];
}

function normalizedChipset(string $chipset): string {
    return mb_strtolower(preg_replace('/\s+/u', ' ', trim($chipset)) ?? trim($chipset), 'UTF-8');
}

function guessedChipsetScore(string $chipset, array $knownScores): array {
    $key = normalizedChipset($chipset);
    if (isset($knownScores[$key])) return [(float)$knownScores[$key], false, 'Skor yang sudah tersimpan di database lokal'];
    $rules = [
        ['~\ba20\s*pro\b~i', 100, 'Estimasi tier Apple A20 Pro'], ['~\ba19\s*pro\b~i', 98, 'Estimasi tier Apple A19 Pro'],
        ['~\ba19\b~i', 96, 'Estimasi tier Apple A19'],
        ['~\ba18\s*pro\b~i', 98, 'Estimasi tier Apple A18 Pro'], ['~\ba18\b~i', 94, 'Estimasi tier Apple A18'],
        ['~\ba17\s*pro\b~i', 96, 'Estimasi tier Apple A17 Pro'], ['~\ba17\b~i', 90, 'Estimasi tier Apple A17'],
        ['~\ba16\b~i', 84, 'Estimasi tier Apple A16'], ['~\ba15\b~i', 78, 'Estimasi tier Apple A15'],
        ['~\ba14\b~i', 70, 'Estimasi tier Apple A14'], ['~\ba13\b~i', 65, 'Estimasi tier Apple A13'],
        ['~\ba12z?\b~i', 60, 'Estimasi tier Apple A12'], ['~\ba11\b~i', 54, 'Estimasi tier Apple A11'],
        ['~snapdragon\s*8\s*elite(?:\s*gen\s*5)?~i', 99, 'Estimasi tier Qualcomm flagship terbaru'],
        ['~snapdragon\s*8\s*gen\s*5~i', 99, 'Estimasi tier Qualcomm flagship terbaru'], ['~snapdragon\s*8\s*gen\s*4~i', 98, 'Estimasi tier Qualcomm flagship'],
        ['~snapdragon\s*8\s*gen\s*3~i', 95, 'Estimasi tier Qualcomm flagship'], ['~snapdragon\s*8\s*gen\s*2~i', 87, 'Estimasi tier Qualcomm flagship'],
        ['~snapdragon\s*8\s*gen\s*1~i', 83, 'Estimasi tier Qualcomm flagship'], ['~snapdragon\s*8s\s*gen\s*4~i', 88, 'Estimasi tier Qualcomm upper-midrange'],
        ['~snapdragon\s*8s\s*gen\s*3~i', 85, 'Estimasi tier Qualcomm upper-midrange'], ['~snapdragon\s*7\+\s*gen\s*3~i', 82, 'Estimasi tier Qualcomm upper-midrange'],
        ['~snapdragon\s*7\+\s*gen\s*2~i', 78, 'Estimasi tier Qualcomm upper-midrange'], ['~snapdragon\s*7\s*plus\s*gen\s*3~i', 82, 'Estimasi tier Qualcomm upper-midrange'],
        ['~snapdragon\s*7\s*gen\s*3~i', 74, 'Estimasi tier Qualcomm midrange'],
        ['~snapdragon\s*7\s*gen\s*4~i', 80, 'Estimasi tier Qualcomm upper-midrange'], ['~snapdragon\s*7\s*gen\s*1~i', 70, 'Estimasi tier Qualcomm midrange'],
        ['~snapdragon\s*7s\s*gen\s*3~i', 68, 'Estimasi tier Qualcomm midrange'], ['~snapdragon\s*7s\s*gen\s*2~i', 64, 'Estimasi tier Qualcomm midrange'],
        ['~snapdragon\s*7s\s*gen\s*1~i', 60, 'Estimasi tier Qualcomm midrange'],
        ['~snapdragon\s*6\s*gen\s*3~i', 68, 'Estimasi tier Qualcomm midrange'], ['~snapdragon\s*6\s*gen\s*2~i', 65, 'Estimasi tier Qualcomm midrange'],
        ['~snapdragon\s*6\s*gen\s*1~i', 60, 'Estimasi tier Qualcomm midrange'], ['~snapdragon\s*6s\s*(?:4g\s*)?gen\s*3~i', 56, 'Estimasi tier Qualcomm entry-midrange'],
        ['~snapdragon\s*6s\s*(?:4g\s*)?gen\s*1~i', 48, 'Estimasi tier Qualcomm entry-midrange'], ['~snapdragon\s*4\s*gen\s*2~i', 50, 'Estimasi tier Qualcomm entry'],
        ['~snapdragon\s*4\s*gen\s*1~i', 45, 'Estimasi tier Qualcomm entry'], ['~snapdragon\s*695\b~i', 54, 'Estimasi tier Qualcomm midrange lama'],
        ['~snapdragon\s*680\b~i', 45, 'Estimasi tier Qualcomm entry lama'], ['~snapdragon\s*685\b~i', 48, 'Estimasi tier Qualcomm entry lama'],
        ['~snapdragon\s*8\+\s*gen\s*2~i', 90, 'Estimasi tier Qualcomm flagship'], ['~snapdragon\s*8\+\s*gen\s*1~i', 85, 'Estimasi tier Qualcomm flagship'],
        ['~snapdragon\s*888\+?\b~i', 79, 'Estimasi tier Qualcomm flagship lama'], ['~snapdragon\s*870\b~i', 76, 'Estimasi tier Qualcomm flagship lama'],
        ['~snapdragon\s*865\b~i', 73, 'Estimasi tier Qualcomm flagship lama'], ['~snapdragon\s*860\b~i', 70, 'Estimasi tier Qualcomm upper-midrange lama'],
        ['~snapdragon\s*855\b~i', 68, 'Estimasi tier Qualcomm flagship lama'], ['~snapdragon\s*845\b~i', 62, 'Estimasi tier Qualcomm flagship lama'],
        ['~snapdragon\s*835\b~i', 58, 'Estimasi tier Qualcomm flagship lama'], ['~snapdragon\s*782g?\b~i', 68, 'Estimasi tier Qualcomm midrange'],
        ['~snapdragon\s*778g\+?\b~i', 66, 'Estimasi tier Qualcomm midrange'], ['~snapdragon\s*768g?\b~i', 63, 'Estimasi tier Qualcomm midrange'],
        ['~snapdragon\s*765g?\b~i', 62, 'Estimasi tier Qualcomm midrange'], ['~snapdragon\s*750g?\b~i', 58, 'Estimasi tier Qualcomm midrange'],
        ['~snapdragon\s*730g?\b~i', 55, 'Estimasi tier Qualcomm midrange'], ['~snapdragon\s*732g?\b~i', 56, 'Estimasi tier Qualcomm midrange'],
        ['~snapdragon\s*720g?\b~i', 54, 'Estimasi tier Qualcomm midrange'], ['~snapdragon\s*710\b~i', 52, 'Estimasi tier Qualcomm midrange lama'],
        ['~snapdragon\s*712\b~i', 53, 'Estimasi tier Qualcomm midrange lama'], ['~snapdragon\s*690\b~i', 52, 'Estimasi tier Qualcomm midrange lama'],
        ['~snapdragon\s*675\b~i', 50, 'Estimasi tier Qualcomm midrange lama'], ['~snapdragon\s*670\b~i', 49, 'Estimasi tier Qualcomm midrange lama'],
        ['~snapdragon\s*662\b~i', 47, 'Estimasi tier Qualcomm entry-midrange'], ['~snapdragon\s*660\b~i', 46, 'Estimasi tier Qualcomm midrange lama'],
        ['~snapdragon\s*653\b~i', 44, 'Estimasi tier Qualcomm midrange lama'], ['~snapdragon\s*652\b~i', 44, 'Estimasi tier Qualcomm midrange lama'],
        ['~snapdragon\s*632\b~i', 41, 'Estimasi tier Qualcomm entry-midrange'], ['~snapdragon\s*626\b~i', 40, 'Estimasi tier Qualcomm entry-midrange'],
        ['~snapdragon\s*625\b~i', 39, 'Estimasi tier Qualcomm entry-midrange'], ['~snapdragon\s*617\b~i', 36, 'Estimasi tier Qualcomm entry lama'],
        ['~snapdragon\s*615\b~i', 36, 'Estimasi tier Qualcomm entry lama'], ['~snapdragon\s*430\b~i', 28, 'Estimasi tier Qualcomm entry lama'],
        ['~snapdragon\s*425\b~i', 25, 'Estimasi tier Qualcomm entry lama'], ['~msm8916\b~i', 20, 'Estimasi tier Qualcomm entry lama'],
        ['~snapdragon\s*480\+?\b~i', 51, 'Estimasi tier Qualcomm entry 5G'], ['~snapdragon\s*460\b~i', 42, 'Estimasi tier Qualcomm entry'],
        ['~snapdragon\s*439\b~i', 33, 'Estimasi tier Qualcomm entry'], ['~snapdragon\s*450\b~i', 35, 'Estimasi tier Qualcomm entry'],
        ['~dimensity\s*9600\s*(?:pro|m)?~i', 100, 'Estimasi tier MediaTek flagship terbaru'], ['~dimensity\s*9500~i', 100, 'Estimasi tier MediaTek flagship'],
        ['~dimensity\s*9400~i', 99, 'Estimasi tier MediaTek flagship'], ['~dimensity\s*9300~i', 93, 'Estimasi tier MediaTek flagship'],
        ['~dimensity\s*9200~i', 90, 'Estimasi tier MediaTek flagship'], ['~dimensity\s*9000~i', 88, 'Estimasi tier MediaTek flagship'],
        ['~dimensity\s*8400~i', 88, 'Estimasi tier MediaTek upper flagship'], ['~dimensity\s*8300~i', 83, 'Estimasi tier MediaTek upper-midrange'],
        ['~dimensity\s*8200~i', 78, 'Estimasi tier MediaTek upper-midrange'], ['~dimensity\s*8100~i', 75, 'Estimasi tier MediaTek upper-midrange'],
        ['~dimensity\s*8450~i', 91, 'Estimasi tier MediaTek upper flagship'], ['~dimensity\s*8350~i', 86, 'Estimasi tier MediaTek upper-midrange'],
        ['~dimensity\s*8000(?:\s*max)?~i', 77, 'Estimasi tier MediaTek upper-midrange'], ['~dimensity\s*8020~i', 65, 'Estimasi tier MediaTek midrange'],
        ['~dimensity\s*8050~i', 64, 'Estimasi tier MediaTek midrange'], ['~dimensity\s*1300t?~i', 66, 'Estimasi tier MediaTek upper-midrange lama'],
        ['~dimensity\s*1200(?:-ai)?~i', 65, 'Estimasi tier MediaTek upper-midrange lama'], ['~dimensity\s*1100~i', 64, 'Estimasi tier MediaTek upper-midrange lama'],
        ['~dimensity\s*1080~i', 60, 'Estimasi tier MediaTek midrange lama'], ['~dimensity\s*1000(?:\+|l)?~i', 65, 'Estimasi tier MediaTek flagship lama'],
        ['~dimensity\s*7400~i', 75, 'Estimasi tier MediaTek midrange'], ['~dimensity\s*7300~i', 72, 'Estimasi tier MediaTek midrange'],
        ['~dimensity\s*7200~i', 66, 'Estimasi tier MediaTek midrange'], ['~dimensity\s*7050~i', 60, 'Estimasi tier MediaTek midrange'],
        ['~dimensity\s*7030~i', 58, 'Estimasi tier MediaTek midrange'], ['~dimensity\s*7025~i', 56, 'Estimasi tier MediaTek midrange'],
        ['~dimensity\s*7020~i', 54, 'Estimasi tier MediaTek entry-midrange'], ['~dimensity\s*6300~i', 54, 'Estimasi tier MediaTek entry-midrange'],
        ['~dimensity\s*6100\+?~i', 52, 'Estimasi tier MediaTek entry-midrange'], ['~dimensity\s*6080~i', 52, 'Estimasi tier MediaTek entry-midrange'],
        ['~dimensity\s*6020~i', 48, 'Estimasi tier MediaTek entry'], ['~dimensity\s*900\b~i', 56, 'Estimasi tier MediaTek midrange lama'],
        ['~dimensity\s*920\b~i', 57, 'Estimasi tier MediaTek midrange lama'], ['~dimensity\s*800u?\b~i', 52, 'Estimasi tier MediaTek midrange lama'],
        ['~dimensity\s*720\b~i', 45, 'Estimasi tier MediaTek entry-midrange'], ['~dimensity\s*700\b~i', 45, 'Estimasi tier MediaTek entry-midrange'],
        ['~dimensity\s*810\b~i', 46, 'Estimasi tier MediaTek entry-midrange'], ['~exynos\s*2600~i', 99, 'Estimasi tier Samsung flagship terbaru'],
        ['~exynos\s*2500~i', 96, 'Estimasi tier Samsung flagship'],
        ['~exynos\s*2400~i', 88, 'Estimasi tier Samsung flagship'], ['~exynos\s*2200~i', 83, 'Estimasi tier Samsung flagship'],
        ['~exynos\s*2100~i', 80, 'Estimasi tier Samsung flagship lama'], ['~exynos\s*1580~i', 77, 'Estimasi tier Samsung upper-midrange'],
        ['~exynos\s*1480~i', 68, 'Estimasi tier Samsung midrange'], ['~exynos\s*1380~i', 62, 'Estimasi tier Samsung midrange'],
        ['~exynos\s*1330~i', 57, 'Estimasi tier Samsung entry-midrange'], ['~exynos\s*1280~i', 56, 'Estimasi tier Samsung entry-midrange'],
        ['~exynos\s*990~i', 72, 'Estimasi tier Samsung flagship lama'], ['~exynos\s*9825~i', 68, 'Estimasi tier Samsung flagship lama'],
        ['~exynos\s*9820~i', 65, 'Estimasi tier Samsung flagship lama'], ['~exynos\s*9810~i', 55, 'Estimasi tier Samsung flagship lama'],
        ['~exynos\s*9609~i', 52, 'Estimasi tier Samsung midrange lama'], ['~exynos\s*850~i', 35, 'Estimasi tier Samsung entry'],
        ['~exynos\s*7870~i', 38, 'Estimasi tier Samsung entry lama'], ['~exynos\s*7570~i', 30, 'Estimasi tier Samsung entry lama'],
        ['~kirin\s*9020~i', 87, 'Estimasi tier HiSilicon flagship'], ['~kirin\s*9010~i', 83, 'Estimasi tier HiSilicon flagship'],
        ['~kirin\s*9000s?\b~i', 84, 'Estimasi tier HiSilicon flagship'], ['~kirin\s*985\b~i', 68, 'Estimasi tier HiSilicon upper-midrange'],
        ['~kirin\s*990e?\b~i', 70, 'Estimasi tier HiSilicon flagship lama'], ['~kirin\s*820\b~i', 65, 'Estimasi tier HiSilicon midrange'],
        ['~kirin\s*710[af]?\b~i', 48, 'Estimasi tier HiSilicon entry-midrange'],
        ['~tensor\s*g?\s*5\b~i', 92, 'Estimasi generasi Google Tensor'], ['~tensor\s*g?\s*4\b~i', 85, 'Estimasi generasi Google Tensor'],
        ['~tensor\s*g?\s*3\b~i', 81, 'Estimasi generasi Google Tensor'], ['~tensor\s*g?\s*2\b~i', 76, 'Estimasi generasi Google Tensor'],
        ['~tensor\s*g?\s*1\b~i', 72, 'Estimasi generasi Google Tensor'], ['~tensor(?:\s+g?\s*6)?\b~i', 94, 'Estimasi generasi Google Tensor'],
        ['~helio\s*g100\b~i', 55, 'Estimasi tier MediaTek Helio'], ['~helio\s*g99\b~i', 52, 'Estimasi tier MediaTek Helio'],
        ['~helio\s*g96\b~i', 50, 'Estimasi tier MediaTek Helio'], ['~helio\s*g95\b~i', 57, 'Estimasi tier MediaTek Helio'],
        ['~helio\s*g90t?\b~i', 55, 'Estimasi tier MediaTek Helio'], ['~helio\s*g88\b~i', 46, 'Estimasi tier MediaTek Helio'],
        ['~helio\s*g70\b~i', 42, 'Estimasi tier MediaTek Helio'], ['~helio\s*g37\b~i', 35, 'Estimasi tier MediaTek Helio'],
        ['~helio\s*g35\b~i', 34, 'Estimasi tier MediaTek Helio'], ['~helio\s*g25\b~i', 30, 'Estimasi tier MediaTek Helio'],
        ['~helio\s*a2[025]\b~i', 25, 'Estimasi tier MediaTek Helio entry'], ['~helio\s*p70\b~i', 40, 'Estimasi tier MediaTek Helio lama'],
        ['~helio\s*p65\b~i', 38, 'Estimasi tier MediaTek Helio lama'], ['~helio\s*p35\b~i', 32, 'Estimasi tier MediaTek Helio lama'],
        ['~helio\s*p22(?:t)?\b~i', 25, 'Estimasi tier MediaTek Helio entry lama'],
        ['~mediatek\s+g99\b~i', 52, 'Estimasi tier MediaTek Helio'], ['~mediatek\s+g35\b~i', 34, 'Estimasi tier MediaTek Helio'],
        ['~mt6592\b~i', 26, 'Estimasi tier MediaTek legacy'], ['~mt8768t?\b~i', 35, 'Estimasi tier MediaTek entry lama'],
        ['~mt8786\b~i', 44, 'Estimasi tier MediaTek entry-midrange'],
        ['~helio\s*g85\b~i', 44, 'Estimasi tier MediaTek Helio'],
        ['~helio\s*g80\b~i', 42, 'Estimasi tier MediaTek Helio'], ['~helio\s*g36\b~i', 33, 'Estimasi tier MediaTek Helio'],
        ['~unisoc.*t?820\b~i', 63, 'Estimasi tier Unisoc'], ['~unisoc.*t?760\b~i', 58, 'Estimasi tier Unisoc'],
        ['~unisoc.*t?618\b~i', 44, 'Estimasi tier Unisoc'], ['~unisoc.*t?616\b~i', 45, 'Estimasi tier Unisoc'],
        ['~unisoc.*t?612\b~i', 40, 'Estimasi tier Unisoc'], ['~unisoc.*t?610\b~i', 40, 'Estimasi tier Unisoc'],
        ['~unisoc.*t?700\b~i', 45, 'Estimasi tier Unisoc'], ['~unisoc.*sc9863a\b~i', 35, 'Estimasi tier Unisoc entry'],
        ['~unisoc.*sc9832e\b~i', 29, 'Estimasi tier Unisoc entry'], ['~unisoc.*t?606\b~i', 38, 'Estimasi tier Unisoc'],
        ['~spreadtrum.*sc8830\b~i', 20, 'Estimasi tier Spreadtrum legacy'],
    ];
    foreach ($rules as [$pattern, $score, $basis]) if (preg_match($pattern, $chipset)) return [(float)$score, true, $basis];
    return [50.0, true, 'Perkiraan default kelas menengah bawah; perlu review manual'];
}

function ensureIndex(PDO $pdo, string $table, string $index, string $columns, bool $unique = false): void {
    $check = $pdo->prepare('SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ?');
    $check->execute([$table, $index]);
    if ((int)$check->fetchColumn() > 0) return;
    $kind = $unique ? 'ADD UNIQUE INDEX' : 'ADD INDEX';
    $pdo->exec("ALTER TABLE `{$table}` {$kind} `{$index}` ({$columns})");
}

function ensureColumn(PDO $pdo, string $table, string $column, string $definition): void {
    $check = $pdo->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?');
    $check->execute([$table, $column]);
    if ((int)$check->fetchColumn() > 0) return;
    $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
}

function applyAdditiveMigration(PDO $pdo): void {
    $columns = [
        'front_camera_mp' => 'DECIMAL(8,2) NULL', 'screen_size_inch' => 'DECIMAL(6,2) NULL',
        'price_basis' => 'VARCHAR(255) NULL', 'data_status' => 'VARCHAR(120) NULL',
        'estimated_cells' => 'TEXT NULL', 'verification_source_url' => 'VARCHAR(500) NULL',
        'dataset_key' => 'CHAR(64) NULL', 'c7_estimated' => 'TINYINT(1) NOT NULL DEFAULT 0',
    ];
    foreach ($columns as $column => $definition) ensureColumn($pdo, 'alternatif', $column, $definition);
    ensureColumn($pdo, 'hasil_ranking', 'snapshot_json', 'LONGTEXT NULL');
    $pdo->exec("CREATE TABLE IF NOT EXISTS chipset_scores (
        id INT AUTO_INCREMENT PRIMARY KEY,
        chipset VARCHAR(150) NOT NULL UNIQUE,
        score DECIMAL(5,2) NOT NULL,
        is_estimated TINYINT(1) NOT NULL DEFAULT 1,
        basis VARCHAR(255) NOT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    ensureIndex($pdo, 'alternatif', 'uk_alternatif_dataset_key', '`dataset_key`', true);
    ensureIndex($pdo, 'alternatif', 'idx_alternatif_brand_status', '`merek`, `status_aktif`');
    ensureIndex($pdo, 'penilaian', 'idx_penilaian_kriteria_nilai_alternatif', '`kriteria_id`, `nilai`, `alternatif_id`');
    ensureIndex($pdo, 'hasil_ranking', 'idx_hasil_ranking_perhitungan_rank', '`perhitungan_id`, `peringkat`');
}

function backupDatabase(PDO $pdo, string $requestedPath = ''): string {
    if ($requestedPath !== '') {
        if (!is_file($requestedPath) || filesize($requestedPath) < 100) fail('File backup yang diberikan tidak valid.');
        return $requestedPath;
    }
    $backupDir = dirname(__DIR__, 2) . '/db-backups';
    if (!is_dir($backupDir) && !mkdir($backupDir, 0750, true) && !is_dir($backupDir)) fail('Folder backup tidak dapat dibuat.');
    $name = preg_replace('/[^a-zA-Z0-9_]+/', '_', (string)$pdo->query('SELECT DATABASE()')->fetchColumn());
    $path = $backupDir . '/' . $name . '_before_mobile_import_' . date('Ymd_His') . '.sql';
    $dump = getenv('SPK_MYSQLDUMP') ?: 'C:/xampp/mysql/bin/mysqldump.exe';
    if (!is_file($dump)) fail('mysqldump tidak ditemukan. Set SPK_MYSQLDUMP atau buat backup SQL manual sebelum import.');
    $host = getenv('SPK_DB_HOST') ?: 'localhost';
    $port = getenv('SPK_DB_PORT') ?: '3306';
    $user = getenv('SPK_DB_USER') ?: 'root';
    $password = getenv('SPK_DB_PASS') ?: '';
    $db = (string)$pdo->query('SELECT DATABASE()')->fetchColumn();
    $command = escapeshellarg($dump) . ' --host=' . escapeshellarg($host) . ' --port=' . escapeshellarg($port)
        . ' --user=' . escapeshellarg($user) . ' --default-character-set=utf8mb4 --single-transaction --quick --lock-tables=false';
    if ($password === '') $command .= ' --password=';
    else putenv('MYSQL_PWD=' . $password);
    $command .= ' ' . escapeshellarg($db);
    $pipes = [];
    $process = proc_open($command, [0 => ['pipe', 'r'], 1 => ['file', $path, 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($process)) fail('Gagal menjalankan mysqldump.');
    fclose($pipes[0]);
    $error = stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    $status = proc_close($process);
    if ($password !== '') putenv('MYSQL_PWD');
    if ($status !== 0 || !is_file($path) || filesize($path) < 100) fail('Backup SQL gagal: ' . trim((string)$error));
    return $path;
}

function writeCsv(array $rows, array $fields, string $path): void {
    $dir = dirname($path);
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) fail("Folder output tidak dapat dibuat: {$dir}");
    $file = fopen($path, 'wb');
    if (!$file) fail("CSV tidak dapat ditulis: {$path}");
    fwrite($file, "\xEF\xBB\xBF");
    fputcsv($file, $fields);
    foreach ($rows as $row) fputcsv($file, array_map(static fn($key) => $row[$key] ?? '', $fields));
    fclose($file);
}

function suggestRefreshRate(array $row): array {
    $brand = mb_strtolower($row['brand'], 'UTF-8');
    $model = mb_strtolower($row['model'], 'UTF-8');
    $year = (int)$row['year'];
    $price = (float)($row['price_idr'] ?? 0);
    $hz = 60;
    $confidence = 'sedang';
    $note = 'Aturan tier/tahun umum; verifikasi spesifikasi model secara manual.';

    if ($year > 0 && $year < 2020) {
        return [60, 'tinggi', 'Model lama sebelum 2020; nilai umum panel smartphone pada periode tersebut.'];
    }
    if ($brand === 'apple' || str_contains($model, 'iphone')) {
        if (preg_match('/\bpro\b/', $model)) {
            $hz = $year >= 2021 ? 120 : 60;
            $confidence = 'tinggi';
            $note = $year >= 2021 ? 'iPhone Pro seri 13 atau lebih baru: ProMotion 120 Hz.' : 'iPhone Pro generasi lama: umumnya 60 Hz.';
        } elseif ((preg_match('/iphone\s*(\d+)/', $model, $m) && (int)$m[1] >= 17) || str_contains($model, 'air')) {
            $hz = 120; $confidence = 'sedang'; $note = 'Generasi iPhone 17/Air memakai panel refresh rate tinggi.';
        } else {
            $hz = 60; $confidence = 'tinggi'; $note = 'iPhone non-Pro sebelum seri 17: panel 60 Hz.';
        }
    } elseif ($brand === 'samsung' && preg_match('/\b(galaxy\s*)?(s|note)\s*\d+|\bgalaxy\s*z\s*(fold|flip)/', $model)) {
        $hz = 120; $confidence = 'tinggi'; $note = 'Seri Samsung Galaxy S/Note flagship: panel 120 Hz.';
    } elseif ($brand === 'samsung' && preg_match('/\ba\s*(\d{1,2})\b/', $model, $m)) {
        $series = (int)$m[1];
        $hz = ($year >= 2022 && $series >= 2) || ($year >= 2020 && $series >= 3 && $price >= 4500000) ? 120 : ($series >= 1 && $year >= 2022 ? 90 : 60);
        $confidence = $series >= 2 ? 'sedang' : 'rendah';
        $note = "Samsung Galaxy A tier {$series} ditaksir dari tier harga dan tahun; cek varian regional.";
    } elseif ($brand === 'google' || str_contains($model, 'pixel')) {
        $hz = str_contains($model, 'pro') ? 120 : ($year >= 2023 ? 120 : 90);
        $confidence = 'sedang'; $note = 'Pixel Pro/tahun keluaran baru ditaksir 120 Hz; model standar lama 90 Hz.';
    } elseif ($brand === 'poco' || str_starts_with($model, 'poco ')) {
        $hz = preg_match('/\bf\s*\d+/', $model) ? 120 : (preg_match('/\bx\s*\d+/', $model) && $year >= 2022 ? 120 : 90);
        $confidence = preg_match('/\bf\s*\d+/', $model) ? 'tinggi' : 'sedang';
        $note = 'POCO F/X ditaksir panel refresh tinggi; seri M/entry ditaksir 90 Hz.';
    } elseif ($brand === 'xiaomi' && preg_match('/\bxiaomi\s*\d+/', $model)) {
        $hz = ($price >= 6000000 || preg_match('/\b(pro|ultra)\b/', $model)) ? 120 : 90;
        $confidence = 'sedang'; $note = 'Xiaomi flagship/Pro/Ultra ditaksir 120 Hz; seri utama lain 90 Hz.';
    } elseif ($brand === 'xiaomi' || str_contains($model, 'redmi')) {
        $hz = str_contains($model, 'note') ? (($price >= 4500000 || preg_match('/\b(pro\+?|turbo|k\d+)\b/', $model)) ? 120 : 90) : ($price >= 3500000 ? 90 : 60);
        $confidence = 'sedang';
        $note = 'Redmi ditaksir menurut seri/tier harga; refresh rate berbeda antarvarian.';
    } elseif ($brand === 'oneplus') {
        $hz = str_contains($model, 'nord') ? ($price >= 4000000 ? 120 : 90) : 120;
        $confidence = str_contains($model, 'nord') ? 'sedang' : 'tinggi';
        $note = 'OnePlus flagship ditaksir 120 Hz; Nord mengikuti tier harga.';
    } elseif ($brand === 'motorola') {
        $premium = str_contains($model, 'edge') || str_contains($model, 'razr');
        $hz = $premium ? 120 : ($price >= 4500000 ? 120 : 90);
        $confidence = $premium ? 'sedang' : 'rendah';
        $note = $premium ? 'Motorola Edge/Razr ditaksir panel 120 Hz.' : 'Moto G mengikuti tier harga; verifikasi varian.';
    } elseif ($brand === 'infinix') {
        $hz = str_contains($model, 'gt') ? 144 : (str_contains($model, 'note') && $price >= 3500000 ? 120 : (str_contains($model, 'hot') && $price < 2500000 ? 60 : 90));
        $confidence = str_contains($model, 'gt') ? 'sedang' : 'rendah';
        $note = 'Infinix GT/Note/Hot ditaksir menurut seri dan tier; varian berbeda perlu verifikasi.';
    } elseif ($brand === 'tecno') {
        $hz = str_contains($model, 'phantom') ? 120 : (str_contains($model, 'camon') && $price >= 4500000 ? 120 : (str_contains($model, 'spark') && $price < 2000000 ? 60 : 90));
        $confidence = str_contains($model, 'phantom') ? 'sedang' : 'rendah';
        $note = 'TECNO Phantom/Camon/Spark ditaksir menurut seri dan tier harga.';
    } elseif ($brand === 'realme') {
        $premium = str_contains($model, 'gt') || str_contains($model, 'pro');
        $hz = $premium || $price >= 4500000 ? 120 : (str_contains($model, 'c ') && $price < 2500000 ? 60 : 90);
        $confidence = $premium ? 'sedang' : 'rendah';
        $note = $premium ? 'realme GT/Pro ditaksir 120 Hz.' : 'realme C/angka mengikuti tier harga; verifikasi varian.';
    } elseif ($brand === 'vivo' || $brand === 'iqoo') {
        $premium = preg_match('/\b(x\s*\d+|x\s*fold|z\s*\d+|neo|pro|ultra)\b/', $model) === 1;
        $hz = $premium || $price >= 4500000 ? 120 : ($price >= 2500000 ? 90 : 60);
        $confidence = $premium ? 'sedang' : 'rendah';
        $note = 'Seri vivo X/iQOO Z atau tier harga atas ditaksir 120 Hz; periksa varian.';
    } elseif ($brand === 'oppo') {
        $premium = preg_match('/\b(find|reno)\b/', $model) === 1;
        $hz = $premium ? 120 : ($price >= 2500000 ? 90 : 60);
        $confidence = $premium ? 'sedang' : 'rendah';
        $note = 'OPPO Find/Reno ditaksir 120 Hz; seri A mengikuti tier harga.';
    } elseif (in_array($brand, ['huawei', 'honor'], true)) {
        $premium = preg_match('/\b(mate|pura|magic|pro|ultra)\b/', $model) === 1 || ($brand === 'honor' && preg_match('/\b\d{3}\b/', $model));
        $hz = $premium ? 120 : ($price >= 2500000 ? 90 : 60);
        $confidence = $premium ? 'sedang' : 'rendah';
        $note = 'Seri flagship/Honor angka terbaru ditaksir 120 Hz; periksa varian regional.';
    } else {
        $hz = $price >= 6000000 ? 120 : ($price >= 2500000 ? 90 : 60);
        $confidence = 'rendah';
        $note = 'Pola seri tidak jelas; nilai umum diperkirakan dari tier harga dan tahun.';
    }
    if (!in_array($hz, [60, 90, 120, 144, 165], true)) $hz = 60;
    return [$hz, $confidence, $note];
}

function createRefreshMap(array $mapping): void {
    $rows = [];
    foreach ($mapping as $code => $phone) {
        [$hz, $confidence, $note] = suggestRefreshRate($phone);
        $rows[] = ['kode' => $code, 'merek' => $phone['brand'], 'model' => $phone['model'], 'tahun' => $phone['year'], 'refresh_hz' => $hz, 'sumber' => 'aturan', 'keyakinan' => $confidence, 'catatan' => $note];
    }
    writeCsv($rows, ['kode','merek','model','tahun','refresh_hz','sumber','keyakinan','catatan'], REFRESH_MAP);
}

function readRefreshMap(array &$mapping): array {
    $needsGeneration = !is_file(REFRESH_MAP) || in_array('--refresh-map-regenerate', $GLOBALS['argv'], true);
    if ($needsGeneration) {
        createRefreshMap($mapping);
        if (in_array('--apply', $GLOBALS['argv'], true)) fail('Peta C7 baru saja dibuat. Tinjau data/refresh_rate_map.csv terlebih dahulu, lalu jalankan ulang --apply.');
    }
    $handle = fopen(REFRESH_MAP, 'rb');
    if ($handle === false) fail('File peta refresh rate tidak dapat dibaca.');
    $header = fgetcsv($handle);
    if (($header[0] ?? '') !== 'kode' && isset($header[0]) && str_starts_with($header[0], "\xEF\xBB\xBF")) $header[0] = substr($header[0], 3);
    $required = ['kode','merek','model','tahun','refresh_hz','sumber','keyakinan','catatan'];
    if ($header !== $required) fail('Header data/refresh_rate_map.csv harus: ' . implode(',', $required));
    $byKey = [];
    while (($values = fgetcsv($handle)) !== false) {
        if (count($values) !== count($required)) fail('Ada baris dengan jumlah kolom salah pada refresh_rate_map.csv.');
        $r = array_combine($required, $values);
        $key = dataIdentityKey($r['merek'], $r['model']);
        if (trim($r['refresh_hz']) === '') fail("Refresh rate kosong pada {$r['kode']} ({$r['merek']} {$r['model']}).");
        $hz = filter_var($r['refresh_hz'], FILTER_VALIDATE_INT);
        if (!in_array($hz, [60,90,120,144,165], true)) fail("Refresh rate tidak valid pada {$r['kode']} ({$r['merek']} {$r['model']}).");
        if (!in_array($r['sumber'], ['aturan','manual'], true) || !in_array($r['keyakinan'], ['tinggi','sedang','rendah'], true)) fail("Sumber/keyakinan tidak valid pada {$r['kode']}.");
        if (isset($byKey[$key])) fail("Model duplikat di refresh_rate_map.csv: {$r['merek']} {$r['model']}.");
        $byKey[$key] = ['kode' => trim($r['kode']), 'merek' => trim($r['merek']), 'model' => trim($r['model']), 'tahun' => (int)$r['tahun'], 'refresh_hz' => $hz, 'sumber' => $r['sumber'], 'keyakinan' => $r['keyakinan'], 'catatan' => trim($r['catatan'])];
    }
    fclose($handle);
    if (count($byKey) !== count($mapping)) fail('refresh_rate_map.csv harus berisi tepat ' . count($mapping) . ' model unik; terbaca ' . count($byKey) . '.');
    $confidenceCounts = ['tinggi' => 0, 'sedang' => 0, 'rendah' => 0];
    $brandDistribution = [];
    foreach ($mapping as $code => &$phone) {
        $key = dataIdentityKey($phone['brand'], $phone['model']);
        if (!isset($byKey[$key])) fail("Model belum ada di refresh_rate_map.csv: {$phone['brand']} {$phone['model']}.");
        $entry = $byKey[$key];
        if ($entry['kode'] !== $code || $entry['tahun'] !== (int)$phone['year']) fail("Kode/tahun di refresh_rate_map.csv tidak cocok untuk {$phone['brand']} {$phone['model']}; jalankan ulang untuk meregenerasi, lalu tinjau ulang.");
        $phone['c7_gerak_hz'] = $entry['refresh_hz'];
        $phone['c7_estimated'] = $entry['sumber'] === 'aturan' ? 1 : 0;
        $phone['c7_confidence'] = $entry['keyakinan'];
        $phone['c7_source'] = $entry['sumber'];
        $phone['c7_note'] = $entry['catatan'];
        $confidenceCounts[$entry['keyakinan']]++;
        $brandDistribution[$phone['brand']][$entry['refresh_hz']] = ($brandDistribution[$phone['brand']][$entry['refresh_hz']] ?? 0) + 1;
    }
    unset($phone);
    return [$confidenceCounts, $brandDistribution];
}

function snapshotHistory(PDO $pdo): int {
    $stmt = $pdo->query("SELECT hr.id AS result_id, a.id AS alternative_id, a.kode, a.merek, a.model, a.chipset, a.tahun_rilis, a.status_aktif, k.id AS criterion_id, k.kode AS criterion_code, pn.nilai
        FROM hasil_ranking hr JOIN alternatif a ON a.id = hr.alternatif_id
        LEFT JOIN penilaian pn ON pn.alternatif_id = a.id
        LEFT JOIN kriteria k ON k.id = pn.kriteria_id
        WHERE hr.snapshot_json IS NULL ORDER BY hr.id");
    $snapshots = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $id = (int)$row['result_id'];
        if (!isset($snapshots[$id])) $snapshots[$id] = [
            'alternatif_id' => (int)$row['alternative_id'], 'kode' => $row['kode'], 'merek' => $row['merek'],
            'model' => $row['model'], 'chipset' => $row['chipset'], 'tahun_rilis' => (int)$row['tahun_rilis'],
            'status_aktif' => (int)$row['status_aktif'], 'nilai' => [], 'nilai_by_kode' => [],
        ];
        if ($row['criterion_id'] !== null) {
            $snapshots[$id]['nilai'][(int)$row['criterion_id']] = (float)$row['nilai'];
            $snapshots[$id]['nilai_by_kode'][$row['criterion_code']] = (float)$row['nilai'];
        }
    }
    $update = $pdo->prepare('UPDATE hasil_ranking SET snapshot_json = ? WHERE id = ? AND snapshot_json IS NULL');
    foreach ($snapshots as $id => $snapshot) $update->execute([json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $id]);
    return count($snapshots);
}

function writeReports(array $mapping, array $oldRows, array $scoreRows, int $datasetRows, int $duplicates, int $snapshotCount, string $backupPath, bool $applied): void {
    $changes = [];
    $legacyOutsideDataset = [];
    $lowConfidenceRefresh = [];
    $refreshDistribution = [];
    $refreshConfidence = ['tinggi' => 0, 'sedang' => 0, 'rendah' => 0];
    foreach ($oldRows as $code => $old) {
        $same = isset($mapping[$code]) && datasetKey($old['merek'], $old['model']) === $mapping[$code]['match_key'];
        if (!$same) $legacyOutsideDataset[] = '| ' . $code . ' | ' . $old['merek'] . ' ' . $old['model'] . ' | Tetap tersimpan; dinonaktifkan saat apply agar alternatif aktif mengikuti dataset. |';
    }
    foreach ($mapping as $code => $phone) {
        $hz = (int)$phone['c7_gerak_hz'];
        $brand = $phone['brand'];
        $refreshDistribution[$brand][$hz] = ($refreshDistribution[$brand][$hz] ?? 0) + 1;
        $refreshConfidence[$phone['c7_confidence']]++;
        if ($phone['c7_confidence'] === 'rendah') $lowConfidenceRefresh[] = '| ' . $code . ' | ' . $brand . ' | ' . $phone['model'] . ' | ' . $hz . ' | ' . ($phone['c7_note'] ?? '') . ' |';
    }
    ksort($refreshDistribution, SORT_NATURAL | SORT_FLAG_CASE);
    $refreshDistributionRows = [];
    foreach ($refreshDistribution as $brand => $counts) {
        ksort($counts, SORT_NUMERIC);
        $parts = [];
        foreach ($counts as $hz => $count) $parts[] = "{$hz} Hz: {$count}";
        $refreshDistributionRows[] = '| ' . $brand . ' | ' . implode('<br>', $parts) . ' |';
    }
    foreach ($mapping as $code => $new) {
        if (!isset($oldRows[$code]) || datasetKey($oldRows[$code]['merek'], $oldRows[$code]['model']) !== $new['match_key']) continue;
        $old = $oldRows[$code];
        $delta = [];
        foreach (['merek' => 'brand', 'model' => 'model', 'chipset' => 'chipset', 'tahun_rilis' => 'year'] as $oldKey => $newKey) {
            if ((string)$old[$oldKey] !== (string)$new[$newKey]) $delta[] = "{$oldKey}: `{$old[$oldKey]}` → `{$new[$newKey]}`";
        }
        $oldVals = $old['values'] ?? [];
        foreach (['C1' => 'price_idr', 'C2' => 'ram_gb', 'C3' => 'battery_mah', 'C4' => 'camera_rear_mp', 'C6' => 'weight_g'] as $criterion => $field) {
            if (isset($oldVals[$criterion]) && (float)$oldVals[$criterion] !== (float)$new[$field]) $delta[] = "{$criterion}: `{$oldVals[$criterion]}` → `{$new[$field]}`";
        }
        $delta[] = 'C5: dipertahankan ' . (isset($oldVals['C5']) ? '`' . $oldVals['C5'] . '`' : '(nilai lama tidak tersedia)');
        $changes[] = '| ' . $code . ' | ' . $old['merek'] . ' ' . $old['model'] . ' | ' . $new['brand'] . ' ' . $new['model'] . ' | ' . implode('<br>', $delta) . ' |';
    }
    $guessed = array_values(array_filter($scoreRows, static fn($r) => (int)$r['is_estimated'] === 1));
    $chipsetTable = array_map(static fn($r) => '| ' . str_replace('|', '/', $r['chipset']) . ' | ' . $r['score'] . ' | ' . str_replace('|', '/', $r['basis']) . ' |', $guessed);
    $contents = "# Laporan perubahan dataset smartphone\n\n"
        . "- Status import: **" . ($applied ? 'diterapkan' : 'dry-run') . "**\n"
        . "- Dataset valid: **{$datasetRows}** baris unik dari 1.015 baris berisi.\n"
        . "- Baris duplikat yang digabungkan: **{$duplicates}**; prioritas sumber: diverifikasi web, dikoreksi via web, dataset asli, belum diverifikasi.\n"
        . "- Snapshot riwayat lama: " . ($applied ? "**{$snapshotCount} hasil**.\n" : "**belum dibuat (dry-run)**; akan dibuat sebelum perubahan alternatif.\n")
        . "- Backup SQL: " . ($backupPath !== '' ? "`{$backupPath}`\n" : "belum dibuat karena dry-run.\n")
        . "- Workbook menyediakan C1-C6; C7 gerak (Hz) dipasangkan dari `data/refresh_rate_map.csv` karena kolom itu tidak ada di workbook. Semua 996 nilai C7 lolos validasi dan sumber/keyakinan dicatat per model.\n"
        . "- Skor C5 untuk ID lama A01–A50 tidak ditulis ulang. Perbedaan skor terhadap chipset dataset perlu pemeriksaan manual.\n"
        . "- Seluruh chipset mapping tersedia di `data/chipset_scores.csv`; nilai `is_estimated=1` adalah skor heuristic dan perlu review.\n"
        . "- Peta C7 yang dipakai: `data/refresh_rate_map.csv`; semua sumber `aturan` disimpan dengan `alternatif.c7_estimated=1`, nilai `manual` dengan flag 0.\n"
        . "- Koreksi spesifikasi yang kosong diisi dari sumber pabrikan/regulasi: Realme 15 5G 185 g; Motorola Edge 60 Fusion 180,1 g; Moto G96 178 g; iQOO Z10 199 g; Infinix GT 30 Pro 188 g; Google Pixel 11 Pro Fold kamera utama 48 MP dan berat 238 g (8,4 oz dikonversi); Motorola Edge 70 Neo 204 g; iPhone Duo 4.883 mAh berdasarkan label energi EU yang dilaporkan sumber teknologi. URL sumber tersimpan pada kolom `verification_source_url`.\n\n"
        . "## Perubahan A01–A50\n\n| Kode | Sebelum | Sesudah | Perbedaan |\n|---|---|---|---|\n"
        . implode("\n", $changes) . "\n\n## Skor chipset hasil estimasi\n\n| Chipset | Skor / 100 | Dasar tier (estimasi) |\n|---|---:|---|\n"
        . implode("\n", $chipsetTable) . "\n";
    $contents .= "\n## Baris lama di luar dataset\n\n| Kode | Model lama | Penanganan |\n|---|---|---|\n"
        . implode("\n", $legacyOutsideDataset)
        . "\n\nBaris lama tidak dihapus. Snapshot hasil perhitungan diambil sebelum status aktifnya dinonaktifkan.\n";
    $contents .= "\n## Keyakinan pemetaan C7\n\n- Tinggi: **{$refreshConfidence['tinggi']}**\n- Sedang: **{$refreshConfidence['sedang']}**\n- Rendah: **{$refreshConfidence['rendah']}**\n"
        . "\n## Distribusi refresh rate C7 per merek\n\n| Merek | Jumlah per refresh rate |\n|---|---|\n"
        . implode("\n", $refreshDistributionRows)
        . "\n\n## Model dengan keyakinan rendah untuk C7\n\n| Kode | Merek | Model | Hz | Catatan |\n|---|---|---|---:|---|\n"
        . implode("\n", $lowConfidenceRefresh) . "\n";
    if (!is_dir(dirname(REPORT_OUTPUT))) mkdir(dirname(REPORT_OUTPUT), 0755, true);
    file_put_contents(REPORT_OUTPUT, $contents);
}

$args = $argv;
$apply = in_array('--apply', $args, true);
$input = DEFAULT_INPUT;
$backupArg = '';
foreach ($args as $arg) {
    if (str_starts_with($arg, '--input=')) $input = substr($arg, 8);
    if (str_starts_with($arg, '--backup=')) $backupArg = substr($arg, 9);
}

$raw = readWorkbook($input);
[$rows, $duplicateKeys] = normalizeRows($raw);
if (count($rows) !== 996) fail('Jumlah baris unik berbeda dari dataset yang diharapkan (996), terbaca ' . count($rows) . '; hentikan sebelum menyimpan.');

require __DIR__ . '/../backend/config/koneksi.php';
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$criterionRows = $pdo->query("SELECT id, kode FROM kriteria WHERE status_aktif = 1")->fetchAll(PDO::FETCH_KEY_PAIR);
$criteria = [];
foreach ($criterionRows as $id => $code) $criteria[(string)$code] = (int)$id;
foreach (['C1', 'C2', 'C3', 'C4', 'C5', 'C6'] as $code) if (!isset($criteria[$code])) fail("Kriteria aktif {$code} tidak ditemukan.");
$unsupportedCriteria = array_values(array_diff(array_keys($criteria), ['C1','C2','C3','C4','C5','C6','C7']));
if ($apply && $unsupportedCriteria) fail('Import database ditahan: kriteria aktif ' . implode(', ', $unsupportedCriteria) . ' tidak memiliki aturan pemetaan tervalidasi; data belum diubah.');


$old = $pdo->query("SELECT a.id,a.kode,a.merek,a.model,a.chipset,a.tahun_rilis,a.gambar,p.nilai AS c5
    FROM alternatif a LEFT JOIN penilaian p ON p.alternatif_id=a.id AND p.kriteria_id={$criteria['C5']}
    WHERE a.kode REGEXP '^A[0-9]+$' ORDER BY CAST(SUBSTRING(a.kode,2) AS UNSIGNED)")->fetchAll(PDO::FETCH_ASSOC);
if (count(array_filter($old, static fn($r) => (int)substr($r['kode'], 1) <= 50)) !== 50) fail('Database harus memiliki tepat A01–A50 sebelum import.');
$oldByCode = [];
$oldByKey = [];
$knownChipScores = [];
foreach ($old as $record) {
    $code = $record['kode'];
    if ((int)substr($code, 1) > 50) continue;
    $record['values'] = [];
    $valueStmt = $pdo->prepare('SELECT k.kode,pn.nilai FROM penilaian pn JOIN kriteria k ON k.id=pn.kriteria_id WHERE pn.alternatif_id=?');
    $valueStmt->execute([(int)$record['id']]);
    foreach ($valueStmt->fetchAll(PDO::FETCH_ASSOC) as $value) $record['values'][$value['kode']] = (float)$value['nilai'];
    $oldByCode[$code] = $record;
    $oldByKey[datasetKey($record['merek'], $record['model'])] = $record;
}
$knownQuery = $pdo->query("SELECT a.chipset, AVG(pn.nilai) AS score FROM alternatif a JOIN penilaian pn ON pn.alternatif_id=a.id
    JOIN kriteria k ON k.id=pn.kriteria_id AND k.kode='C5' WHERE a.kode REGEXP '^A[0-9]+$' GROUP BY a.chipset");
foreach ($knownQuery as $r) $knownChipScores[normalizedChipset($r['chipset'])] = (float)$r['score'];

$scoreByChipset = [];
foreach ($rows as &$row) {
    [$score, $estimated, $basis] = guessedChipsetScore($row['chipset'], $knownChipScores);
    $row['processor_score'] = $score;
    $row['processor_score_estimated'] = $estimated ? 1 : 0;
    $row['processor_score_basis'] = $basis;
    $scoreByChipset[normalizedChipset($row['chipset'])] = [
        'chipset' => $row['chipset'], 'score' => number_format($score, 2, '.', ''),
        'is_estimated' => $estimated ? 1 : 0, 'basis' => $basis,
    ];
}
unset($row);
$scoreRows = array_values($scoreByChipset);
usort($scoreRows, static fn($a, $b) => strcasecmp($a['chipset'], $b['chipset']));

$hasDatasetKey = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='alternatif' AND column_name='dataset_key'")->fetchColumn() > 0;
$datasetColumn = $hasDatasetKey ? 'dataset_key' : 'NULL AS dataset_key';
$existing = $pdo->query("SELECT id,kode,merek,model,{$datasetColumn},gambar FROM alternatif ORDER BY CAST(SUBSTRING(kode,2) AS UNSIGNED)")->fetchAll(PDO::FETCH_ASSOC);
$existingByDatasetKey = [];
foreach ($existing as $r) if (!empty($r['dataset_key'])) $existingByDatasetKey[(string)$r['dataset_key']] = $r;
$existingByModelKey = [];
foreach ($oldByCode as $r) $existingByModelKey[datasetKey($r['merek'], $r['model'])] = $r;
$usedKeys = [];
$mapping = [];
foreach ($rows as $row) {
    $key = $row['dataset_key'];
    $match = $existingByDatasetKey[$key] ?? $existingByModelKey[$row['match_key']] ?? null;
    if ($match !== null && !isset($mapping[$match['kode']])) {
        $mapping[$match['kode']] = $row + ['existing_id' => (int)$match['id'], 'old_image' => $match['gambar']];
        $usedKeys[$key] = true;
    }
}

$maxCode = 0;
foreach ($existing as $r) if (preg_match('/^A(\d+)$/', $r['kode'], $m)) $maxCode = max($maxCode, (int)$m[1]);
$nextCode = max(51, $maxCode + 1);
foreach ($rows as $row) {
    if (isset($usedKeys[$row['dataset_key']])) continue;
    $code = 'A' . str_pad((string)$nextCode++, 2, '0', STR_PAD_LEFT);
    $mapping[$code] = $row + ['existing_id' => 0, 'old_image' => null];
    $usedKeys[$row['dataset_key']] = true;
}
if (count($mapping) !== count($rows)) fail('Pemetaan dataset tidak satu-ke-satu.');
uksort($mapping, static fn($a, $b) => (int)substr($a, 1) <=> (int)substr($b, 1));
[$refreshConfidenceCounts, $refreshByBrand] = readRefreshMap($mapping);
$missingC7 = count(array_filter($mapping, static fn($row) => !isset($row['c7_gerak_hz']) || !in_array($row['c7_gerak_hz'], [60,90,120,144,165], true)));
if ($apply && $missingC7 > 0) fail("Import database ditahan: {$missingC7} model belum memiliki nilai refresh_hz di data/refresh_rate_map.csv; data belum diubah.");

$csvFields = ['kode','brand','model','chipset','year','price_idr','ram_gb','battery_mah','camera_rear_mp','camera_front_mp','processor_score','processor_score_estimated','weight_g','screen_size_inch','c7_gerak_hz','c7_estimated','c7_confidence','c7_source','c7_note','data_status','estimated_cells','price_basis','verification_source_url','image_slug'];
$csvRows = [];
foreach ($mapping as $code => $row) $csvRows[] = ['kode' => $code] + $row;
writeCsv($csvRows, $csvFields, CSV_OUTPUT);
writeCsv($scoreRows, ['chipset','score','is_estimated','basis'], SCORES_OUTPUT);

$backupPath = '';
$snapshotCount = 0;
if ($apply) {
    $backupPath = backupDatabase($pdo, $backupArg);
    applyAdditiveMigration($pdo);
    $pdo->beginTransaction();
    try {
        $snapshotCount = snapshotHistory($pdo);
        $updateAlt = $pdo->prepare('UPDATE alternatif SET kode=?,merek=?,model=?,chipset=?,gambar=?,tahun_rilis=?,status_aktif=1,front_camera_mp=?,screen_size_inch=?,price_basis=?,data_status=?,estimated_cells=?,verification_source_url=?,dataset_key=?,c7_estimated=? WHERE id=?');
        $insertAlt = $pdo->prepare('INSERT INTO alternatif (kode,merek,model,chipset,gambar,tahun_rilis,status_aktif,front_camera_mp,screen_size_inch,price_basis,data_status,estimated_cells,verification_source_url,dataset_key,c7_estimated) VALUES (?,?,?,?,?,?,1,?,?,?,?,?,?,?,?)');
        $upsertValue = $pdo->prepare('INSERT INTO penilaian (alternatif_id,kriteria_id,nilai) VALUES (?,?,?) ON DUPLICATE KEY UPDATE nilai=VALUES(nilai)');
        $upsertScore = $pdo->prepare('INSERT INTO chipset_scores (chipset,score,is_estimated,basis) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE score=VALUES(score),is_estimated=VALUES(is_estimated),basis=VALUES(basis)');
        $oldIds = [];
        foreach ($oldByCode as $code => $oldRow) $oldIds[$code] = (int)$oldRow['id'];
        foreach ($mapping as $code => $row) {
            $id = (int)$row['existing_id'];
            $slugPath = '../frontend/public/images/smartphones/' . $row['image_slug'] . '.webp';
            $asset = __DIR__ . '/' . $slugPath;
            $imagePath = is_file($asset) ? $slugPath : ($id > 0 ? ($row['old_image'] ?: null) : null);
            $values = [
                'C1' => $row['price_idr'], 'C2' => $row['ram_gb'], 'C3' => $row['battery_mah'],
                'C4' => $row['camera_rear_mp'], 'C5' => $row['processor_score'], 'C6' => $row['weight_g'],
            ];
            if (isset($criteria['C7'])) $values['C7'] = $row['c7_gerak_hz'];
            if ($id > 0) {
                $updateAlt->execute([$code,$row['brand'],$row['model'],$row['chipset'],$imagePath,$row['year'],$row['camera_front_mp'],$row['screen_size_inch'],$row['price_basis'],$row['data_status'],$row['estimated_cells'],$row['verification_source_url'] ?: null,$row['dataset_key'],$row['c7_estimated'],$id]);
            } else {
                $insertAlt->execute([$code,$row['brand'],$row['model'],$row['chipset'],$imagePath,$row['year'],$row['camera_front_mp'],$row['screen_size_inch'],$row['price_basis'],$row['data_status'],$row['estimated_cells'],$row['verification_source_url'] ?: null,$row['dataset_key'],$row['c7_estimated']]);
                $id = (int)$pdo->lastInsertId();
            }
            foreach ($values as $criterionCode => $value) {
                if ($criterionCode === 'C5' && isset($oldIds[$code])) continue;
                $upsertValue->execute([$id,$criteria[$criterionCode],$value]);
            }
        }
        $deactivateLegacy = $pdo->prepare('UPDATE alternatif SET status_aktif=0 WHERE id=?');
        foreach ($oldByCode as $code => $oldRow) {
            $isSameModel = isset($mapping[$code]) && datasetKey($oldRow['merek'], $oldRow['model']) === $mapping[$code]['match_key'];
            if (!$isSameModel) $deactivateLegacy->execute([(int)$oldRow['id']]);
        }
        foreach ($scoreRows as $scoreRow) $upsertScore->execute([$scoreRow['chipset'],$scoreRow['score'],$scoreRow['is_estimated'],$scoreRow['basis']]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        fail('Import dibatalkan dan transaksi di-rollback: ' . $e->getMessage());
    }
}

writeReports($mapping, $oldByCode, $scoreRows, count($rows), count($raw) - count($rows), $snapshotCount, $backupPath, $apply);
echo 'Mode: ' . ($apply ? 'APPLY' : 'DRY-RUN') . PHP_EOL;
echo 'Baris sumber berisi: ' . count($raw) . PHP_EOL;
echo 'Baris unik setelah deduplikasi: ' . count($rows) . PHP_EOL;
echo 'Baris duplikat digabung: ' . (count($raw) - count($rows)) . PHP_EOL;
echo 'Chipset unik: ' . count($scoreRows) . '; heuristic: ' . count(array_filter($scoreRows, static fn($r) => (int)$r['is_estimated'] === 1)) . PHP_EOL;
echo 'C7 keyakinan: tinggi=' . $refreshConfidenceCounts['tinggi'] . ', sedang=' . $refreshConfidenceCounts['sedang'] . ', rendah=' . $refreshConfidenceCounts['rendah'] . PHP_EOL;
echo "Distribusi C7 per merek (Hz => jumlah):\n";
foreach ($refreshByBrand as $brand => $counts) {
    ksort($counts, SORT_NUMERIC);
    $parts = [];
    foreach ($counts as $hz => $count) $parts[] = $hz . '=>' . $count;
    echo '  ' . $brand . ': ' . implode(', ', $parts) . PHP_EOL;
}
$mappingCodes = array_keys($mapping);
echo 'Kode alternatif: ' . implode(', ', array_slice($mappingCodes, 0, 5)) . ' ... ' . $mappingCodes[array_key_last($mappingCodes)] . PHP_EOL;
echo 'CSV: ' . CSV_OUTPUT . PHP_EOL;
echo 'Skor: ' . SCORES_OUTPUT . PHP_EOL;
echo 'Peta C7: ' . REFRESH_MAP . PHP_EOL;
echo 'Laporan: ' . REPORT_OUTPUT . PHP_EOL;
if ($apply) echo "Backup: {$backupPath}\nSnapshot riwayat: {$snapshotCount}\n";
