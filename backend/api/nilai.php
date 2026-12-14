<?php
/**
 * Endpoint Matriks Data Nilai Kriteria (Alternatif x Kriteria)
 * GET  -> Ambil matriks seluruh smartphone aktif x kriteria aktif (Login)
 *         ?action=template_csv -> Unduh template CSV matriks nilai (Admin)
 * POST -> Simpan/hapus perubahan nilai per smartphone / batch (Admin)
 * DELETE -> Hapus satu nilai alternatif (Admin)
 *         ?action=import_csv -> Import massal matriks nilai dari file CSV (Admin)
 */

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/auth_helper.php';
require_once __DIR__ . '/../helpers/import_file.php';
require_once __DIR__ . '/../helpers/domain_validation.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

function fetchActiveKriteria(PdoCompatConnection $conn): array {
    $res = $conn->query("SELECT id, kode, nama, jenis, satuan FROM kriteria WHERE status_aktif = 1 ORDER BY id ASC");
    $list = [];
    while ($row = $res->fetch_assoc()) {
        $row['id'] = (int)$row['id'];
        $list[] = $row;
    }
    return $list;
}

if ($method === 'GET' && $action === 'template_csv') {
    requireAdmin($conn);
    $kriteria = fetchActiveKriteria($conn);

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="template_import_nilai.csv"');

    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");

    $headers = ['kode'];
    foreach ($kriteria as $k) {
        $headers[] = $k['kode'];
    }
    fputcsv($out, $headers);

    // Sertakan 3 contoh baris dari data smartphone aktif pertama
    $resAlt = $conn->query("SELECT id, kode FROM alternatif WHERE status_aktif = 1 ORDER BY CAST(SUBSTRING(kode, 2) AS UNSIGNED) ASC LIMIT 3");
    while ($a = $resAlt->fetch_assoc()) {
        $aid = (int)$a['id'];
        $row = [$a['kode']];
        $resP = $conn->query("SELECT kriteria_id, nilai FROM penilaian WHERE alternatif_id = {$aid}");
        $map = [];
        while ($rp = $resP->fetch_assoc()) {
            $map[(int)$rp['kriteria_id']] = $rp['nilai'];
        }
        foreach ($kriteria as $k) {
            $row[] = $map[$k['id']] ?? '';
        }
        fputcsv($out, $row);
    }

    fclose($out);
    exit();
}

if ($method === 'GET') {
    getAuthUser($conn);
    $kriteria = fetchActiveKriteria($conn);
    $search = trim((string)($_GET['search'] ?? ''));

    $sqlAlt = "SELECT id, kode, merek, model, chipset, tahun_rilis, status_aktif FROM alternatif WHERE status_aktif = 1";
    $queryParams = [];
    if ($search !== '') {
        $sqlAlt .= ' AND (kode LIKE ? OR merek LIKE ? OR model LIKE ?)';
        $needle = "%{$search}%";
        $queryParams = [$needle, $needle, $needle];
    }
    $sqlAlt .= " ORDER BY CAST(SUBSTRING(kode, 2) AS UNSIGNED) ASC, id ASC";

    $resAlt = $conn->query($sqlAlt, $queryParams);
    $rows = [];
    $ids = [];
    while ($a = $resAlt->fetch_assoc()) {
        $aid = (int)$a['id'];
        $a['id'] = $aid;
        $a['tahun_rilis'] = (int)$a['tahun_rilis'];
        $a['status_aktif'] = (int)$a['status_aktif'];
        $a['nilai'] = [];
        $rows[$aid] = $a;
        $ids[] = $aid;
    }

    if (count($ids) > 0) {
        $idList = implode(',', $ids);
        $resP = $conn->query("SELECT alternatif_id, kriteria_id, nilai FROM penilaian WHERE alternatif_id IN ({$idList})");
        while ($rp = $resP->fetch_assoc()) {
            $aid = (int)$rp['alternatif_id'];
            $kid = (int)$rp['kriteria_id'];
            if (isset($rows[$aid])) {
                $rows[$aid]['nilai'][$kid] = (float)$rp['nilai'];
            }
        }
    }

    $belumLengkap = 0;
    foreach ($rows as &$r) {
        $lengkap = true;
        foreach ($kriteria as $k) {
            if (!isset($r['nilai'][$k['id']])) {
                $lengkap = false;
                break;
            }
        }
        $r['lengkap'] = $lengkap;
        if (!$lengkap) {
            $belumLengkap++;
        }
    }
    unset($r);

    sendJson(true, 'Matriks nilai kriteria berhasil dimuat.', [
        'kriteria' => $kriteria,
        'rows' => array_values($rows),
        'belum_lengkap' => $belumLengkap,
    ]);
}

