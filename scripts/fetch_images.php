<?php
declare(strict_types=1);

/**
 * Fetch product images from Wikimedia Commons only when the file title matches
 * the model and Commons exposes a reusable CC0/CC BY/CC BY-SA/public-domain license.
 * Run with internet access. Unmatched devices keep the existing React fallback.
 */

const INPUT_CSV = __DIR__ . '/../data/mobiles_dataset_normalized.csv';
const IMAGE_DIR = __DIR__ . '/../frontend/public/images/smartphones';
const CACHE_FILE = __DIR__ . '/../data/commons_image_cache.json';
const ATTRIBUTION_FILE = IMAGE_DIR . '/ATTRIBUTION.csv';
const REPORT_FILE = __DIR__ . '/../docs/laporan_gambar.md';

function requestUrl(string $url, bool $binary = false): string|false {
    if (!function_exists('curl_init')) throw new RuntimeException('Ekstensi cURL PHP belum aktif.');
    $attempt = 0;
    while (++$attempt <= 3) {
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_USERAGENT => 'SPKSmartphoneDataset/1.0 (educational use; Wikimedia Commons attribution enabled)',
            CURLOPT_HTTPHEADER => ['Accept: ' . ($binary ? 'image/*' : 'application/json')],
        ]);
        $body = curl_exec($curl);
        $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_error($curl);
        curl_close($curl);
        if ($body !== false && $status >= 200 && $status < 300) return $body;
        if ($attempt < 3) sleep($attempt);
        else fwrite(STDERR, "Request gagal HTTP {$status}: {$error}\n");
    }
    return false;
}

