<?php
/**
 * Endpoint Proses Rekomendasi TOPSIS & Detail Langkah Perhitungan
 * POST          -> Menjalankan filter spesifikasi & perhitungan TOPSIS (wajib bobot AHP konsisten)
 * GET ?id=<id>  -> Mengambil detail langkah perhitungan TOPSIS (X, R, Y, A+/A-, D+/D-, V) read-only
 */

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/auth_helper.php';
require_once __DIR__ . '/../helpers/topsis_math.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $user = getAuthUser($conn);
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        sendJson(false, 'Parameter ID perhitungan wajib diisi.', null, 400);
    }

    // Ambil header perhitungan
    $stmt = $conn->prepare("
        SELECT p.id, p.user_id, p.tanggal, p.filter_json, p.bobot_json, p.jumlah_alternatif,
               u.nama AS nama_user, u.email AS email_user
        FROM perhitungan p
        JOIN users u ON u.id = p.user_id
        WHERE p.id = ?
        LIMIT 1
    ");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    if (!$res || $res->num_rows === 0) {
        sendJson(false, 'Riwayat perhitungan tidak ditemukan.', null, 404);
    }
    $header = $res->fetch_assoc();
    $stmt->close();

    // Pengguna biasa hanya boleh melihat detail perhitungannya sendiri
    if ($user['role'] !== 'admin' && (int)$header['user_id'] !== (int)$user['id']) {
        sendJson(false, 'Akses ditolak (403). Anda tidak berhak melihat perhitungan milik pengguna lain.', null, 403);
    }

    $filterData = $header['filter_json'] ? json_decode($header['filter_json'], true) : [];
    $bobotSnapshot = json_decode($header['bobot_json'], true);

    // Ambil daftar kriteria & bobot dari snapshot perhitungan (fallback ke tabel kriteria jika format lama)
    $kriteriaList = [];
    $bobotMap = [];
    $crSnapshot = null;

    if (is_array($bobotSnapshot) && isset($bobotSnapshot['kriteria']) && is_array($bobotSnapshot['kriteria'])) {
        foreach ($bobotSnapshot['kriteria'] as $k) {
            $kid = (int)$k['id'];
            $kriteriaList[] = [
                'id' => $kid,
                'kode' => $k['kode'],
                'nama' => $k['nama'],
                'jenis' => $k['jenis'],
                'satuan' => $k['satuan'],
            ];
            $bobotMap[$kid] = (float)$k['bobot'];
        }
        $crSnapshot = isset($bobotSnapshot['cr']) ? (float)$bobotSnapshot['cr'] : null;
    } else {
        $resK = $conn->query("SELECT id, kode, nama, jenis, satuan FROM kriteria WHERE status_aktif = 1 ORDER BY id ASC");
        while ($rk = $resK->fetch_assoc()) {
            $kid = (int)$rk['id'];
            $kriteriaList[] = [
                'id' => $kid,
                'kode' => $rk['kode'],
                'nama' => $rk['nama'],
                'jenis' => $rk['jenis'],
                'satuan' => $rk['satuan'],
            ];
            $bobotMap[$kid] = (float)($bobotSnapshot[$kid] ?? $bobotSnapshot[(string)$kid] ?? 0);
        }
    }

    // Ambil daftar hasil_ranking tersimpan beserta data alternatif (termasuk yang sudah soft-delete)
    $resRank = $conn->query("
        SELECT hr.alternatif_id, hr.d_plus, hr.d_minus, hr.nilai_v, hr.peringkat,
               a.kode, a.merek, a.model, a.chipset, a.tahun_rilis, a.status_aktif
        FROM hasil_ranking hr
        JOIN alternatif a ON a.id = hr.alternatif_id
        WHERE hr.perhitungan_id = {$id}
        ORDER BY hr.peringkat ASC
    ");

    $savedRanking = [];
    $altIds = [];
    $altForCalc = [];
    while ($rr = $resRank->fetch_assoc()) {
        $aid = (int)$rr['alternatif_id'];
        $altIds[] = $aid;
        $savedRanking[] = [
            'alternatif_id' => $aid,
            'kode' => $rr['kode'],
            'merek' => $rr['merek'],
            'model' => $rr['model'],
            'chipset' => $rr['chipset'],
            'tahun_rilis' => (int)$rr['tahun_rilis'],
            'status_aktif' => (int)$rr['status_aktif'],
            'd_plus' => (float)$rr['d_plus'],
            'd_minus' => (float)$rr['d_minus'],
            'nilai_v' => (float)$rr['nilai_v'],
            'peringkat' => (int)$rr['peringkat'],
        ];
        $altForCalc[$aid] = [
            'id' => $aid,
            'kode' => $rr['kode'],
            'merek' => $rr['merek'],
            'model' => $rr['model'],
            'chipset' => $rr['chipset'],
            'tahun_rilis' => (int)$rr['tahun_rilis'],
            'nilai' => [],
        ];
    }

    // Ambil nilai penilaian untuk merekonstruksi matriks X, R, Y, A+/A-, D+/D-, V
    if (count($altIds) > 0) {
        $idList = implode(',', $altIds);
        $resP = $conn->query("SELECT alternatif_id, kriteria_id, nilai FROM penilaian WHERE alternatif_id IN ({$idList})");
        while ($rp = $resP->fetch_assoc()) {
            $aid = (int)$rp['alternatif_id'];
            $kid = (int)$rp['kriteria_id'];
            if (isset($altForCalc[$aid])) {
                $altForCalc[$aid]['nilai'][$kid] = (float)$rp['nilai'];
            }
        }
    }

    // Urutkan kandidat sesuai kode untuk tampilan tabel matriks X, R, Y yang rapi
    $altListOrdered = array_values($altForCalc);
    usort($altListOrdered, fn($a, $b) => strcmp($a['kode'], $b['kode']));

    $langkah = null;
    if (count($altListOrdered) > 0 && count($kriteriaList) > 0) {
        try {
            $langkah = hitungTOPSIS($altListOrdered, $kriteriaList, $bobotMap);
        } catch (Throwable $e) {
            $langkah = null;
        }
    }

    sendJson(true, 'Detail langkah perhitungan TOPSIS berhasil dimuat.', [
        'perhitungan' => [
            'id' => (int)$header['id'],
            'user_id' => (int)$header['user_id'],
            'nama_user' => $header['nama_user'],
            'email_user' => $header['email_user'],
            'tanggal' => $header['tanggal'],
            'filter' => $filterData,
            'jumlah_alternatif' => (int)$header['jumlah_alternatif'],
            'cr' => $crSnapshot,
        ],
        'ranking_tersimpan' => $savedRanking,
        'langkah' => $langkah,
    ]);
}

