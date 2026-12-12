<?php
/**
 * Endpoint CRUD Data Smartphone, Filter Katalog, Template CSV, dan Import CSV
 * GET    -> Daftar/detail smartphone (Login); ?action=template_csv untuk unduh template CSV
 * POST   -> Tambah smartphone satuan (Admin); ?action=import_csv untuk import massal fgetcsv()
 * PUT    -> Edit data smartphone (Admin)
 * DELETE -> Soft delete jika sudah dipakai di riwayat perhitungan, atau hapus permanen (Admin)
 */

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/auth_helper.php';
require_once __DIR__ . '/../helpers/import_file.php';
require_once __DIR__ . '/../helpers/domain_validation.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

/**
 * Ambil seluruh kriteria aktif terurut
 */
function getActiveKriteriaList(PdoCompatConnection $conn): array {
    $res = $conn->query("SELECT id, kode, nama, jenis, satuan FROM kriteria WHERE status_aktif = 1 ORDER BY id ASC");
    $list = [];
    while ($row = $res->fetch_assoc()) {
        $row['id'] = (int)$row['id'];
        $list[] = $row;
    }
    return $list;
}

function saveSmartphoneImage(array $file): string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Foto gagal diunggah. Coba pilih file kembali.');
    }
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException('Ukuran foto maksimal 5 MB.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name'] ?? '');
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extensions[$mime]) || @getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('Format foto harus JPG, PNG, atau WebP yang valid.');
    }

    $directory = __DIR__ . '/../uploads/smartphones';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Folder penyimpanan foto tidak dapat dibuat.');
    }
    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) {
        throw new RuntimeException('Foto gagal disimpan di server.');
    }
    return 'uploads/smartphones/' . $filename;
}

function deleteSmartphoneImage(?string $path): void {
    if (!$path || !preg_match('~^uploads/smartphones/[a-f0-9]{32}\\.(jpg|png|webp)$~', $path)) return;
    $absolutePath = __DIR__ . '/../' . $path;
    if (is_file($absolutePath)) @unlink($absolutePath);
}

function smartphoneRequestBody(): array {
    if (str_contains(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'multipart/form-data')) {
        $body = $_POST;
        if (isset($body['nilai']) && is_string($body['nilai'])) {
            $body['nilai'] = json_decode($body['nilai'], true) ?? [];
        }
        return $body;
    }
    return getJsonBody();
}

if ($method === 'GET' && $action === 'template_csv') {
    requireAdmin($conn);
    $kriteria = getActiveKriteriaList($conn);

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="template_import_smartphone.csv"');

    $out = fopen('php://output', 'w');
    // UTF-8 BOM agar terbuka rapi di Microsoft Excel
    fwrite($out, "\xEF\xBB\xBF");

    $headers = ['kode', 'merek', 'model', 'chipset', 'tahun_rilis'];
    foreach ($kriteria as $k) {
        $headers[] = $k['kode'];
    }
    fputcsv($out, $headers);

    // Contoh 2 baris pengisian (gunakan kode baru seperti A51, A52 agar tidak duplikat)
    $sample1 = ['A51', 'Samsung', 'Galaxy A56 5G 256GB', 'Exynos 1580', '2025'];
    $sample2 = ['A52', 'Xiaomi', 'Redmi Note 14 Pro 256GB', 'Dimensity 7300-Ultra', '2025'];
    $defaultVals1 = ['C1' => 6499000, 'C2' => 8, 'C3' => 5000, 'C4' => 50, 'C5' => 75, 'C6' => 198];
    $defaultVals2 = ['C1' => 4599000, 'C2' => 8, 'C3' => 5500, 'C4' => 200, 'C5' => 72, 'C6' => 190];

    foreach ($kriteria as $k) {
        $sample1[] = $defaultVals1[$k['kode']] ?? 50;
        $sample2[] = $defaultVals2[$k['kode']] ?? 50;
    }
    fputcsv($out, $sample1);
    fputcsv($out, $sample2);
    fclose($out);
    exit();
}

