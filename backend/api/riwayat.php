<?php
/**
 * Endpoint Riwayat Perhitungan & Export CSV
 * GET                         -> Daftar riwayat (Pengguna: milik sendiri; Admin: semua pengguna)
 * GET ?id=<id>                -> Detail satu riwayat beserta seluruh peringkat
 * GET ?action=export_csv&id=1 -> Unduh hasil ranking perhitungan dalam format .csv
 * DELETE ?id=<id>             -> Hapus riwayat (Pengguna: milik sendiri; Admin: semua)
 */

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/auth_helper.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$user = getAuthUser($conn);
$snapshotColumnResult = $conn->query("SELECT COUNT(*) AS c FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'hasil_ranking' AND column_name = 'snapshot_json'");
$snapshotSelect = ((int)($snapshotColumnResult->fetch_assoc()['c'] ?? 0) > 0) ? 'hr.snapshot_json' : 'NULL AS snapshot_json';

if ($method === 'GET' && $action === 'export_csv') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        sendJson(false, 'ID perhitungan tidak valid untuk ekspor CSV.', null, 400);
    }

    $stmt = $conn->prepare("
        SELECT p.id, p.user_id, p.tanggal, p.filter_json, p.jumlah_alternatif, u.nama AS nama_user
        FROM perhitungan p
        JOIN users u ON u.id = p.user_id
        WHERE p.id = ? LIMIT 1
    ");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    if (!$res || $res->num_rows === 0) {
        sendJson(false, 'Riwayat perhitungan tidak ditemukan.', null, 404);
    }
    $header = $res->fetch_assoc();
    $stmt->close();

    if ($user['role'] !== 'admin' && (int)$header['user_id'] !== (int)$user['id']) {
        sendJson(false, 'Akses ditolak (403). Anda tidak berhak mengekspor riwayat ini.', null, 403);
    }

    $resRank = $conn->query("
        SELECT hr.peringkat, a.kode, a.merek, a.model, a.chipset, a.tahun_rilis, {$snapshotSelect},
               hr.d_plus, hr.d_minus, hr.nilai_v,
               (SELECT pn.nilai FROM penilaian pn JOIN kriteria k ON k.id = pn.kriteria_id WHERE pn.alternatif_id = a.id AND k.kode = 'C1' LIMIT 1) AS harga,
               (SELECT pn.nilai FROM penilaian pn JOIN kriteria k ON k.id = pn.kriteria_id WHERE pn.alternatif_id = a.id AND k.kode = 'C2' LIMIT 1) AS ram,
               (SELECT pn.nilai FROM penilaian pn JOIN kriteria k ON k.id = pn.kriteria_id WHERE pn.alternatif_id = a.id AND k.kode = 'C3' LIMIT 1) AS baterai
        FROM hasil_ranking hr
        JOIN alternatif a ON a.id = hr.alternatif_id
        WHERE hr.perhitungan_id = {$id}
        ORDER BY hr.peringkat ASC
    ");

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="rekomendasi_spk_id_' . $id . '.csv"');

    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");

    fputcsv($out, [
        'Peringkat',
        'Kode',
        'Merek',
        'Model',
        'Chipset',
        'Tahun Rilis',
        'Harga (Rp)',
        'RAM (GB)',
        'Baterai (mAh)',
        'Jarak Positif (D+)',
        'Jarak Negatif (D-)',
        'Nilai Preferensi (V)'
    ]);

    while ($r = $resRank->fetch_assoc()) {
        $snapshot = !empty($r['snapshot_json']) ? json_decode($r['snapshot_json'], true) : null;
        $snapshot = is_array($snapshot) ? $snapshot : [];
        $historicalValues = $snapshot['nilai_by_kode'] ?? [];
        fputcsv($out, [
            $r['peringkat'],
            $snapshot['kode'] ?? $r['kode'],
            $snapshot['merek'] ?? $r['merek'],
            $snapshot['model'] ?? $r['model'],
            $snapshot['chipset'] ?? $r['chipset'],
            $snapshot['tahun_rilis'] ?? $r['tahun_rilis'],
            isset($historicalValues['C1']) ? number_format((float)$historicalValues['C1'], 2, '.', '') : ($r['harga'] !== null ? number_format((float)$r['harga'], 2, '.', '') : ''),
            $historicalValues['C2'] ?? $r['ram'] ?? '',
            $historicalValues['C3'] ?? $r['baterai'] ?? '',
            number_format((float)$r['d_plus'], 6, '.', ''),
            number_format((float)$r['d_minus'], 6, '.', ''),
            number_format((float)$r['nilai_v'], 6, '.', ''),
        ]);
    }

    fclose($out);
    exit();
}