if ($method === 'POST') {
    $user = requirePengguna($conn);
    $uid = (int)$user['id'];
    $body = getJsonBody();

    // 1. Ambil kriteria aktif
    $resK = $conn->query("SELECT id, kode, nama, jenis, satuan FROM kriteria WHERE status_aktif = 1 ORDER BY id ASC");
    $kriteriaList = [];
    while ($rk = $resK->fetch_assoc()) {
        $rk['id'] = (int)$rk['id'];
        $kriteriaList[] = $rk;
    }
    if (count($kriteriaList) === 0) {
        sendJson(false, 'Tidak ada kriteria aktif yang tersedia.', null, 422);
    }

    // 2. Wajib memiliki bobot AHP berstatus KONSISTEN (CR <= 0.1) untuk semua kriteria aktif
    $stmtB = $conn->prepare("
        SELECT ab.kriteria_id, ab.bobot, ab.lambda_max, ab.ci, ab.cr, ab.status
        FROM ahp_bobot ab
        JOIN kriteria k ON k.id = ab.kriteria_id
        WHERE ab.user_id = ? AND k.status_aktif = 1
    ");
    $stmtB->bind_param('i', $uid);
    $stmtB->execute();
    $resB = $stmtB->get_result();

    $bobotMap = [];
    $ahpStatus = 'belum_diisi';
    $ahpCr = null;
    $ahpCi = null;
    $ahpLambda = null;
    $hasKedaluwarsa = false;
    $hasTidakKonsisten = false;

    while ($rb = $resB->fetch_assoc()) {
        $bobotMap[(int)$rb['kriteria_id']] = (float)$rb['bobot'];
        $ahpStatus = $rb['status'];
        $ahpCr = (float)$rb['cr'];
        $ahpCi = (float)$rb['ci'];
        $ahpLambda = (float)$rb['lambda_max'];
        if ($rb['status'] === 'kedaluwarsa') $hasKedaluwarsa = true;
        if ($rb['status'] === 'tidak_konsisten' || (float)$rb['cr'] > 0.1) $hasTidakKonsisten = true;
    }
    $stmtB->close();

    if (count($bobotMap) === 0) {
        sendJson(false, 'Anda belum mengisi pembobotan AHP. Silakan lakukan perbandingan kriteria AHP terlebih dahulu hingga CR <= 0.10.', ['alasan' => 'belum_diisi'], 422);
    }
    if ($hasKedaluwarsa || count($bobotMap) !== count($kriteriaList)) {
        sendJson(false, 'Bobot AHP Anda sudah kedaluwarsa karena Admin mengubah kriteria aktif. Silakan hitung ulang bobot AHP terlebih dahulu.', ['alasan' => 'kedaluwarsa'], 422);
    }
    if ($hasTidakKonsisten || $ahpStatus !== 'konsisten') {
        sendJson(false, 'Bobot AHP Anda belum konsisten (CR > 0.10). Proses TOPSIS diblokir sampai CR <= 0.10.', ['alasan' => 'tidak_konsisten'], 422);
    }

    // 3. Baca filter opsional dari pengguna
    $maxHarga = (isset($body['max_harga']) && $body['max_harga'] !== '' && $body['max_harga'] !== null) ? (float)$body['max_harga'] : null;
    $minRam = (isset($body['min_ram']) && $body['min_ram'] !== '' && $body['min_ram'] !== null) ? (float)$body['min_ram'] : null;
    $minBaterai = (isset($body['min_baterai']) && $body['min_baterai'] !== '' && $body['min_baterai'] !== null) ? (float)$body['min_baterai'] : null;
    $merek = trim((string)($body['merek'] ?? ''));
    if (strtolower($merek) === 'semua') {
        $merek = '';
    }

    $filterPayload = [
        'max_harga' => $maxHarga,
        'min_ram' => $minRam,
        'min_baterai' => $minBaterai,
        'merek' => $merek !== '' ? $merek : null,
    ];

    // 4. Ambil seluruh smartphone aktif beserta matriks nilainya
    $sqlAlt = "SELECT id, kode, merek, model, chipset, tahun_rilis FROM alternatif WHERE status_aktif = 1";
    if ($merek !== '') {
        $mEsc = $conn->real_escape_string($merek);
        $sqlAlt .= " AND LOWER(merek) = LOWER('{$mEsc}')";
    }
    $sqlAlt .= " ORDER BY kode ASC, id ASC";

    $resAlt = $conn->query($sqlAlt);
    $candidates = [];
    $ids = [];
    while ($ra = $resAlt->fetch_assoc()) {
        $aid = (int)$ra['id'];
        $ra['id'] = $aid;
        $ra['tahun_rilis'] = (int)$ra['tahun_rilis'];
        $ra['nilai'] = [];
        $ra['nilai_by_kode'] = [];
        $candidates[$aid] = $ra;
        $ids[] = $aid;
    }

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
            if (isset($candidates[$aid])) {
                $candidates[$aid]['nilai'][$kid] = (float)$rp['nilai'];
                $candidates[$aid]['nilai_by_kode'][$rp['kode']] = (float)$rp['nilai'];
            }
        }
    }

    // Terapkan filter spesifikasi & kelengkapan nilai kriteria aktif
    $filtered = [];
    foreach ($candidates as $cand) {
        // Pastikan semua kriteria aktif memiliki nilai
        $complete = true;
        foreach ($kriteriaList as $k) {
            if (!isset($cand['nilai'][$k['id']])) {
                $complete = false;
                break;
            }
        }
        if (!$complete) continue;

        $harga = $cand['nilai_by_kode']['C1'] ?? null;
        $ram = $cand['nilai_by_kode']['C2'] ?? null;
        $baterai = $cand['nilai_by_kode']['C3'] ?? null;

        if ($maxHarga !== null && ($harga === null || $harga > $maxHarga)) continue;
        if ($minRam !== null && ($ram === null || $ram < $minRam)) continue;
        if ($minBaterai !== null && ($baterai === null || $baterai < $minBaterai)) continue;

        $filtered[] = $cand;
    }

    if (count($filtered) === 0) {
        sendJson(false, 'Tidak ada smartphone yang memenuhi filter spesifikasi Anda. Coba naikkan anggaran maksimum atau longgarkan filter RAM/Baterai/Merek.', null, 422);
    }

    // 5. Jalankan mesin rumus TOPSIS
    try {
        $hasilTopsis = hitungTOPSIS($filtered, $kriteriaList, $bobotMap);
    } catch (Throwable $e) {
        sendJson(false, 'Terjadi kesalahan saat menghitung TOPSIS: ' . $e->getMessage(), null, 500);
    }

    // Siapkan snapshot bobot + metadata kriteria agar riwayat tetap utuh jika master berubah
    $kriteriaSnapshot = [];
    foreach ($kriteriaList as $k) {
        $kriteriaSnapshot[] = [
            'id' => $k['id'],
            'kode' => $k['kode'],
            'nama' => $k['nama'],
            'jenis' => $k['jenis'],
            'satuan' => $k['satuan'],
            'bobot' => $bobotMap[$k['id']],
        ];
    }
    $bobotSnapshotObj = [
        'cr' => $ahpCr,
        'ci' => $ahpCi,
        'lambda_max' => $ahpLambda,
        'kriteria' => $kriteriaSnapshot,
    ];

    $filterJson = json_encode($filterPayload, JSON_UNESCAPED_UNICODE);
    $bobotJson = json_encode($bobotSnapshotObj, JSON_UNESCAPED_UNICODE);
    $jumlahAlt = count($filtered);

    // 6. Simpan ke tabel perhitungan & hasil_ranking
    $conn->begin_transaction();
    try {
        $stmtH = $conn->prepare("INSERT INTO perhitungan (user_id, tanggal, filter_json, bobot_json, jumlah_alternatif) VALUES (?, NOW(), ?, ?, ?)");
        $stmtH->bind_param('issi', $uid, $filterJson, $bobotJson, $jumlahAlt);
        $stmtH->execute();
        $perhitunganId = (int)$stmtH->insert_id;
        $stmtH->close();

        $stmtR = $conn->prepare("INSERT INTO hasil_ranking (perhitungan_id, alternatif_id, d_plus, d_minus, nilai_v, peringkat) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($hasilTopsis['ranking'] as $item) {
            $aid = $item['alternatif_id'];
            $dp = $item['d_plus'];
            $dm = $item['d_minus'];
            $nv = $item['nilai_v'];
            $rk = $item['peringkat'];
            $stmtR->bind_param('iidddi', $perhitunganId, $aid, $dp, $dm, $nv, $rk);
            $stmtR->execute();
        }
        $stmtR->close();

        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        sendJson(false, 'Gagal menyimpan riwayat perhitungan TOPSIS: ' . $e->getMessage(), null, 500);
    }

    // Ambil timestamp aktual
    $tanggal = $conn->query("SELECT tanggal FROM perhitungan WHERE id = {$perhitunganId}")->fetch_assoc()['tanggal'];

    // Lampirkan nilai harga, RAM, baterai ke item ranking untuk kemudahan tampilan di UI
    $metaLookup = [];
    foreach ($filtered as $f) {
        $metaLookup[$f['id']] = $f['nilai_by_kode'];
    }
    foreach ($hasilTopsis['ranking'] as &$rankItem) {
        $rankItem['spesifikasi_ringkas'] = $metaLookup[$rankItem['alternatif_id']] ?? [];
    }
    unset($rankItem);

    sendJson(true, "Perhitungan TOPSIS selesai untuk {$jumlahAlt} kandidat smartphone.", [
        'perhitungan_id' => $perhitunganId,
        'tanggal' => $tanggal,
        'filter' => $filterPayload,
        'bobot_info' => $bobotSnapshotObj,
        'hasil' => $hasilTopsis,
    ]);
}

sendJson(false, 'Metode HTTP tidak didukung.', null, 405);
