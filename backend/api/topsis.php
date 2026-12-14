<?php
/**
 * Endpoint Proses Rekomendasi TOPSIS & Detail Langkah Perhitungan
 * POST          -> Menjalankan filter spesifikasi & perhitungan TOPSIS (wajib bobot AHP konsisten)
 * GET ?id=<id>  -> Mengambil detail langkah perhitungan TOPSIS (X, R, Y, A+/A-, D+/D-, V) read-only
 */

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/auth_helper.php';
require_once __DIR__ . '/../helpers/ahp_math.php';
require_once __DIR__ . '/../helpers/topsis_math.php';

$method = $_SERVER['REQUEST_METHOD'];

function daftarProfilBobotTOPSIS(): array {
    return [
        'gamer' => ['label' => 'Gamer', 'weights' => ['C1'=>0.10, 'C2'=>0.20, 'C3'=>0.15, 'C4'=>0.05, 'C5'=>0.45, 'C6'=>0.05]],
        'fotografer' => ['label' => 'Fotografer', 'weights' => ['C1'=>0.15, 'C2'=>0.10, 'C3'=>0.15, 'C4'=>0.45, 'C5'=>0.10, 'C6'=>0.05]],
        'hemat' => ['label' => 'Hemat', 'weights' => ['C1'=>0.50, 'C2'=>0.10, 'C3'=>0.15, 'C4'=>0.05, 'C5'=>0.15, 'C6'=>0.05]],
    ];
}