// Operasi tulis khusus Admin
requireAdmin($conn);

if ($method === 'POST' && in_array($action, ['import_csv', 'preview_import'], true)) {
    try {
        $extension = validateSpreadsheetUpload($_FILES['file'] ?? []);
        $parsedFile = readSpreadsheetRows($_FILES['file']['tmp_name'], $extension);
    } catch (Throwable $e) {
        sendJson(false, $e->getMessage(), null, 400);
    }
    $allRows = $parsedFile['rows'];
    if (!$allRows) sendJson(false, 'File kosong.', null, 400);
    $validation = validateNilaiImportRows($conn, $allRows, fetchActiveKriteria($conn));
    if ($action === 'preview_import') {
        sendJson(true, count($validation['errors']) ? 'Pratinjau menemukan kesalahan validasi.' : 'Pratinjau matriks nilai valid.', [
            'headers' => $allRows[0],
            'rows' => array_slice(array_slice($allRows, 1), 0, 10),
            'total_baris' => max(0, count($allRows) - 1),
            'validasi' => $validation,
        ]);
    }
    if ($validation['errors']) sendJson(false, 'Import dibatalkan. Perbaiki seluruh kesalahan validasi terlebih dahulu.', ['validasi' => $validation], 422);
    $delimiter = $parsedFile['delimiter'];
    $handle = spreadsheetRowsAsStream($allRows, $delimiter);

    $rawHeaders = fgetcsv($handle, 0, $delimiter);
    if (!$rawHeaders || count($rawHeaders) < 2) {
        fclose($handle);
        sendJson(false, 'Header CSV minimal berisi kolom "kode" dan kolom kode kriteria (misal C1, C2, ...).', null, 400);
    }

    $headers = array_map(function ($h) {
        $h = preg_replace('/^\xEF\xBB\xBF/', '', (string)$h);
        return strtolower(trim($h));
    }, $rawHeaders);

    $kodeIdx = array_search('kode', $headers, true);
    if ($kodeIdx === false) {
        $kodeIdx = array_search('kode_smartphone', $headers, true);
    }
    if ($kodeIdx === false) {
        fclose($handle);
        sendJson(false, 'Kolom "kode" tidak ditemukan pada header CSV.', null, 400);
    }

    $kriteriaList = fetchActiveKriteria($conn);
    $kriteriaColMap = [];
    foreach ($kriteriaList as $k) {
        $kl = strtolower($k['kode']);
        $nl = strtolower($k['nama']);
        foreach ($headers as $idx => $h) {
            if ($h === $kl || $h === $nl) {
                $kriteriaColMap[$idx] = $k['id'];
            }
        }
    }

    if (count($kriteriaColMap) === 0) {
        fclose($handle);
        sendJson(false, 'Tidak ada kolom kriteria yang cocok dengan kriteria aktif (contoh: C1, C2, C3, C4, C5, C6).', null, 400);
    }

    // Peta kode -> alternatif_id
    $altMap = [];
    $resA = $conn->query("SELECT id, UPPER(kode) AS kode FROM alternatif");
    while ($ra = $resA->fetch_assoc()) {
        $altMap[$ra['kode']] = (int)$ra['id'];
    }

    $stmtUpsert = $conn->prepare("INSERT INTO penilaian (alternatif_id, kriteria_id, nilai) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)");

    $totalBaris = 0;
    $berhasil = 0;
    $gagal = 0;
    $detailGagal = [];
    $lineNo = 1;

    $conn->begin_transaction();
    try {
    while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
        $lineNo++;
        $nonEmpty = array_filter($row, fn($v) => trim((string)$v) !== '');
        if (count($nonEmpty) === 0) continue;
        $totalBaris++;

        $kode = strtoupper(trim((string)($row[$kodeIdx] ?? '')));
        if ($kode === '' || !isset($altMap[$kode])) {
            $gagal++;
            $detailGagal[] = ['baris' => $lineNo, 'kode' => $kode ?: '-', 'alasan' => "Kode smartphone '{$kode}' tidak ditemukan di database."];
            continue;
        }
        $aid = $altMap[$kode];

        $parsed = [];
        $valid = true;
        $errReason = '';
        foreach ($kriteriaColMap as $cIdx => $kid) {
            $valRaw = trim((string)($row[$cIdx] ?? ''));
            if ($valRaw === '') {
                $valid = false;
                $errReason = "Nilai kolom '" . ($rawHeaders[$cIdx] ?? $cIdx) . "' kosong.";
                break;
            }
            $clean = str_replace(' ', '', $valRaw);
            if (!is_numeric($clean) || (float)$clean <= 0) {
                $valid = false;
                $errReason = "Nilai '{$valRaw}' pada kolom '" . ($rawHeaders[$cIdx] ?? $cIdx) . "' harus berupa angka > 0.";
                break;
            }
            $parsed[$kid] = (float)$clean;
        }

        if (!$valid) {
            $gagal++;
            $detailGagal[] = ['baris' => $lineNo, 'kode' => $kode, 'alasan' => $errReason];
            continue;
        }

        foreach ($parsed as $kid => $val) {
            $stmtUpsert->bind_param('iid', $aid, $kid, $val);
            if (!$stmtUpsert->execute()) throw new RuntimeException('Gagal menyimpan nilai pada baris ' . $lineNo . ': ' . $stmtUpsert->error);
        }
        $berhasil++;
    }

    fclose($handle);
    $stmtUpsert->close();
    $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        sendJson(false, 'Import dibatalkan dan seluruh perubahan di-rollback: ' . $e->getMessage(), ['berhasil'=>0,'gagal'=>count($validation['records'])], 500);
    }

    sendJson(true, "Import CSV nilai selesai: {$berhasil} baris berhasil diperbarui, {$gagal} baris gagal.", [
        'total_baris' => $totalBaris,
        'berhasil' => $berhasil,
        'gagal' => $gagal,
        'detail_gagal' => $detailGagal,
    ]);
}

