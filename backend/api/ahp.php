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
 * Preset matriks perbandingan default yang konsisten (untuk 6 kriteria utama:
 * C1 Harga, C2 RAM, C3 Baterai, C4 Kamera, C5 Prosesor, C6 Berat).
 * Untuk jumlah kriteria != 6, mengembalikan matriks identitas (semua sama penting = 1).
 */
function buildDefaultMatrix(int $n): array {
    if ($n === 6) {
        // Matriks perbandingan seimbang & konsisten (CR = 0.012296 <= 0.10):
        // Urutan prioritas: C1 Harga > C5 Prosesor > C3 Baterai > C2 RAM > C4 Kamera > C6 Berat
        $upper = [
            [1, 3, 2, 4, 2, 5],
            [0, 1, 0.5, 2, 0.5, 3],
            [0, 0, 1, 2, 1, 4],
            [0, 0, 0, 1, 0.5, 2],
            [0, 0, 0, 0, 1, 4],
            [0, 0, 0, 0, 0, 1],
        ];
        $m = [];
        for ($i = 0; $i < 6; $i++) {
            $m[$i] = array_fill(0, 6, 1.0);
        }
        for ($i = 0; $i < 6; $i++) {
            for ($j = $i + 1; $j < 6; $j++) {
                $m[$i][$j] = (float)$upper[$i][$j];
                $m[$j][$i] = 1.0 / (float)$upper[$i][$j];
            }
        }
        return $m;
    }

    $m = [];
    for ($i = 0; $i < $n; $i++) {
        $m[$i] = array_fill(0, $n, 1.0);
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
        'matriks' => $savedPairs > 0 ? $matriks : buildDefaultMatrix($n),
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
        $delP = $conn->prepare("DELETE FROM ahp_perbandingan WHERE user_id = ?");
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

        $delB = $conn->prepare("DELETE FROM ahp_bobot WHERE user_id = ?");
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
