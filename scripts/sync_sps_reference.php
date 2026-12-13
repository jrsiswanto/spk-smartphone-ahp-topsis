<?php
declare(strict_types=1);

/** Seed the workbook's 50 reference alternatives into the additive TOPSIS table. */
require __DIR__ . '/../backend/config/koneksi.php';

$csvPath = __DIR__ . '/../data/sps_reference_50.csv';
if (!is_file($csvPath)) {
    fwrite(STDERR, "File referensi SPS tidak ditemukan: {$csvPath}\n");
    exit(1);
}

$file = fopen($csvPath, 'rb');
if ($file === false) {
    fwrite(STDERR, "File referensi SPS tidak dapat dibaca.\n");
    exit(1);
}
$headers = fgetcsv($file);
$expectedHeaders = ['kode_sps', 'merek', 'model', 'c1_harga', 'c2_ram', 'c3_baterai', 'c4_kamera', 'c5_skor_prosesor', 'c6_berat'];
if ($headers !== $expectedHeaders) {
    fclose($file);
    fwrite(STDERR, "Header CSV referensi SPS tidak sesuai.\n");
    exit(1);
}

$pdo = $conn->pdo;
$find = $pdo->prepare("SELECT id, kode, merek, model FROM alternatif WHERE status_aktif = 1 AND LOWER(merek) = LOWER(?) AND LOWER(model) = LOWER(?)");
$findValue = $pdo->prepare("SELECT k.kode, pn.nilai FROM penilaian pn JOIN kriteria k ON k.id = pn.kriteria_id AND k.status_aktif = 1 WHERE pn.alternatif_id = ?");
$upsert = $pdo->prepare("INSERT INTO sps_reference_topsis (alternatif_id, kode_sps, merek_sps, model_sps, c1_harga, c2_ram, c3_baterai, c4_kamera, c5_prosesor, c6_berat) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE kode_sps = VALUES(kode_sps), merek_sps = VALUES(merek_sps), model_sps = VALUES(model_sps), c1_harga = VALUES(c1_harga), c2_ram = VALUES(c2_ram), c3_baterai = VALUES(c3_baterai), c4_kamera = VALUES(c4_kamera), c5_prosesor = VALUES(c5_prosesor), c6_berat = VALUES(c6_berat)");
$requiredCodes = ['C1', 'C2', 'C3', 'C4', 'C5', 'C6'];
$rows = [];
$usedIds = [];
$usedCodes = [];
$issues = [];
$line = 1;

while (($values = fgetcsv($file)) !== false) {
    $line++;
    if (count($values) !== count($expectedHeaders)) {
        $issues[] = "Baris {$line}: jumlah kolom tidak sesuai.";
        continue;
    }
    $row = array_combine($expectedHeaders, $values);
    $code = trim((string)$row['kode_sps']);
    $brand = trim((string)$row['merek']);
    $model = trim((string)$row['model']);
    if ($code === '' || $brand === '' || $model === '' || isset($usedCodes[$code])) {
        $issues[] = "Baris {$line}: kode/merek/model kosong atau kode duplikat.";
        continue;
    }
    foreach (array_slice($expectedHeaders, 3) as $column) {
        if (!is_numeric($row[$column]) || (float)$row[$column] <= 0) {
            $issues[] = "Baris {$line}: {$column} harus berupa angka positif.";
        }
    }
    $find->execute([$brand, $model]);
    $matches = $find->fetchAll(PDO::FETCH_ASSOC);
    if (count($matches) !== 1) {
        $issues[] = "Baris {$line}: {$brand} {$model} cocok dengan " . count($matches) . ' alternatif aktif (harus tepat satu).';
        continue;
    }
    $alternative = $matches[0];
    $alternativeId = (int)$alternative['id'];
    if (isset($usedIds[$alternativeId])) {
        $issues[] = "Baris {$line}: alternatif database dipetakan lebih dari sekali.";
        continue;
    }

    $findValue->execute([$alternativeId]);
    $currentValues = [];
    foreach ($findValue->fetchAll(PDO::FETCH_ASSOC) as $value) $currentValues[$value['kode']] = (float)$value['nilai'];
    foreach (['C1' => 'c1_harga', 'C2' => 'c2_ram', 'C3' => 'c3_baterai', 'C4' => 'c4_kamera', 'C6' => 'c6_berat'] as $criterion => $column) {
        if (!isset($currentValues[$criterion]) || abs($currentValues[$criterion] - (float)$row[$column]) > 0.01) {
            $issues[] = "Baris {$line}: nilai database {$criterion} untuk {$brand} {$model} tidak sama dengan SPS.";
        }
    }

    $usedIds[$alternativeId] = true;
    $usedCodes[$code] = true;
    $rows[] = [$alternativeId, $code, $brand, $model, (float)$row['c1_harga'], (float)$row['c2_ram'], (float)$row['c3_baterai'], (float)$row['c4_kamera'], (float)$row['c5_skor_prosesor'], (float)$row['c6_berat']];
}
fclose($file);

if (count($rows) !== 50) $issues[] = 'CSV harus memiliki tepat 50 model; ditemukan ' . count($rows) . '.';
if ($issues) {
    fwrite(STDERR, implode(PHP_EOL, array_unique($issues)) . PHP_EOL);
    exit(1);
}

$pdo->beginTransaction();
try {
    foreach ($rows as $row) $upsert->execute($row);
    $stored = (int)$pdo->query('SELECT COUNT(*) FROM sps_reference_topsis')->fetchColumn();
    if ($stored !== 50) throw new RuntimeException("Tabel referensi berisi {$stored} baris; seharusnya 50.");
    $pdo->commit();
    echo "Sinkronisasi SPS berhasil: 50 alternatif dipetakan. Jumlah alternatif utama tidak berubah.\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, 'Sinkronisasi SPS dibatalkan: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