if ($method === 'GET') {
    getAuthUser($conn);
    $kriteria = getActiveKriteriaList($conn);

    // Detail 1 smartphone
    if (isset($_GET['id']) && (int)$_GET['id'] > 0) {
        $id = (int)$_GET['id'];
        $stmt = $conn->prepare("SELECT * FROM alternatif WHERE id = ? LIMIT 1");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res = $stmt->get_result();
        if (!$res || $res->num_rows === 0) {
            sendJson(false, 'Smartphone tidak ditemukan.', null, 404);
        }
        $hp = $res->fetch_assoc();
        $stmt->close();

        $hp['id'] = (int)$hp['id'];
        $hp['tahun_rilis'] = (int)$hp['tahun_rilis'];
        $hp['status_aktif'] = (int)$hp['status_aktif'];

        $nilaiMap = [];
        $resN = $conn->query("SELECT kriteria_id, nilai FROM penilaian WHERE alternatif_id = {$id}");
        while ($rn = $resN->fetch_assoc()) {
            $nilaiMap[(int)$rn['kriteria_id']] = (float)$rn['nilai'];
        }

        $spesifikasi = [];
        foreach ($kriteria as $k) {
            $spesifikasi[] = [
                'kriteria_id' => $k['id'],
                'kode' => $k['kode'],
                'nama' => $k['nama'],
                'jenis' => $k['jenis'],
                'satuan' => $k['satuan'],
                'nilai' => $nilaiMap[$k['id']] ?? null,
            ];
        }
        $hp['nilai'] = $nilaiMap;
        $hp['spesifikasi'] = $spesifikasi;

        sendJson(true, 'Detail smartphone berhasil dimuat.', $hp);
    }

    // Daftar smartphone + filter katalog
    $search = trim((string)($_GET['search'] ?? ''));
    $merek = trim((string)($_GET['merek'] ?? ''));
    $maxHarga = isset($_GET['max_harga']) && $_GET['max_harga'] !== '' ? (float)$_GET['max_harga'] : null;
    $minRam = isset($_GET['min_ram']) && $_GET['min_ram'] !== '' ? (float)$_GET['min_ram'] : null;
    $minBaterai = isset($_GET['min_baterai']) && $_GET['min_baterai'] !== '' ? (float)$_GET['min_baterai'] : null;

    // Admin and catalog lists operate on currently eligible alternatives only;
    // inactive legacy rows remain stored for referential history preservation.
    $where = ['status_aktif = 1'];
    $queryParams = [];
    if ($merek !== '' && strtolower($merek) !== 'semua') {
        $where[] = 'LOWER(merek) = LOWER(?)';
        $queryParams[] = $merek;
    }
    if ($search !== '') {
        $where[] = '(kode LIKE ? OR merek LIKE ? OR model LIKE ? OR chipset LIKE ?)';
        $needle = "%{$search}%";
        array_push($queryParams, $needle, $needle, $needle, $needle);
    }

    $sql = "SELECT id, kode, merek, model, chipset, gambar, tahun_rilis, status_aktif, created_at, updated_at FROM alternatif";
    if (count($where) > 0) {
        $sql .= " WHERE " . implode(' AND ', $where);
    }
    $sql .= " ORDER BY CAST(SUBSTRING(kode, 2) AS UNSIGNED) ASC, id ASC";

    $res = $conn->query($sql, $queryParams);
    $items = [];
    $ids = [];
    while ($row = $res->fetch_assoc()) {
        $row['id'] = (int)$row['id'];
        $row['tahun_rilis'] = (int)$row['tahun_rilis'];
        $row['status_aktif'] = (int)$row['status_aktif'];
        $row['nilai'] = [];
        $row['nilai_by_kode'] = [];
        $items[$row['id']] = $row;
        $ids[] = $row['id'];
    }

    // Ambil seluruh nilai kriteria untuk smartphone yang dimuat
    if (count($ids) > 0) {
        $idList = implode(',', $ids);
        $resP = $conn->query("
            SELECT pn.alternatif_id, pn.kriteria_id, k.kode, pn.nilai
            FROM penilaian pn
            JOIN kriteria k ON k.id = pn.kriteria_id
            WHERE pn.alternatif_id IN ({$idList})
        ");
        while ($rp = $resP->fetch_assoc()) {
            $aid = (int)$rp['alternatif_id'];
            $kid = (int)$rp['kriteria_id'];
            $val = (float)$rp['nilai'];
            if (isset($items[$aid])) {
                $items[$aid]['nilai'][$kid] = $val;
                $items[$aid]['nilai_by_kode'][$rp['kode']] = $val;
            }
        }
    }

    // Terapkan filter berbasis kriteria (C1 Harga, C2 RAM, C3 Baterai) jika ada
    $filtered = [];
    foreach ($items as $it) {
        $harga = $it['nilai_by_kode']['C1'] ?? null;
        $ram = $it['nilai_by_kode']['C2'] ?? null;
        $baterai = $it['nilai_by_kode']['C3'] ?? null;

        if ($maxHarga !== null && ($harga === null || $harga > $maxHarga)) {
            continue;
        }
        if ($minRam !== null && ($ram === null || $ram < $minRam)) {
            continue;
        }
        if ($minBaterai !== null && ($baterai === null || $baterai < $minBaterai)) {
            continue;
        }
        $filtered[] = $it;
    }

    // Daftar merek unik untuk dropdown filter
    $merekList = [];
    $resM = $conn->query("SELECT DISTINCT merek FROM alternatif WHERE status_aktif = 1 ORDER BY merek ASC");
    while ($rm = $resM->fetch_assoc()) {
        $merekList[] = $rm['merek'];
    }

    sendJson(true, 'Daftar smartphone berhasil dimuat.', [
        'items' => $filtered,
        'kriteria' => $kriteria,
        'merek_list' => $merekList,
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
    $validation = validateSmartphoneImportRows($conn, $allRows, getActiveKriteriaList($conn));
    if ($action === 'preview_import') {
        sendJson(true, count($validation['errors']) ? 'Pratinjau menemukan kesalahan validasi.' : 'Pratinjau smartphone valid.', [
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
    if (!$rawHeaders || count($rawHeaders) < 5) {
        fclose($handle);
        sendJson(false, 'Header CSV tidak valid. Minimal harus memuat kolom: kode, merek, model, chipset, tahun_rilis.', null, 400);
    }

    // Normalisasi nama kolom header
    $headers = array_map(function ($h) {
        $h = preg_replace('/^\xEF\xBB\xBF/', '', (string)$h);
        return strtolower(trim($h));
    }, $rawHeaders);

    $requiredCols = ['kode', 'merek', 'model', 'chipset', 'tahun_rilis'];
    $colIndex = [];
    foreach ($requiredCols as $req) {
        $idx = array_search($req, $headers, true);
        if ($idx === false) {
            fclose($handle);
            sendJson(false, "Kolom wajib '{$req}' tidak ditemukan pada header CSV.", null, 400);
        }
        $colIndex[$req] = $idx;
    }

    // Pemetaan kolom kriteria berdasarkan kode (C1..Cn) atau nama kriteria
    $kriteriaList = getActiveKriteriaList($conn);
    $kriteriaColMap = []; // [colIdx => kriteria_id]
    foreach ($kriteriaList as $k) {
        $kodeLower = strtolower($k['kode']);
        $namaLower = strtolower($k['nama']);
        foreach ($headers as $idx => $h) {
            if ($h === $kodeLower || $h === $namaLower || str_starts_with($h, $kodeLower . '_') || str_starts_with($h, $kodeLower . ' ')) {
                $kriteriaColMap[$idx] = $k['id'];
            }
        }
    }

    // Ambil seluruh kode yang sudah ada di database
    $existingCodes = [];
    $resCodes = $conn->query("SELECT UPPER(kode) AS kode FROM alternatif");
    while ($rc = $resCodes->fetch_assoc()) {
        $existingCodes[$rc['kode']] = true;
    }

    $totalBaris = 0;
    $berhasil = 0;
    $gagal = 0;
    $detailGagal = [];
    $lineNo = 1;

    $stmtAlt = $conn->prepare("INSERT INTO alternatif (kode, merek, model, chipset, tahun_rilis, status_aktif) VALUES (?, ?, ?, ?, ?, 1)");
    $stmtNil = $conn->prepare("INSERT INTO penilaian (alternatif_id, kriteria_id, nilai) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)");

    $conn->begin_transaction();
    try {
    while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
        $lineNo++;
        // Lewati baris benar-benar kosong
        $nonEmpty = array_filter($row, fn($v) => trim((string)$v) !== '');
        if (count($nonEmpty) === 0) {
            continue;
        }
        $totalBaris++;

        $kode = strtoupper(trim((string)($row[$colIndex['kode']] ?? '')));
        $merek = trim((string)($row[$colIndex['merek']] ?? ''));
        $model = trim((string)($row[$colIndex['model']] ?? ''));
        $chipset = trim((string)($row[$colIndex['chipset']] ?? ''));
        $tahunRaw = trim((string)($row[$colIndex['tahun_rilis']] ?? ''));

        if ($kode === '' || $merek === '' || $model === '' || $chipset === '' || $tahunRaw === '') {
            $gagal++;
            $detailGagal[] = ['baris' => $lineNo, 'kode' => $kode ?: '-', 'alasan' => 'Kolom wajib (kode/merek/model/chipset/tahun_rilis) ada yang kosong.'];
            continue;
        }

        if (!ctype_digit($tahunRaw) || (int)$tahunRaw < 2000 || (int)$tahunRaw > 2100) {
            $gagal++;
            $detailGagal[] = ['baris' => $lineNo, 'kode' => $kode, 'alasan' => "Tahun rilis '{$tahunRaw}' tidak valid."];
            continue;
        }
        $tahun = (int)$tahunRaw;

        if (isset($existingCodes[$kode])) {
            $gagal++;
            $detailGagal[] = ['baris' => $lineNo, 'kode' => $kode, 'alasan' => "Kode smartphone '{$kode}' duplikat / sudah terdaftar."];
            continue;
        }

        // Validasi nilai kriteria jika kolom kriteria tersedia pada CSV
        $parsedNilai = [];
        $nilaiValid = true;
        $alasanNilai = '';
        foreach ($kriteriaColMap as $cIdx => $kid) {
            $rawVal = trim((string)($row[$cIdx] ?? ''));
            if ($rawVal === '') {
                $nilaiValid = false;
                $alasanNilai = "Nilai kriteria pada kolom '" . ($rawHeaders[$cIdx] ?? $cIdx) . "' kosong.";
                break;
            }
            // Normalisasi format angka sederhana (hilangkan spasi)
            $cleanVal = str_replace(' ', '', $rawVal);
            if (!is_numeric($cleanVal) || (float)$cleanVal <= 0) {
                $nilaiValid = false;
                $alasanNilai = "Nilai kriteria '{$rawVal}' pada kolom '" . ($rawHeaders[$cIdx] ?? $cIdx) . "' bukan angka positif yang valid.";
                break;
            }
            $parsedNilai[$kid] = (float)$cleanVal;
        }

        if (!$nilaiValid) {
            $gagal++;
            $detailGagal[] = ['baris' => $lineNo, 'kode' => $kode, 'alasan' => $alasanNilai];
            continue;
        }

        $stmtAlt->bind_param('ssssi', $kode, $merek, $model, $chipset, $tahun);
        if (!$stmtAlt->execute()) throw new RuntimeException('Gagal menyimpan smartphone pada baris ' . $lineNo . ': ' . $stmtAlt->error);

        $newAltId = (int)$stmtAlt->insert_id;
        $existingCodes[$kode] = true;

        foreach ($parsedNilai as $kid => $val) {
            $stmtNil->bind_param('iid', $newAltId, $kid, $val);
            if (!$stmtNil->execute()) throw new RuntimeException('Gagal menyimpan nilai smartphone pada baris ' . $lineNo . ': ' . $stmtNil->error);
        }

        $berhasil++;
    }

    fclose($handle);
    $stmtAlt->close();
    $stmtNil->close();
    $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        sendJson(false, 'Import dibatalkan dan seluruh perubahan di-rollback: ' . $e->getMessage(), ['berhasil'=>0,'gagal'=>count($validation['records'])], 500);
    }

    sendJson(true, "Import CSV selesai: {$berhasil} baris berhasil disimpan, {$gagal} baris gagal.", [
        'total_baris' => $totalBaris,
        'berhasil' => $berhasil,
        'gagal' => $gagal,
        'detail_gagal' => $detailGagal,
    ]);
}

if ($method === 'POST' && $action !== 'update') {
    $body = smartphoneRequestBody();
    $kode = strtoupper(trim((string)($body['kode'] ?? '')));
    $merek = trim((string)($body['merek'] ?? ''));
    $model = trim((string)($body['model'] ?? ''));
    $chipset = trim((string)($body['chipset'] ?? ''));
    $tahun = (int)($body['tahun_rilis'] ?? 0);
    $statusAktif = isset($body['status_aktif']) ? ((int)$body['status_aktif'] ? 1 : 0) : 1;
    $nilaiInput = isset($body['nilai']) && is_array($body['nilai']) ? $body['nilai'] : [];
    try { $nilaiInput = normalizeActiveCriterionValues($conn, $nilaiInput); }
    catch (InvalidArgumentException $e) { sendJson(false, $e->getMessage(), null, 400); }
    if ($nilaiInput && $statusAktif !== 1) sendJson(false, 'Nilai hanya dapat ditambah untuk smartphone aktif.', null, 422);

    if ($kode === '' || $merek === '' || $model === '' || $chipset === '' || $tahun < 2000 || $tahun > 2100) {
        sendJson(false, 'Kode, merek, model, chipset, dan tahun rilis (2000-2100) wajib diisi dengan benar.', null, 400);
    }

    $cek = $conn->prepare("SELECT id FROM alternatif WHERE kode = ? LIMIT 1");
    $cek->bind_param('s', $kode);
    $cek->execute();
    if ($cek->get_result()->num_rows > 0) {
        sendJson(false, "Kode smartphone '{$kode}' sudah digunakan.", null, 409);
    }
    $cek->close();

    $gambar = null;
    try {
        if (isset($_FILES['gambar']) && ($_FILES['gambar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $gambar = saveSmartphoneImage($_FILES['gambar']);
        }
    } catch (Throwable $e) {
        sendJson(false, $e->getMessage(), null, 422);
    }

    $conn->begin_transaction();
    try {
    $stmt = $conn->prepare("INSERT INTO alternatif (kode, merek, model, chipset, gambar, tahun_rilis, status_aktif) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param('sssssii', $kode, $merek, $model, $chipset, $gambar, $tahun, $statusAktif);
    if (!$stmt->execute()) throw new RuntimeException($stmt->error);
    $newId = (int)$stmt->insert_id;
    $stmt->close();

    if (count($nilaiInput) > 0) {
        $stmtN = $conn->prepare("INSERT INTO penilaian (alternatif_id, kriteria_id, nilai) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)");
        foreach ($nilaiInput as $kid => $val) {
            if ($val === '' || $val === null) continue;
            $kidInt = (int)$kid;
            $valFloat = (float)$val;
            $stmtN->bind_param('iid', $newId, $kidInt, $valFloat);
            if (!$stmtN->execute()) throw new RuntimeException($stmtN->error);
        }
        $stmtN->close();
    }
    $conn->commit();
    } catch (Throwable $e) { $conn->rollback(); deleteSmartphoneImage($gambar); sendJson(false, 'Data smartphone tidak disimpan: ' . $e->getMessage(), null, 500); }

    sendJson(true, 'Data smartphone berhasil ditambahkan.', ['id' => $newId], 201);
}

if ($method === 'PUT' || ($method === 'POST' && $action === 'update')) {
    $body = smartphoneRequestBody();
    $id = (int)($body['id'] ?? $_GET['id'] ?? 0);
    $kode = strtoupper(trim((string)($body['kode'] ?? '')));
    $merek = trim((string)($body['merek'] ?? ''));
    $model = trim((string)($body['model'] ?? ''));
    $chipset = trim((string)($body['chipset'] ?? ''));
    $tahun = (int)($body['tahun_rilis'] ?? 0);
    $statusAktif = isset($body['status_aktif']) ? ((int)$body['status_aktif'] ? 1 : 0) : 1;
    $nilaiInput = isset($body['nilai']) && is_array($body['nilai']) ? $body['nilai'] : [];
    try { $nilaiInput = normalizeActiveCriterionValues($conn, $nilaiInput); }
    catch (InvalidArgumentException $e) { sendJson(false, $e->getMessage(), null, 400); }
    if ($nilaiInput && $statusAktif !== 1) sendJson(false, 'Nilai hanya dapat diubah untuk smartphone aktif.', null, 422);

    if ($id <= 0 || $kode === '' || $merek === '' || $model === '' || $chipset === '' || $tahun < 2000 || $tahun > 2100) {
        sendJson(false, 'Data smartphone tidak lengkap atau tidak valid.', null, 400);
    }

    $cek = $conn->prepare("SELECT id FROM alternatif WHERE kode = ? AND id != ? LIMIT 1");
    $cek->bind_param('si', $kode, $id);
    $cek->execute();
    if ($cek->get_result()->num_rows > 0) {
        sendJson(false, "Kode smartphone '{$kode}' sudah dipakai smartphone lain.", null, 409);
    }
    $cek->close();

    $existing = $conn->query("SELECT gambar FROM alternatif WHERE id = {$id}");
    if (!$existing || $existing->num_rows === 0) sendJson(false, 'Smartphone tidak ditemukan.', null, 404);
    $oldImage = $existing->fetch_assoc()['gambar'] ?? null;
    $newUpload = null;
    try {
        if (isset($_FILES['gambar']) && ($_FILES['gambar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $newUpload = saveSmartphoneImage($_FILES['gambar']);
            $gambar = $newUpload;
        } else {
            $gambar = !empty($body['hapus_gambar']) ? null : $oldImage;
        }
    } catch (Throwable $e) {
        sendJson(false, $e->getMessage(), null, 422);
    }

    $conn->begin_transaction();
    try {
    $stmt = $conn->prepare("UPDATE alternatif SET kode = ?, merek = ?, model = ?, chipset = ?, gambar = ?, tahun_rilis = ?, status_aktif = ? WHERE id = ?");
    $stmt->bind_param('sssssiii', $kode, $merek, $model, $chipset, $gambar, $tahun, $statusAktif, $id);
    if (!$stmt->execute()) throw new RuntimeException($stmt->error);
    $stmt->close();

    if (count($nilaiInput) > 0) {
        $stmtN = $conn->prepare("INSERT INTO penilaian (alternatif_id, kriteria_id, nilai) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)");
        foreach ($nilaiInput as $kid => $val) {
            if ($val === '' || $val === null) continue;
            $kidInt = (int)$kid;
            $valFloat = (float)$val;
            $stmtN->bind_param('iid', $id, $kidInt, $valFloat);
            if (!$stmtN->execute()) throw new RuntimeException($stmtN->error);
        }
        $stmtN->close();
    }
    $conn->commit();
    } catch (Throwable $e) { $conn->rollback(); deleteSmartphoneImage($newUpload); sendJson(false, 'Perubahan smartphone dibatalkan: ' . $e->getMessage(), null, 500); }

    if ($oldImage !== $gambar) deleteSmartphoneImage($oldImage);

    sendJson(true, 'Data smartphone berhasil diperbarui.');
}

if ($method === 'DELETE') {
    $body = getJsonBody();
    $id = (int)($_GET['id'] ?? $body['id'] ?? 0);
    if ($id <= 0) {
        sendJson(false, 'ID smartphone tidak valid.', null, 400);
    }

    $cekExist = $conn->query("SELECT id, status_aktif FROM alternatif WHERE id = {$id} LIMIT 1");
    if (!$cekExist || $cekExist->num_rows === 0) {
        sendJson(false, 'Smartphone tidak ditemukan.', null, 404);
    }

    // Cek apakah sudah pernah dipakai pada hasil_ranking (riwayat perhitungan)
    $usedInHistory = (int)$conn->query("SELECT COUNT(*) AS c FROM hasil_ranking WHERE alternatif_id = {$id}")->fetch_assoc()['c'];

    if ($usedInHistory > 0) {
        $stmt = $conn->prepare("UPDATE alternatif SET status_aktif = 0 WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        sendJson(true, 'Smartphone dinonaktifkan (soft delete) karena sudah pernah digunakan di riwayat perhitungan.', [
            'soft_deleted' => true
        ]);
    } else {
        $stmt = $conn->prepare("DELETE FROM alternatif WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        sendJson(true, 'Smartphone berhasil dihapus secara permanen.', [
            'soft_deleted' => false
        ]);
    }
}

sendJson(false, 'Metode HTTP tidak didukung.', null, 405);