if ($method === 'POST') {
    $body = getJsonBody();

    // Mendukung simpan satuan ({alternatif_id, nilai:{...}}) atau batch ({items:[...]})
    $items = [];
    if (isset($body['items']) && is_array($body['items'])) {
        $items = $body['items'];
    } elseif (isset($body['alternatif_id']) && isset($body['nilai']) && is_array($body['nilai'])) {
        $items[] = [
            'alternatif_id' => $body['alternatif_id'],
            'nilai' => $body['nilai'],
        ];
    } else {
        sendJson(false, 'Format payload tidak valid. Kirim alternatif_id dan objek nilai.', null, 400);
    }

    $operations = [];
    foreach ($items as $item) {
        $aid = (int)($item['alternatif_id'] ?? 0);
        $nilaiMap = $item['nilai'] ?? [];
        if ($aid <= 0 || !is_array($nilaiMap)) {
            sendJson(false, 'ID alternatif atau nilai tidak valid.', null, 400);
        }
        foreach ($nilaiMap as $kid => $val) {
            $kidInt = (int)$kid;
            if ($kidInt <= 0) {
                sendJson(false, 'ID kriteria tidak valid.', null, 400);
            }
            $pair = $conn->prepare('SELECT a.id AS alternatif_id, k.id AS kriteria_id, k.kode, k.nama, k.satuan FROM alternatif a JOIN kriteria k ON k.status_aktif = 1 WHERE a.id = ? AND a.status_aktif = 1 AND k.id = ? LIMIT 1');
            $pair->bind_param('ii', $aid, $kidInt);
            $pair->execute();
            $criterion = $pair->get_result()->fetch_assoc();
            $pair->close();
            if (!$criterion) sendJson(false, 'Smartphone dan kriteria harus tersedia serta aktif.', null, 422);
            if ($val !== '' && $val !== null) {
                $reason = validateCriterionValue($val, $criterion);
                if ($reason) sendJson(false, "Nilai {$criterion['nama']} {$reason}.", null, 400);
            }
            $operations[] = ['aid'=>$aid,'kid'=>$kidInt,'code'=>(string)$criterion['kode'],'value'=>($val === '' || $val === null) ? null : (float)$val];
        }
    }
    $spsTableResult = $conn->query("SELECT COUNT(*) AS c FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'sps_reference_topsis'");
    $hasSpsReference = (int)($spsTableResult->fetch_assoc()['c'] ?? 0) === 1;
    $spsColumnByCode = [
        'C1' => 'c1_harga', 'C2' => 'c2_ram', 'C3' => 'c3_baterai',
        'C4' => 'c4_kamera', 'C5' => 'c5_prosesor', 'C6' => 'c6_berat',
    ];
    $conn->begin_transaction();
    try {
        foreach ($operations as $op) {
            if ($op['value'] === null) {
                $stmt = $conn->prepare('DELETE FROM penilaian WHERE alternatif_id = ? AND kriteria_id = ?');
                $stmt->bind_param('ii', $op['aid'], $op['kid']);
            } else {
                $stmt = $conn->prepare('INSERT INTO penilaian (alternatif_id, kriteria_id, nilai) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)');
                $stmt->bind_param('iid', $op['aid'], $op['kid'], $op['value']);
            }
            if (!$stmt->execute()) throw new RuntimeException($stmt->error);
            $stmt->close();
            // Keep the SPS calculation snapshot in sync only for criteria actually edited.
            // This preserves the workbook baseline for untouched fields (notably processor).
            if ($hasSpsReference && $op['value'] !== null && isset($spsColumnByCode[$op['code']])) {
                $column = $spsColumnByCode[$op['code']];
                $stmtSps = $conn->prepare("UPDATE sps_reference_topsis SET `{$column}` = ? WHERE alternatif_id = ?");
                $stmtSps->bind_param('di', $op['value'], $op['aid']);
                if (!$stmtSps->execute()) throw new RuntimeException($stmtSps->error);
                $stmtSps->close();
            }
        }
        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        sendJson(false, 'Tidak ada perubahan nilai yang disimpan: ' . $e->getMessage(), null, 500);
    }

    sendJson(true, 'Berhasil menyimpan/menghapus ' . count($operations) . ' nilai kriteria.');
}