if ($method === 'GET' && ($_GET['action'] ?? '') === 'weight_profiles') {
    getAuthUser($conn);
    $profiles = [];
    foreach (daftarProfilBobotTOPSIS() as $id => $profile) {
        $profiles[] = ['id' => $id] + $profile;
    }
    sendJson(true, 'Profil bobot TOPSIS berhasil dimuat.', ['profiles' => $profiles]);
}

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
    $snapshotColumnResult = $conn->query("SELECT COUNT(*) AS c FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'hasil_ranking' AND column_name = 'snapshot_json'");
    $hasSnapshotColumn = (int)($snapshotColumnResult->fetch_assoc()['c'] ?? 0) > 0;
    $snapshotSelect = $hasSnapshotColumn ? 'hr.snapshot_json' : 'NULL AS snapshot_json';
    $resRank = $conn->query("
        SELECT hr.alternatif_id, hr.d_plus, hr.d_minus, hr.nilai_v, hr.peringkat, {$snapshotSelect},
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
        $snapshot = !empty($rr['snapshot_json']) ? json_decode($rr['snapshot_json'], true) : null;
        $snapshot = is_array($snapshot) ? $snapshot : [];
        $kode = $snapshot['kode'] ?? $rr['kode'];
        $merek = $snapshot['merek'] ?? $rr['merek'];
        $model = $snapshot['model'] ?? $rr['model'];
        $chipset = $snapshot['chipset'] ?? $rr['chipset'];
        $tahunRilis = $snapshot['tahun_rilis'] ?? $rr['tahun_rilis'];
        $statusAktif = $snapshot['status_aktif'] ?? $rr['status_aktif'];
        $altIds[] = $aid;
        $savedRanking[] = [
            'alternatif_id' => $aid,
            'kode' => $kode,
            'merek' => $merek,
            'model' => $model,
            'chipset' => $chipset,
            'tahun_rilis' => (int)$tahunRilis,
            'status_aktif' => (int)$statusAktif,
            'd_plus' => (float)$rr['d_plus'],
            'd_minus' => (float)$rr['d_minus'],
            'nilai_v' => (float)$rr['nilai_v'],
            'peringkat' => (int)$rr['peringkat'],
        ];
        $altForCalc[$aid] = [
            'id' => $aid,
            'kode' => $kode,
            'merek' => $merek,
            'model' => $model,
            'chipset' => $chipset,
            'tahun_rilis' => (int)$tahunRilis,
            'nilai' => is_array($snapshot['nilai'] ?? null) ? $snapshot['nilai'] : [],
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
                if (!array_key_exists($kid, $altForCalc[$aid]['nilai'])) {
                    $altForCalc[$aid]['nilai'][$kid] = (float)$rp['nilai'];
                }
            }
        }
    }

    // Urutkan kandidat sesuai kode untuk tampilan tabel matriks X, R, Y yang rapi
    $altListOrdered = array_values($altForCalc);
    usort($altListOrdered, fn($a, $b) => strnatcasecmp($a['kode'], $b['kode']));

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
            'mode_bobot' => $bobotSnapshot['mode_bobot'] ?? 'ahp',
            'profil_bobot' => $bobotSnapshot['profil_bobot'] ?? null,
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
    $profileId = strtolower(trim((string)($body['profil_bobot'] ?? 'ahp')));
    $availableProfiles = daftarProfilBobotTOPSIS();
    if ($profileId !== 'ahp' && !isset($availableProfiles[$profileId])) {
        sendJson(false, 'Profil bobot tidak dikenal. Pilih AHP Aktif, Gamer, Fotografer, atau Hemat.', null, 422);
    }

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
    $filterCriterionIds = ['harga'=>null,'ram'=>null,'baterai'=>null];
    foreach ($kriteriaList as $criterion) {
        $name = mb_strtolower($criterion['nama'] . ' ' . $criterion['satuan']);
        if ($filterCriterionIds['harga'] === null && (str_contains($name, 'harga') || str_contains($name, 'rupiah'))) $filterCriterionIds['harga'] = (int)$criterion['id'];
        if ($filterCriterionIds['ram'] === null && str_contains($name, 'ram')) $filterCriterionIds['ram'] = (int)$criterion['id'];
        if ($filterCriterionIds['baterai'] === null && (str_contains($name, 'baterai') || str_contains($name, 'mah'))) $filterCriterionIds['baterai'] = (int)$criterion['id'];
    }
    $requestedFilterIds = $body['filter_kriteria_ids'] ?? [];
    if (is_array($requestedFilterIds)) {
        foreach ($filterCriterionIds as $filterName => $detectedId) {
            $requestedId = (int)($requestedFilterIds[$filterName] ?? 0);
            if ($requestedId > 0) {
                $found = false;
                foreach ($kriteriaList as $criterion) {
                    if ((int)$criterion['id'] !== $requestedId) continue;
                    $label = strtolower($criterion['nama'] . ' ' . $criterion['satuan']);
                    $matches = $filterName === 'harga'
                        ? (str_contains($label, 'harga') || str_contains($label, 'rupiah'))
                        : ($filterName === 'ram' ? str_contains($label, 'ram') : (str_contains($label, 'baterai') || str_contains($label, 'mah')));
                    if (!$matches) sendJson(false, "ID kriteria untuk filter {$filterName} tidak sesuai dengan jenis spesifikasi.", null, 422);
                    $found = true;
                }
                if (!$found) sendJson(false, 'ID kriteria filter tidak aktif atau tidak valid.', null, 422);
                $filterCriterionIds[$filterName] = $requestedId;
            }
        }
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

    // DECIMAL(10,6) stores display weights rounded to six places. Rebuild the
    // unrounded priority vector from the saved Saaty matrix for TOPSIS so the
    // calculation matches the AHP result and the workbook precision.
    if ($profileId === 'ahp' && count($bobotMap) === count($kriteriaList)) {
        $criterionIds = array_map(static fn(array $criterion): int => (int)$criterion['id'], $kriteriaList);
        $idToIndex = array_flip($criterionIds);
        $matrixSize = count($criterionIds);
        $pairwise = array_fill(0, $matrixSize, array_fill(0, $matrixSize, 1.0));
        $idList = implode(',', $criterionIds);
        $pairResult = $conn->query("SELECT kriteria_i, kriteria_j, nilai FROM ahp_perbandingan WHERE user_id = ? AND kriteria_i IN ({$idList}) AND kriteria_j IN ({$idList})", [$uid]);
        $pairCount = 0;
        while ($pair = $pairResult->fetch_assoc()) {
            $i = $idToIndex[(int)$pair['kriteria_i']] ?? null;
            $j = $idToIndex[(int)$pair['kriteria_j']] ?? null;
            if ($i === null || $j === null) continue;
            $pairwise[$i][$j] = (float)$pair['nilai'];
            $pairCount++;
        }

        if ($pairCount === $matrixSize * $matrixSize) {
            $saatyScale = [1.0, 2.0, 3.0, 4.0, 5.0, 6.0, 7.0, 8.0, 9.0,
                1/2, 1/3, 1/4, 1/5, 1/6, 1/7, 1/8, 1/9];
            for ($i = 0; $i < $matrixSize; $i++) {
                $pairwise[$i][$i] = 1.0;
                for ($j = $i + 1; $j < $matrixSize; $j++) {
                    $stored = $pairwise[$i][$j];
                    $nearest = $stored;
                    $smallestDifference = INF;
                    foreach ($saatyScale as $allowed) {
                        $difference = abs($stored - $allowed);
                        if ($difference < $smallestDifference) {
                            $smallestDifference = $difference;
                            $nearest = $allowed;
                        }
                    }
                    $pairwise[$i][$j] = $nearest;
                    $pairwise[$j][$i] = 1.0 / $nearest;
                }
            }

            try {
                $preciseAhp = hitungAHP($pairwise);
                if (!$preciseAhp['konsisten'] && $profileId === 'ahp') {
                    sendJson(false, 'Matriks AHP tersimpan tidak konsisten. Hitung ulang bobot AHP sebelum menjalankan TOPSIS.', ['alasan' => 'tidak_konsisten'], 422);
                }
                if ($preciseAhp['konsisten']) {
                    foreach ($kriteriaList as $index => $criterion) {
                        $bobotMap[(int)$criterion['id']] = $preciseAhp['bobot'][$index];
                    }
                    $ahpCr = $preciseAhp['cr'];
                    $ahpCi = $preciseAhp['ci'];
                    $ahpLambda = $preciseAhp['lambda_max'];
                }
            } catch (InvalidArgumentException $e) {
                if ($profileId === 'ahp') {
                    sendJson(false, 'Matriks AHP tersimpan tidak valid: ' . $e->getMessage(), ['alasan' => 'matriks_ahp_tidak_valid'], 422);
                }
            }
        }
    }

    $profileLabel = null;
    if ($profileId === 'ahp') {
        if (count($bobotMap) === 0) {
            sendJson(false, 'Anda belum mengisi pembobotan AHP. Silakan lakukan perbandingan kriteria AHP terlebih dahulu hingga CR <= 0.10.', ['alasan' => 'belum_diisi'], 422);
        }
        if ($hasKedaluwarsa || count($bobotMap) !== count($kriteriaList)) {
            sendJson(false, 'Bobot AHP belum aktif karena matriks direset atau kriteria aktif berubah. Silakan hitung ulang bobot AHP terlebih dahulu.', ['alasan' => 'kedaluwarsa'], 422);
        }
        if ($hasTidakKonsisten || $ahpStatus !== 'konsisten') {
            sendJson(false, 'Bobot AHP Anda belum konsisten (CR > 0.10). Proses TOPSIS diblokir sampai CR <= 0.10.', ['alasan' => 'tidak_konsisten'], 422);
        }
    } else {
        $profile = $availableProfiles[$profileId];
        $activeCriterionCodes = array_map(static fn(array $criterion): string => strtoupper((string)$criterion['kode']), $kriteriaList);
        sort($activeCriterionCodes);
        if ($activeCriterionCodes !== ['C1', 'C2', 'C3', 'C4', 'C5', 'C6']) {
            sendJson(false, 'Profil bobot skenario hanya berlaku saat kriteria aktif adalah C1 sampai C6.', ['alasan' => 'kriteria_tidak_sesuai_profil'], 422);
        }
        foreach ($kriteriaList as $criterion) {
            $code = strtoupper((string)$criterion['kode']);
            $bobotMap[(int)$criterion['id']] = (float)$profile['weights'][$code];
        }
        if (abs(array_sum($bobotMap) - 1.0) > 1e-9) {
            sendJson(false, 'Total bobot profil harus sama dengan 1.00.', ['alasan' => 'total_bobot_profil_tidak_valid'], 422);
        }
        $profileLabel = $profile['label'];
        $ahpCr = $ahpCi = $ahpLambda = null;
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

    // 4. Gunakan 50 alternatif acuan SPS yang dipetakan aditif ke inventaris.
    // Semua alternatif tetap tersimpan/terlihat di katalog; hanya populasi hitung
    // TOPSIS yang mengikuti lembar perhitungan manual.
    $referenceTableResult = $conn->query("SELECT COUNT(*) AS c FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'sps_reference_topsis'");
    if ((int)($referenceTableResult->fetch_assoc()['c'] ?? 0) !== 1) {
        sendJson(false, 'Tabel acuan SPS belum tersedia. Jalankan migrasi 006 dan scripts/sync_sps_reference.php.', ['alasan' => 'migrasi_sps_belum_dijalankan'], 503);
    }
    $referenceCountResult = $conn->query("SELECT COUNT(*) AS c FROM sps_reference_topsis");
    $referenceCount = (int)($referenceCountResult->fetch_assoc()['c'] ?? 0);
    if ($referenceCount !== 50) {
        sendJson(false, 'Data acuan SPS belum lengkap. Jalankan migrasi 006 dan scripts/sync_sps_reference.php.', ['alasan' => 'referensi_sps_tidak_lengkap'], 503);
    }

    $activeCriterionCodes = array_map(static fn(array $criterion): string => strtoupper((string)$criterion['kode']), $kriteriaList);
    sort($activeCriterionCodes);
    if ($activeCriterionCodes !== ['C1', 'C2', 'C3', 'C4', 'C5', 'C6']) {
        sendJson(false, 'Acuan SPS hanya berlaku untuk kriteria aktif C1 sampai C6.', ['alasan' => 'kriteria_tidak_sesuai_sps'], 422);
    }

    $sqlAlt = "SELECT a.id, r.kode_sps AS kode, a.kode AS kode_database, r.merek_sps AS merek, r.model_sps AS model,
                      a.chipset, a.tahun_rilis, r.c1_harga, r.c2_ram, r.c3_baterai, r.c4_kamera, r.c5_prosesor, r.c6_berat
               FROM sps_reference_topsis r
               JOIN alternatif a ON a.id = r.alternatif_id AND a.status_aktif = 1";
    $sqlAlt .= " ORDER BY CAST(SUBSTRING(r.kode_sps, 2) AS UNSIGNED) ASC, a.id ASC";

    $resAlt = $conn->query($sqlAlt);
    $candidates = [];
    $ids = [];
    while ($ra = $resAlt->fetch_assoc()) {
        $aid = (int)$ra['id'];
        $ra['id'] = $aid;
        $ra['tahun_rilis'] = (int)$ra['tahun_rilis'];
        $referenceByCode = [
            'C1' => (float)$ra['c1_harga'],
            'C2' => (float)$ra['c2_ram'],
            'C3' => (float)$ra['c3_baterai'],
            'C4' => (float)$ra['c4_kamera'],
            'C5' => (float)$ra['c5_prosesor'],
            'C6' => (float)$ra['c6_berat'],
        ];
        $ra['nilai'] = [];
        $ra['nilai_by_id'] = [];
        foreach ($kriteriaList as $criterion) {
            $criterionCode = strtoupper((string)$criterion['kode']);
            $value = $referenceByCode[$criterionCode] ?? null;
            if ($value === null || $value <= 0) {
                sendJson(false, "Nilai acuan SPS {$criterionCode} untuk {$ra['merek']} {$ra['model']} tidak valid.", ['alasan' => 'nilai_referensi_tidak_valid'], 503);
            }
            $criterionId = (int)$criterion['id'];
            $ra['nilai'][$criterionId] = $value;
            $ra['nilai_by_id'][$criterionId] = $value;
        }
        unset($ra['c1_harga'], $ra['c2_ram'], $ra['c3_baterai'], $ra['c4_kamera'], $ra['c5_prosesor'], $ra['c6_berat']);
        $candidates[$aid] = $ra;
        $ids[] = $aid;
    }
    if (count($ids) !== 50) {
        sendJson(false, 'Sebagian alternatif acuan SPS tidak aktif atau tidak ditemukan.', ['jumlah_ditemukan' => count($ids)], 503);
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

        if ($merek !== '' && strcasecmp((string)$cand['merek'], $merek) !== 0) continue;

        $harga = $filterCriterionIds['harga'] ? ($cand['nilai_by_id'][$filterCriterionIds['harga']] ?? null) : null;
        $ram = $filterCriterionIds['ram'] ? ($cand['nilai_by_id'][$filterCriterionIds['ram']] ?? null) : null;
        $baterai = $filterCriterionIds['baterai'] ? ($cand['nilai_by_id'][$filterCriterionIds['baterai']] ?? null) : null;

        if ($maxHarga !== null && (!$filterCriterionIds['harga'] || $harga === null || $harga > $maxHarga)) continue;
        if ($minRam !== null && (!$filterCriterionIds['ram'] || $ram === null || $ram < $minRam)) continue;
        if ($minBaterai !== null && (!$filterCriterionIds['baterai'] || $baterai === null || $baterai < $minBaterai)) continue;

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
        'mode_bobot' => $profileId === 'ahp' ? 'ahp' : 'profil',
        'profil_bobot' => $profileLabel,
        'cr' => $ahpCr,
        'ci' => $ahpCi,
        'lambda_max' => $ahpLambda,
        'kriteria' => $kriteriaSnapshot,
    ];

    $filterJson = json_encode($filterPayload, JSON_UNESCAPED_UNICODE);
    $bobotJson = json_encode($bobotSnapshotObj, JSON_UNESCAPED_UNICODE);
    $jumlahAlt = count($filtered);

    $snapshotColumnResult = $conn->query("SELECT COUNT(*) AS c FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'hasil_ranking' AND column_name = 'snapshot_json'");
    $hasSnapshotColumn = (int)($snapshotColumnResult->fetch_assoc()['c'] ?? 0) > 0;
    if (!$hasSnapshotColumn) {
        sendJson(false, 'Riwayat belum mendukung snapshot nilai. Jalankan migrasi 004 sebelum TOPSIS.', null, 503);
    }
    $snapshotByAlternativeId = [];
    foreach ($filtered as $candidate) {
        $snapshotByAlternativeId[(int)$candidate['id']] = [
            'kode' => $candidate['kode'],
            'kode_database' => $candidate['kode_database'],
            'merek' => $candidate['merek'],
            'model' => $candidate['model'],
            'chipset' => $candidate['chipset'],
            'tahun_rilis' => $candidate['tahun_rilis'],
            'status_aktif' => 1,
            'nilai' => $candidate['nilai'],
        ];
    }

    // 6. Simpan ke tabel perhitungan & hasil_ranking
    $conn->begin_transaction();
    try {
        $stmtH = $conn->prepare("INSERT INTO perhitungan (user_id, tanggal, filter_json, bobot_json, jumlah_alternatif) VALUES (?, NOW(), ?, ?, ?)");
        $stmtH->bind_param('issi', $uid, $filterJson, $bobotJson, $jumlahAlt);
        $stmtH->execute();
        $perhitunganId = (int)$stmtH->insert_id;
        $stmtH->close();

        $stmtR = $conn->prepare("INSERT INTO hasil_ranking (perhitungan_id, alternatif_id, d_plus, d_minus, nilai_v, peringkat, snapshot_json) VALUES (?, ?, ?, ?, ?, ?, ?)");
        foreach ($hasilTopsis['ranking'] as $item) {
            $aid = $item['alternatif_id'];
            $dp = $item['d_plus'];
            $dm = $item['d_minus'];
            $nv = $item['nilai_v'];
            $rk = $item['peringkat'];
            $snapshotJson = json_encode($snapshotByAlternativeId[$aid] ?? [], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $stmtR->bind_param('iidddis', $perhitunganId, $aid, $dp, $dm, $nv, $rk, $snapshotJson);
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
        $metaLookup[$f['id']] = $f['nilai_by_id'];
    }
    foreach ($hasilTopsis['ranking'] as &$rankItem) {
        $rankItem['spesifikasi_ringkas'] = $metaLookup[$rankItem['alternatif_id']] ?? [];
    }
    unset($rankItem);

    sendJson(true, "Perhitungan TOPSIS selesai untuk {$jumlahAlt} kandidat smartphone.", [
        'perhitungan_id' => $perhitunganId,
        'tanggal' => $tanggal,
        'filter' => $filterPayload,
            'mode_bobot' => $profileId === 'ahp' ? 'ahp' : 'profil',
            'profil_bobot' => $profileLabel,
        'bobot_info' => $bobotSnapshotObj,
        'hasil' => $hasilTopsis,
    ]);
}

sendJson(false, 'Metode HTTP tidak didukung.', null, 405);