function modelTokens(string $brand, string $model): array {
    $model = preg_replace('/\b\d+(?:\.\d+)?\s*(?:GB|TB)\b/i', ' ', $model) ?? $model;
    $text = mb_strtolower($brand . ' ' . $model, 'UTF-8');
    $tokens = preg_split('/[^a-z0-9]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $stop = ['5g','4g','gb','tb','the','series','smartphone','phone','mobile','global','edition'];
    return array_values(array_unique(array_filter($tokens, static fn($t) => strlen($t) > 1 && !in_array($t, $stop, true))));
}

function candidateMatches(string $title, array $tokens): bool {
    $normalized = mb_strtolower(str_replace('_', ' ', $title), 'UTF-8');
    $normalized = preg_replace('/[^a-z0-9]+/u', ' ', $normalized) ?? $normalized;
    $hits = 0;
    foreach ($tokens as $token) if (preg_match('/(?:^|\s)' . preg_quote($token, '/') . '(?:$|\s)/', $normalized)) $hits++;
    $required = min(3, count($tokens));
    return $required > 0 && $hits >= $required;
}

function allowedLicense(string $license): bool {
    $license = mb_strtolower(trim($license), 'UTF-8');
    return $license === 'cc0' || str_contains($license, 'public domain')
        || preg_match('/^cc by(?:-sa)?(?:\s|$)/', $license) === 1;
}

function makeWebp(string $bytes, string $path): bool {
    $image = @imagecreatefromstring($bytes);
    if (!$image) return false;
    $width = imagesx($image); $height = imagesy($image);
    if ($width < 80 || $height < 80) { imagedestroy($image); return false; }
    $scale = min(1, 600 / max($width, $height));
    $newWidth = max(1, (int)round($width * $scale));
    $newHeight = max(1, (int)round($height * $scale));
    $resized = imagecreatetruecolor($newWidth, $newHeight);
    imagealphablending($resized, false); imagesavealpha($resized, true);
    imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
    imagedestroy($image);
    foreach ([82, 74, 66, 58] as $quality) {
        ob_start(); imagewebp($resized, null, $quality); $webp = ob_get_clean();
        if (is_string($webp) && strlen($webp) < 81920) {
            file_put_contents($path, $webp); imagedestroy($resized); return true;
        }
    }
    imagedestroy($resized);
    return false;
}

if (!is_file(INPUT_CSV)) {
    fwrite(STDERR, "CSV bersih belum ada. Jalankan php scripts/import_mobile_dataset.php terlebih dahulu.\n");
    exit(1);
}
if (!function_exists('imagecreatefromstring') || !function_exists('imagewebp')) {
    throw new RuntimeException('Ekstensi GD PHP dengan dukungan WebP harus aktif di XAMPP (extension=gd).');
}
if (!is_dir(IMAGE_DIR) && !mkdir(IMAGE_DIR, 0755, true) && !is_dir(IMAGE_DIR)) throw new RuntimeException('Folder gambar tidak dapat dibuat.');
$cache = is_file(CACHE_FILE) ? (json_decode((string)file_get_contents(CACHE_FILE), true) ?: []) : [];
$handle = fopen(INPUT_CSV, 'rb');
$header = fgetcsv($handle);
if (($header[0] ?? '') !== 'kode' && str_starts_with((string)($header[0] ?? ''), "\xEF\xBB\xBF")) $header[0] = substr($header[0], 3);
$rows = [];
while (($values = fgetcsv($handle)) !== false) if (count($values) >= count($header)) $rows[] = array_combine($header, array_slice($values, 0, count($header)));
fclose($handle);
$models = [];
foreach ($rows as $row) $models[$row['image_slug']] ??= $row;
$limit = null; $dryRun = in_array('--dry-run', $argv, true); $syncDb = in_array('--sync-db', $argv, true);
foreach ($argv as $arg) if (str_starts_with($arg, '--limit=')) $limit = max(0, (int)substr($arg, 8));
$attributions = [];
if (is_file(ATTRIBUTION_FILE)) {
    $existingAttributions = fopen(ATTRIBUTION_FILE, 'rb');
    if ($existingAttributions !== false) {
        fgetcsv($existingAttributions);
        while (($record = fgetcsv($existingAttributions)) !== false) {
            if (count($record) >= 7) $attributions[$record[0]] = $record;
        }
        fclose($existingAttributions);
    }
}
$attempted = 0;
$downloaded = 0;
$failed = [];
foreach ($models as $slug => $row) {
    $path = IMAGE_DIR . '/' . $slug . '.webp';
    if (is_file($path) && filesize($path) < 81920) { $downloaded++; continue; }
    if ($limit !== null && $attempted >= $limit) { $failed[] = $slug; continue; }
    $attempted++;
    $tokens = modelTokens((string)$row['brand'], (string)$row['model']);
    $query = rawurlencode('"' . $row['brand'] . ' ' . preg_replace('/\b\d+(?:\.\d+)?\s*(?:GB|TB)\b/i', '', $row['model']) . '"');
    $searchUrl = 'https://commons.wikimedia.org/w/api.php?action=query&generator=search&gsrsearch=' . $query . '&gsrnamespace=6&gsrlimit=8&prop=imageinfo&iiprop=url%7Cextmetadata&iiurlwidth=600&format=json&formatversion=2';
    $entry = $cache[$slug] ?? null;
    if ($entry === null) {
        $body = requestUrl($searchUrl);
        $entry = $body !== false ? json_decode($body, true) : null;
        $cache[$slug] = $entry ?: ['no_result' => true, 'at' => date(DATE_ATOM)];
        file_put_contents(CACHE_FILE, json_encode($cache, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        usleep(1100000);
    }
    $pages = $entry['query']['pages'] ?? [];
    $chosen = null;
    foreach ($pages as $page) {
        $info = $page['imageinfo'][0] ?? [];
        $meta = $info['extmetadata'] ?? [];
        $license = trim(strip_tags((string)($meta['LicenseShortName']['value'] ?? '')));
        $title = (string)($page['title'] ?? '');
        if (!allowedLicense($license) || !candidateMatches($title, $tokens)) continue;
        if (empty($info['thumburl']) || empty($info['descriptionurl'])) continue;
        $chosen = ['title' => $title, 'url' => $info['thumburl'], 'description' => $info['descriptionurl'],
            'author' => trim(strip_tags((string)($meta['Artist']['value'] ?? 'Unknown'))), 'license' => $license,
            'license_url' => trim(strip_tags((string)($meta['LicenseUrl']['value'] ?? ''))),
            'credit' => trim(strip_tags((string)($meta['Credit']['value'] ?? ''))),
        ];
        break;
    }
    if (!$chosen) { $failed[] = $slug; continue; }
    $bytes = requestUrl($chosen['url'], true);
    if ($bytes === false || !makeWebp($bytes, $path)) { $failed[] = $slug; continue; }
    $attributions[$slug . '.webp'] = [$slug . '.webp', $chosen['title'], $chosen['description'], $chosen['author'], $chosen['license'], $chosen['license_url'], $chosen['credit']];
    $downloaded++;
    if (!$dryRun) echo "Saved {$slug}.webp\n";
    usleep(1100000);
}

if (!$dryRun) {
    $out = fopen(ATTRIBUTION_FILE, 'wb');
    fputcsv($out, ['image_file','commons_file','source_url','author','license','license_url','credit']);
    foreach ($attributions as $line) {
        if (is_file(IMAGE_DIR . '/' . $line[0]) && filesize(IMAGE_DIR . '/' . $line[0]) < 81920) fputcsv($out, $line);
    }
    fclose($out);
    if ($syncDb) {
        require __DIR__ . '/../backend/config/koneksi.php';
        $update = $pdo->prepare('UPDATE alternatif SET gambar=? WHERE kode=? AND dataset_key IS NOT NULL');
        foreach ($rows as $row) {
            $path = '../frontend/public/images/smartphones/' . $row['image_slug'] . '.webp';
            if (is_file(IMAGE_DIR . '/' . $row['image_slug'] . '.webp')) $update->execute([$path, $row['kode']]);
        }
    }
}
$fallbackModels = max(0, count($models) - $downloaded);
$report = "# Laporan gambar smartphone\n\n"
    . '- Model dasar unik: **' . count($models) . "**\n"
    . '- Gambar Commons yang lolos validasi judul/lisensi dan disimpan: **' . $downloaded . "**\n"
    . '- Model yang masih memakai ilustrasi fallback React: **' . $fallbackModels . "**\n"
    . '- Syarat lisensi: CC0, Public Domain, CC BY, atau CC BY-SA; file dibatasi maksimal 600 px dan 80 KB.\n'
    . '- Sumber dan atribusi: `frontend/public/images/smartphones/ATTRIBUTION.csv`.\n'
    . '- Model tanpa pasangan nama/lisensi tepercaya ada di cache `data/commons_image_cache.json` dan memakai fallback yang sudah tersedia.\n'
    . ($syncDb ? '- Kolom `alternatif.gambar` disinkronkan untuk file yang berhasil diunduh.\n' : '- Sinkron DB belum dijalankan. Setelah import data, jalankan ulang dengan `--sync-db`.\n');
if (!$dryRun) file_put_contents(REPORT_FILE, $report);
echo "Base models: " . count($models) . ", downloaded/available: {$downloaded}, fallback: {$fallbackModels}.\n";
