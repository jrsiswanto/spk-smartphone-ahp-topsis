<?php
/**
 * Endpoint Matriks Data Nilai Kriteria (Alternatif x Kriteria)
 * GET  -> Ambil matriks seluruh smartphone aktif x kriteria aktif (Login)
 *         ?action=template_csv -> Unduh template CSV matriks nilai (Admin)
 * POST -> Simpan perubahan nilai per smartphone / batch (Admin)
 *         ?action=import_csv -> Import massal matriks nilai dari file CSV (Admin)
 */

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/auth_helper.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

function fetchActiveKriteria(mysqli $conn): array {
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
    $resAlt = $conn->query("SELECT id, kode FROM alternatif WHERE status_aktif = 1 ORDER BY kode ASC LIMIT 3");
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
    if ($search !== '') {
        $sEsc = $conn->real_escape_string($search);
        $sqlAlt .= " AND (kode LIKE '%{$sEsc}%' OR merek LIKE '%{$sEsc}%' OR model LIKE '%{$sEsc}%')";
    }
    $sqlAlt .= " ORDER BY kode ASC, id ASC";

    $resAlt = $conn->query($sqlAlt);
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

if ($method === 'POST' && $action === 'import_csv') {
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        sendJson(false, 'File CSV wajib diunggah.', null, 400);
    }

    $tmpPath = $_FILES['file']['tmp_name'];
    $handle = fopen($tmpPath, 'r');
    if (!$handle) {
        sendJson(false, 'Gagal membaca file CSV.', null, 500);
    }

    $firstLine = fgets($handle);
    if ($firstLine === false) {
        fclose($handle);
        sendJson(false, 'File CSV kosong.', null, 400);
    }
    $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine);
    $delimiter = (substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';
    rewind($handle);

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
            $stmtUpsert->execute();
        }
        $berhasil++;
    }

    fclose($handle);
    $stmtUpsert->close();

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

    $stmt = $conn->prepare("INSERT INTO penilaian (alternatif_id, kriteria_id, nilai) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)");
    $updatedCount = 0;

    foreach ($items as $item) {
        $aid = (int)($item['alternatif_id'] ?? 0);
        $nilaiMap = $item['nilai'] ?? [];
        if ($aid <= 0 || !is_array($nilaiMap)) {
            sendJson(false, 'ID alternatif atau nilai tidak valid.', null, 400);
        }
        foreach ($nilaiMap as $kid => $val) {
            if ($val === '' || $val === null) continue;
            if (!is_numeric($val) || (float)$val <= 0) {
                sendJson(false, 'Semua nilai kriteria harus berupa angka lebih besar dari 0.', null, 400);
            }
            $kidInt = (int)$kid;
            $valFloat = (float)$val;
            $stmt->bind_param('iid', $aid, $kidInt, $valFloat);
            $stmt->execute();
            $updatedCount++;
        }
    }
    $stmt->close();

    sendJson(true, "Berhasil menyimpan {$updatedCount} nilai kriteria.");
}

sendJson(false, 'Metode HTTP tidak didukung.', null, 405);