if ($method === 'GET') {
    // Detail 1 riwayat
    if (isset($_GET['id']) && (int)$_GET['id'] > 0) {
        $id = (int)$_GET['id'];
        $stmt = $conn->prepare("
            SELECT p.id, p.user_id, p.tanggal, p.filter_json, p.bobot_json, p.jumlah_alternatif,
                   u.nama AS nama_user, u.email AS email_user
            FROM perhitungan p
            JOIN users u ON u.id = p.user_id
            WHERE p.id = ? LIMIT 1
        ");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res = $stmt->get_result();
        if (!$res || $res->num_rows === 0) {
            sendJson(false, 'Riwayat tidak ditemukan.', null, 404);
        }
        $row = $res->fetch_assoc();
        $stmt->close();

        if ($user['role'] !== 'admin' && (int)$row['user_id'] !== (int)$user['id']) {
            sendJson(false, 'Akses ditolak (403).', null, 403);
        }

        $ranking = [];
        $resR = $conn->query("
            SELECT hr.peringkat, hr.d_plus, hr.d_minus, hr.nilai_v, {$snapshotSelect},
                   a.id AS alternatif_id, a.kode, a.merek, a.model, a.chipset, a.tahun_rilis, a.status_aktif,
                   (SELECT pn.nilai FROM penilaian pn JOIN kriteria k ON k.id = pn.kriteria_id WHERE pn.alternatif_id = a.id AND k.kode = 'C1' LIMIT 1) AS harga,
                   (SELECT pn.nilai FROM penilaian pn JOIN kriteria k ON k.id = pn.kriteria_id WHERE pn.alternatif_id = a.id AND k.kode = 'C2' LIMIT 1) AS ram,
                   (SELECT pn.nilai FROM penilaian pn JOIN kriteria k ON k.id = pn.kriteria_id WHERE pn.alternatif_id = a.id AND k.kode = 'C3' LIMIT 1) AS baterai
            FROM hasil_ranking hr
            JOIN alternatif a ON a.id = hr.alternatif_id
            WHERE hr.perhitungan_id = {$id}
            ORDER BY hr.peringkat ASC
        ");
        while ($rr = $resR->fetch_assoc()) {
            $snapshot = !empty($rr['snapshot_json']) ? json_decode($rr['snapshot_json'], true) : null;
            $snapshot = is_array($snapshot) ? $snapshot : [];
            $historicalValues = $snapshot['nilai_by_kode'] ?? [];
            $ranking[] = [
                'peringkat' => (int)$rr['peringkat'],
                'alternatif_id' => (int)$rr['alternatif_id'],
                'kode' => $snapshot['kode'] ?? $rr['kode'],
                'merek' => $snapshot['merek'] ?? $rr['merek'],
                'model' => $snapshot['model'] ?? $rr['model'],
                'chipset' => $snapshot['chipset'] ?? $rr['chipset'],
                'tahun_rilis' => (int)($snapshot['tahun_rilis'] ?? $rr['tahun_rilis']),
                'status_aktif' => (int)($snapshot['status_aktif'] ?? $rr['status_aktif']),
                'harga' => isset($historicalValues['C1']) ? (float)$historicalValues['C1'] : ($rr['harga'] !== null ? (float)$rr['harga'] : null),
                'ram' => isset($historicalValues['C2']) ? (float)$historicalValues['C2'] : ($rr['ram'] !== null ? (float)$rr['ram'] : null),
                'baterai' => isset($historicalValues['C3']) ? (float)$historicalValues['C3'] : ($rr['baterai'] !== null ? (float)$rr['baterai'] : null),
                'd_plus' => (float)$rr['d_plus'],
                'd_minus' => (float)$rr['d_minus'],
                'nilai_v' => (float)$rr['nilai_v'],
            ];
        }

        sendJson(true, 'Detail riwayat berhasil dimuat.', [
            'id' => (int)$row['id'],
            'user_id' => (int)$row['user_id'],
            'nama_user' => $row['nama_user'],
            'email_user' => $row['email_user'],
            'tanggal' => $row['tanggal'],
            'filter' => $row['filter_json'] ? json_decode($row['filter_json'], true) : [],
            'bobot_info' => $row['bobot_json'] ? json_decode($row['bobot_json'], true) : null,
            'jumlah_alternatif' => (int)$row['jumlah_alternatif'],
            'ranking' => $ranking,
        ]);
    }

    // Daftar riwayat
    $where = [];
    $queryParams = [];
    if ($user['role'] !== 'admin') {
        $where[] = 'p.user_id = ?';
        $queryParams[] = (int)$user['id'];
    } elseif (!empty($_GET['user_id']) && (int)$_GET['user_id'] > 0) {
        $where[] = 'p.user_id = ?';
        $queryParams[] = (int)$_GET['user_id'];
    }

    $search = trim((string)($_GET['search'] ?? ''));
    if ($search !== '') {
        $where[] = '(u.nama LIKE ? OR u.email LIKE ? OR a.model LIKE ? OR a.merek LIKE ? OR a.kode LIKE ?)';
        $needle = "%{$search}%";
        array_push($queryParams, $needle, $needle, $needle, $needle, $needle);
    }

    if (!empty($_GET['tanggal_dari'])) {
        $dFrom = trim((string)$_GET['tanggal_dari']);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dFrom)) {
            $where[] = 'DATE(p.tanggal) >= ?';
            $queryParams[] = $dFrom;
        }
    }
    if (!empty($_GET['tanggal_sampai'])) {
        $dTo = trim((string)$_GET['tanggal_sampai']);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dTo)) {
            $where[] = 'DATE(p.tanggal) <= ?';
            $queryParams[] = $dTo;
        }
    }

    $sql = "
        SELECT p.id, p.user_id, p.tanggal, p.filter_json, p.bobot_json, p.jumlah_alternatif,
               u.nama AS nama_user, u.email AS email_user,
               a.kode AS top1_kode, a.merek AS top1_merek, a.model AS top1_model, hr.nilai_v AS top1_nilai_v
        FROM perhitungan p
        JOIN users u ON u.id = p.user_id
        LEFT JOIN hasil_ranking hr ON hr.perhitungan_id = p.id AND hr.peringkat = 1
        LEFT JOIN alternatif a ON a.id = hr.alternatif_id
    ";
    if (count($where) > 0) {
        $sql .= " WHERE " . implode(' AND ', $where);
    }
    $sql .= " ORDER BY p.tanggal DESC, p.id DESC";

    $res = $conn->query($sql, $queryParams);
    $list = [];
    while ($r = $res->fetch_assoc()) {
        $bobotInfo = $r['bobot_json'] ? json_decode($r['bobot_json'], true) : null;
        $list[] = [
            'id' => (int)$r['id'],
            'user_id' => (int)$r['user_id'],
            'nama_user' => $r['nama_user'],
            'email_user' => $r['email_user'],
            'tanggal' => $r['tanggal'],
            'filter' => $r['filter_json'] ? json_decode($r['filter_json'], true) : [],
            'cr' => isset($bobotInfo['cr']) ? (float)$bobotInfo['cr'] : null,
            'jumlah_alternatif' => (int)$r['jumlah_alternatif'],
            'top1_kode' => $r['top1_kode'],
            'top1_merek' => $r['top1_merek'],
            'top1_model' => $r['top1_model'],
            'top1_nilai_v' => $r['top1_nilai_v'] !== null ? (float)$r['top1_nilai_v'] : null,
        ];
    }

    sendJson(true, 'Daftar riwayat perhitungan berhasil dimuat.', $list);
}

if ($method === 'DELETE') {
    $body = getJsonBody();
    $id = (int)($_GET['id'] ?? $body['id'] ?? 0);
    if ($id <= 0) {
        sendJson(false, 'ID riwayat tidak valid.', null, 400);
    }

    $cek = $conn->prepare("SELECT user_id FROM perhitungan WHERE id = ? LIMIT 1");
    $cek->bind_param('i', $id);
    $cek->execute();
    $res = $cek->get_result();
    if (!$res || $res->num_rows === 0) {
        sendJson(false, 'Riwayat perhitungan tidak ditemukan.', null, 404);
    }
    $row = $res->fetch_assoc();
    $cek->close();

    if ($user['role'] !== 'admin' && (int)$row['user_id'] !== (int)$user['id']) {
        sendJson(false, 'Akses ditolak (403). Anda hanya dapat menghapus riwayat milik Anda sendiri.', null, 403);
    }

    $del = $conn->prepare("DELETE FROM perhitungan WHERE id = ?");
    $del->bind_param('i', $id);
    $del->execute();
    $del->close();

    sendJson(true, 'Riwayat perhitungan berhasil dihapus.');
}

sendJson(false, 'Metode HTTP tidak didukung.', null, 405);
