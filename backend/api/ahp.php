<?php
/**
 * Endpoint Perbandingan Berpasangan & Perhitungan Bobot AHP
 * GET  -> Mengambil daftar kriteria aktif, matriks tersimpan user, & bobot AHP terakhir
 * POST -> Menghitung bobot AHP & uji konsistensi (CR <= 0.1 wajib untuk simpan final)
 */

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/auth_helper.php';
require_once __DIR__ . '/../helpers/ahp_math.php';

$method = $_SERVER['REQUEST_METHOD'];

/**
 * Ambil seluruh kriteria aktif terurut
 */
function getKriteriaAktif(PdoCompatConnection $conn): array {
    $res = $conn->query("SELECT id, kode, nama, jenis, satuan, keterangan FROM kriteria WHERE status_aktif = 1 ORDER BY id ASC");
    $list = [];
    while ($row = $res->fetch_assoc()) {
        $row['id'] = (int)$row['id'];
        $list[] = $row;
    }
    return $list;
}

/**
 * Preset perbandingan dari workbook AHP-TOPSIS untuk enam kriteria.
 */
function buildDefaultMatrix(int $n): array {
    $m = array_fill(0, $n, array_fill(0, $n, 1.0));
    $upper = [
        [1, 2, 2, 3, 1, 6],
        [0, 1, 1, 1, 0.5, 3],
        [0, 0, 1, 2, 1, 4],
        [0, 0, 0, 1, 0.5, 2],
        [0, 0, 0, 0, 1, 5],
        [0, 0, 0, 0, 0, 1],
    ];
    $baseN = min($n, count($upper));
    for ($i = 0; $i < $baseN; $i++) {
        for ($j = $i + 1; $j < $baseN; $j++) {
            $m[$i][$j] = (float)$upper[$i][$j];
            $m[$j][$i] = 1.0 / (float)$upper[$i][$j];
        }
    }
    return $m;
}