if ($method === 'DELETE') {
    $body = getJsonBody();
    $altId = (int)($body['alternatif_id'] ?? 0);
    $kriteriaId = (int)($body['kriteria_id'] ?? 0);
    if ($altId <= 0 || $kriteriaId <= 0) {
        sendJson(false, 'ID alternatif dan kriteria wajib diisi.', null, 400);
    }
    $pair = $conn->prepare('SELECT 1 FROM alternatif a JOIN kriteria k ON k.status_aktif = 1 WHERE a.id = ? AND a.status_aktif = 1 AND k.id = ? LIMIT 1');
    $pair->bind_param('ii', $altId, $kriteriaId);
    $pair->execute();
    $validPair = $pair->get_result()->num_rows === 1;
    $pair->close();
    if (!$validPair) sendJson(false, 'Smartphone dan kriteria harus tersedia serta aktif.', null, 422);
    $stmt = $conn->prepare('DELETE FROM penilaian WHERE alternatif_id = ? AND kriteria_id = ?');
    $stmt->bind_param('ii', $altId, $kriteriaId);
    if (!$stmt->execute()) {
        sendJson(false, 'Gagal menghapus nilai kriteria.', null, 500);
    }
    $stmt->close();
    if ($stmt->affected_rows !== 1) sendJson(false, 'Nilai alternatif tidak ditemukan.', null, 404);
    sendJson(true, 'Nilai alternatif berhasil dihapus.');
}

sendJson(false, 'Metode HTTP tidak didukung.', null, 405);