if ($method === 'GET') {
    $user = getAuthUser($conn);
    $uid = (int)$user['id'];
    $kriteria = getKriteriaAktif($conn);
    $n = count($kriteria);

    if ($n < 2) {
        sendJson(false, 'Jumlah kriteria aktif kurang dari 2. Hubungi Admin.', null, 422);
    }

    $idToIndex = [];
    foreach ($kriteria as $idx => $k) {
        $idToIndex[$k['id']] = $idx;
    }

    // Muat matriks perbandingan tersimpan milik pengguna
    $matriks = [];
    for ($i = 0; $i < $n; $i++) {
        $matriks[$i] = array_fill(0, $n, 1.0);
    }

    $stmtP = $conn->prepare("SELECT kriteria_i, kriteria_j, nilai FROM ahp_perbandingan WHERE user_id = ?");
    $stmtP->bind_param('i', $uid);
    $stmtP->execute();
    $resP = $stmtP->get_result();
    $savedPairs = 0;
    while ($rp = $resP->fetch_assoc()) {
        $ki = (int)$rp['kriteria_i'];
        $kj = (int)$rp['kriteria_j'];
        if (isset($idToIndex[$ki]) && isset($idToIndex[$kj])) {
            $matriks[$idToIndex[$ki]][$idToIndex[$kj]] = (float)$rp['nilai'];
            $savedPairs++;
        }
    }
    $stmtP->close();

    // Kolom DECIMAL menyimpan 1/3, 1/7, dan pecahan Saaty lain dengan
    // pembulatan terbatas. Normalisasi pasangan tersimpan ke skala Saaty
    // terdekat dan bentuk ulang segitiga bawah agar matriks tetap resiprokal.
    if ($savedPairs > 0) {
        $saatyScale = [1.0, 2.0, 3.0, 4.0, 5.0, 6.0, 7.0, 8.0, 9.0,
            1 / 2, 1 / 3, 1 / 4, 1 / 5, 1 / 6, 1 / 7, 1 / 8, 1 / 9];
        for ($i = 0; $i < $n; $i++) {
            $matriks[$i][$i] = 1.0;
            for ($j = $i + 1; $j < $n; $j++) {
                $stored = (float)$matriks[$i][$j];
                $nearest = $stored;
                $smallestDifference = INF;
                foreach ($saatyScale as $allowed) {
                    $difference = abs($stored - $allowed);
                    if ($difference < $smallestDifference) {
                        $smallestDifference = $difference;
                        $nearest = $allowed;
                    }
                }
                $matriks[$i][$j] = $nearest;
                $matriks[$j][$i] = 1.0 / $nearest;
            }
        }
    }

    // Muat bobot tersimpan milik pengguna
    $stmtB = $conn->prepare("
        SELECT ab.kriteria_id, ab.bobot, ab.lambda_max, ab.ci, ab.cr, ab.status, ab.updated_at
        FROM ahp_bobot ab
        JOIN kriteria k ON k.id = ab.kriteria_id
        WHERE ab.user_id = ? AND k.status_aktif = 1
        ORDER BY k.id ASC
    ");
    $stmtB->bind_param('i', $uid);
    $stmtB->execute();
    $resB = $stmtB->get_result();

    $bobotRows = [];
    $status = 'belum_diisi';
    $lambdaMax = null;
    $ci = null;
    $cr = null;
    $updatedAt = null;
    while ($rb = $resB->fetch_assoc()) {
        $bobotRows[(int)$rb['kriteria_id']] = (float)$rb['bobot'];
        $status = $rb['status'];
        $lambdaMax = (float)$rb['lambda_max'];
        $ci = (float)$rb['ci'];
        $cr = (float)$rb['cr'];
        $updatedAt = $rb['updated_at'];
    }
    $stmtB->close();

    if (count($bobotRows) > 0 && count($bobotRows) !== $n) {
        $status = 'kedaluwarsa';
    }

    $matrixResponse = $savedPairs > 0 ? $matriks : buildDefaultMatrix($n);
    if ($savedPairs === 0 && $status === 'kedaluwarsa') {
        $matrixResponse = array_fill(0, $n, array_fill(0, $n, null));
    }

    $hasilDetail = null;
    if ($savedPairs >= ($n * $n)) {
        try {
            $hasilDetail = hitungAHP($matriks);
        } catch (Throwable $e) {
            $hasilDetail = null;
        }
    }

    $bobotTerurut = [];
    foreach ($kriteria as $k) {
        $bobotTerurut[] = [
            'kriteria_id' => $k['id'],
            'kode' => $k['kode'],
            'nama' => $k['nama'],
            'jenis' => $k['jenis'],
            'satuan' => $k['satuan'],
            'bobot' => $bobotRows[$k['id']] ?? null,
        ];
    }

    sendJson(true, 'Data AHP berhasil dimuat.', [
        'kriteria' => $kriteria,
        'matriks' => $matrixResponse,
        'sudah_tersimpan' => count($bobotRows) > 0,
        'preset_default' => buildDefaultMatrix($n),
        'status' => $status,
        'lambda_max' => $lambdaMax,
        'ci' => $ci,
        'ri' => getRandomIndexAHP($n),
        'cr' => $cr,
        'updated_at' => $updatedAt,
        'bobot_kriteria' => $bobotTerurut,
        'detail_perhitungan' => $hasilDetail,
    ]);
}

if ($method === 'POST') {
    $user = requirePengguna($conn);
    $uid = (int)$user['id'];
    $body = getJsonBody();

    $kriteria = getKriteriaAktif($conn);
    $n = count($kriteria);

    if ($n < 2) {
        sendJson(false, 'Jumlah kriteria aktif kurang dari 2.', null, 422);
    }

    if (($body['action'] ?? '') === 'reset') {
        $stmtCount = $conn->prepare("SELECT COUNT(*) AS c FROM ahp_bobot ab JOIN kriteria k ON k.id = ab.kriteria_id AND k.status_aktif = 1 WHERE ab.user_id = ?");
        $stmtCount->bind_param('i', $uid);
        $stmtCount->execute();
        $activeWeightCount = (int)($stmtCount->get_result()->fetch_assoc()['c'] ?? 0);
        $stmtCount->close();

        $conn->begin_transaction();
        try {
            $delP = $conn->prepare("DELETE FROM ahp_perbandingan WHERE user_id = ? AND kriteria_i IN (SELECT id FROM kriteria WHERE status_aktif = 1) AND kriteria_j IN (SELECT id FROM kriteria WHERE status_aktif = 1)");
            $delP->bind_param('i', $uid);
            $delP->execute();
            $delP->close();

            $invalidate = $conn->prepare("UPDATE ahp_bobot SET status = 'kedaluwarsa' WHERE user_id = ? AND kriteria_id IN (SELECT id FROM kriteria WHERE status_aktif = 1)");
            $invalidate->bind_param('i', $uid);
            $invalidate->execute();
            $invalidate->close();
            $conn->commit();
        } catch (Throwable $e) {
            $conn->rollback();
            sendJson(false, 'Gagal mereset matriks AHP: ' . $e->getMessage(), null, 500);
        }

        $resetStatus = $activeWeightCount > 0 ? 'kedaluwarsa' : 'belum_diisi';
        sendJson(true, 'Matriks perbandingan dikosongkan. Bobot lama tidak digunakan; isi perbandingan lalu hitung AHP untuk membuka TOPSIS.', [
            'reset' => true,
            'status' => $resetStatus,
        ]);
    }

    $matriksInput = $body['matriks'] ?? null;
    if (!is_array($matriksInput) || count($matriksInput) !== $n) {
        sendJson(false, "Ukuran matriks perbandingan harus {$n} x {$n} sesuai jumlah kriteria aktif saat ini.", null, 400);
    }

    try {
        $hasil = hitungAHP($matriksInput);
    } catch (InvalidArgumentException $e) {
        sendJson(false, $e->getMessage(), null, 400);
    }

    $bobotKriteria = [];
    foreach ($kriteria as $idx => $k) {
        $bobotKriteria[] = [
            'kriteria_id' => $k['id'],
            'kode' => $k['kode'],
            'nama' => $k['nama'],
            'jenis' => $k['jenis'],
            'satuan' => $k['satuan'],
            'bobot' => $hasil['bobot'][$idx],
        ];
    }

    // Validasi syarat konsistensi AHP: CR <= 0.1
    if (!$hasil['konsisten']) {
        $crFmt = number_format($hasil['cr'], 6);
        sendJson(false, "Perbandingan TIDAK KONSISTEN (CR = {$crFmt} > 0.10). Bobot tidak disimpan. Silakan sesuaikan nilai perbandingan berpasangan Anda hingga CR <= 0.10.", [
            'saved' => false,
            'kriteria' => $kriteria,
            'bobot_kriteria' => $bobotKriteria,
            'bobot' => $hasil['bobot'],
            'lambda_max' => $hasil['lambda_max'],
            'ci' => $hasil['ci'],
            'ri' => $hasil['ri'],
            'cr' => $hasil['cr'],
            'konsisten' => false,
            'status' => 'tidak_konsisten',
            'detail_perhitungan' => $hasil,
        ], 200);
    }

    // Simpan matriks perbandingan dan bobot prioritas ke database secara transaksional
    $conn->begin_transaction();
    try {
        $delP = $conn->prepare("DELETE FROM ahp_perbandingan WHERE user_id = ? AND kriteria_i IN (SELECT id FROM kriteria WHERE status_aktif = 1) AND kriteria_j IN (SELECT id FROM kriteria WHERE status_aktif = 1)");
        $delP->bind_param('i', $uid);
        $delP->execute();
        $delP->close();

        $insP = $conn->prepare("INSERT INTO ahp_perbandingan (user_id, kriteria_i, kriteria_j, nilai) VALUES (?, ?, ?, ?)");
        for ($i = 0; $i < $n; $i++) {
            for ($j = 0; $j < $n; $j++) {
                $ki = $kriteria[$i]['id'];
                $kj = $kriteria[$j]['id'];
                $val = $hasil['matriks'][$i][$j];
                $insP->bind_param('iiid', $uid, $ki, $kj, $val);
                $insP->execute();
            }
        }
        $insP->close();

        $delB = $conn->prepare("DELETE FROM ahp_bobot WHERE user_id = ? AND kriteria_id IN (SELECT id FROM kriteria WHERE status_aktif = 1)");
        $delB->bind_param('i', $uid);
        $delB->execute();
        $delB->close();

        $insB = $conn->prepare("INSERT INTO ahp_bobot (user_id, kriteria_id, bobot, lambda_max, ci, cr, status) VALUES (?, ?, ?, ?, ?, ?, 'konsisten')");
        for ($i = 0; $i < $n; $i++) {
            $kid = $kriteria[$i]['id'];
            $w = $hasil['bobot'][$i];
            $lmax = $hasil['lambda_max'];
            $ciVal = $hasil['ci'];
            $crVal = $hasil['cr'];
            $insB->bind_param('iidddd', $uid, $kid, $w, $lmax, $ciVal, $crVal);
            $insB->execute();
        }
        $insB->close();

        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        sendJson(false, 'Gagal menyimpan hasil AHP ke database: ' . $e->getMessage(), null, 500);
    }

    $crFmt = number_format($hasil['cr'], 6);
    sendJson(true, "Perbandingan KONSISTEN (CR = {$crFmt} <= 0.10). Bobot prioritas AHP berhasil disimpan dan siap digunakan untuk rekomendasi TOPSIS.", [
        'saved' => true,
        'kriteria' => $kriteria,
        'bobot_kriteria' => $bobotKriteria,
        'bobot' => $hasil['bobot'],
        'lambda_max' => $hasil['lambda_max'],
        'ci' => $hasil['ci'],
        'ri' => $hasil['ri'],
        'cr' => $hasil['cr'],
        'konsisten' => true,
        'status' => 'konsisten',
        'detail_perhitungan' => $hasil,
    ]);
}

sendJson(false, 'Metode HTTP tidak didukung.', null, 405);
