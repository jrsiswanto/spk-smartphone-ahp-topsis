<?php
/**
 * Endpoint Dashboard Ringkasan (Admin & Pengguna)
 * GET -> Mengembalikan statistik KPI, grafik, dan aktivitas terbaru sesuai peran token.
 */

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/auth_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendJson(false, 'Metode HTTP tidak didukung.', null, 405);
}

$user = getAuthUser($conn);

// Statistik umum master data
$totalHpAktif = (int)$conn->query("SELECT COUNT(*) AS c FROM alternatif WHERE status_aktif = 1")->fetch_assoc()['c'];
$totalHpSemua = (int)$conn->query("SELECT COUNT(*) AS c FROM alternatif")->fetch_assoc()['c'];
$totalKriteriaAktif = (int)$conn->query("SELECT COUNT(*) AS c FROM kriteria WHERE status_aktif = 1")->fetch_assoc()['c'];

if ($user['role'] === 'admin') {
    $totalPengguna = (int)$conn->query("SELECT COUNT(*) AS c FROM users WHERE role = 'pengguna'")->fetch_assoc()['c'];
    $totalPenggunaAktif = (int)$conn->query("SELECT COUNT(*) AS c FROM users WHERE role = 'pengguna' AND status_aktif = 1")->fetch_assoc()['c'];
    $totalPerhitungan = (int)$conn->query("SELECT COUNT(*) AS c FROM perhitungan")->fetch_assoc()['c'];

    // Grafik jumlah smartphone aktif per merek
    $merekChart = [];
    $resMerek = $conn->query("SELECT merek, COUNT(*) AS jumlah FROM alternatif WHERE status_aktif = 1 GROUP BY merek ORDER BY jumlah DESC, merek ASC");
    while ($row = $resMerek->fetch_assoc()) {
        $merekChart[] = [
            'merek' => $row['merek'],
            'jumlah' => (int)$row['jumlah'],
        ];
    }

    // Aktivitas 5 perhitungan terakhir seluruh pengguna
    $aktivitas = [];
    $sqlAkt = "
        SELECT p.id, p.tanggal, p.jumlah_alternatif, u.nama AS nama_user, u.email AS email_user,
               a.kode AS top1_kode, a.merek AS top1_merek, a.model AS top1_model, hr.nilai_v AS top1_nilai_v
        FROM perhitungan p
        JOIN users u ON u.id = p.user_id
        LEFT JOIN hasil_ranking hr ON hr.perhitungan_id = p.id AND hr.peringkat = 1
        LEFT JOIN alternatif a ON a.id = hr.alternatif_id
        ORDER BY p.tanggal DESC, p.id DESC
        LIMIT 5
    ";
    $resAkt = $conn->query($sqlAkt);
    while ($row = $resAkt->fetch_assoc()) {
        $aktivitas[] = [
            'id' => (int)$row['id'],
            'tanggal' => $row['tanggal'],
            'jumlah_alternatif' => (int)$row['jumlah_alternatif'],
            'nama_user' => $row['nama_user'],
            'email_user' => $row['email_user'],
            'top1_kode' => $row['top1_kode'],
            'top1_merek' => $row['top1_merek'],
            'top1_model' => $row['top1_model'],
            'top1_nilai_v' => $row['top1_nilai_v'] !== null ? (float)$row['top1_nilai_v'] : null,
        ];
    }

    // Kelengkapan matriks penilaian
    $expectedCells = $totalHpAktif * $totalKriteriaAktif;
    $filledCells = (int)$conn->query("
        SELECT COUNT(*) AS c
        FROM penilaian pn
        JOIN alternatif a ON a.id = pn.alternatif_id AND a.status_aktif = 1
        JOIN kriteria k ON k.id = pn.kriteria_id AND k.status_aktif = 1
    ")->fetch_assoc()['c'];

    sendJson(true, 'Data dashboard admin berhasil dimuat.', [
        'role' => 'admin',
        'kpi' => [
            'total_smartphone_aktif' => $totalHpAktif,
            'total_smartphone_semua' => $totalHpSemua,
            'total_kriteria_aktif' => $totalKriteriaAktif,
            'total_pengguna' => $totalPengguna,
            'total_pengguna_aktif' => $totalPenggunaAktif,
            'total_perhitungan' => $totalPerhitungan,
            'kelengkapan_nilai_persen' => $expectedCells > 0 ? round(($filledCells / $expectedCells) * 100, 1) : 100,
        ],
        'merek_chart' => $merekChart,
        'aktivitas_terbaru' => $aktivitas,
    ]);
} else {
    $uid = (int)$user['id'];

    // Status bobot AHP milik pengguna
    $stmtAhp = $conn->prepare("
        SELECT ab.kriteria_id, k.kode, k.nama, k.jenis, ab.bobot, ab.lambda_max, ab.ci, ab.cr, ab.status, ab.updated_at
        FROM ahp_bobot ab
        JOIN kriteria k ON k.id = ab.kriteria_id
        WHERE ab.user_id = ? AND k.status_aktif = 1
        ORDER BY k.id ASC
    ");
    $stmtAhp->bind_param('i', $uid);
    $stmtAhp->execute();
    $resAhp = $stmtAhp->get_result();

    $bobotList = [];
    $ahpStatus = 'belum_diisi';
    $ahpCr = null;
    $ahpUpdatedAt = null;
    while ($row = $resAhp->fetch_assoc()) {
        $bobotList[] = [
            'kriteria_id' => (int)$row['kriteria_id'],
            'kode' => $row['kode'],
            'nama' => $row['nama'],
            'jenis' => $row['jenis'],
            'bobot' => (float)$row['bobot'],
        ];
        $ahpCr = (float)$row['cr'];
        $ahpUpdatedAt = $row['updated_at'];
        $ahpStatus = $row['status'];
    }
    $stmtAhp->close();

    if (count($bobotList) > 0 && count($bobotList) !== $totalKriteriaAktif) {
        $ahpStatus = 'kedaluwarsa';
    }

    // Total riwayat pengguna
    $stmtTot = $conn->prepare("SELECT COUNT(*) AS c FROM perhitungan WHERE user_id = ?");
    $stmtTot->bind_param('i', $uid);
    $stmtTot->execute();
    $totalRiwayat = (int)$stmtTot->get_result()->fetch_assoc()['c'];
    $stmtTot->close();

    // Perhitungan terakhir pengguna beserta Top 5 smartphone
    $lastPerhitungan = null;
    $stmtLast = $conn->prepare("SELECT id, tanggal, filter_json, jumlah_alternatif FROM perhitungan WHERE user_id = ? ORDER BY tanggal DESC, id DESC LIMIT 1");
    $stmtLast->bind_param('i', $uid);
    $stmtLast->execute();
    $resLast = $stmtLast->get_result();
    if ($resLast && $resLast->num_rows > 0) {
        $p = $resLast->fetch_assoc();
        $pid = (int)$p['id'];
        $top5 = [];
        $resTop = $conn->query("
            SELECT hr.peringkat, hr.d_plus, hr.d_minus, hr.nilai_v,
                   a.id AS alternatif_id, a.kode, a.merek, a.model, a.chipset, a.tahun_rilis,
                   (SELECT pn.nilai FROM penilaian pn JOIN kriteria k ON k.id = pn.kriteria_id WHERE pn.alternatif_id = a.id AND k.kode = 'C1' LIMIT 1) AS harga
            FROM hasil_ranking hr
            JOIN alternatif a ON a.id = hr.alternatif_id
            WHERE hr.perhitungan_id = {$pid}
            ORDER BY hr.peringkat ASC
            LIMIT 5
        ");
        while ($r = $resTop->fetch_assoc()) {
            $top5[] = [
                'peringkat' => (int)$r['peringkat'],
                'alternatif_id' => (int)$r['alternatif_id'],
                'kode' => $r['kode'],
                'merek' => $r['merek'],
                'model' => $r['model'],
                'chipset' => $r['chipset'],
                'tahun_rilis' => (int)$r['tahun_rilis'],
                'harga' => $r['harga'] !== null ? (float)$r['harga'] : null,
                'd_plus' => (float)$r['d_plus'],
                'd_minus' => (float)$r['d_minus'],
                'nilai_v' => (float)$r['nilai_v'],
            ];
        }

        $lastPerhitungan = [
            'id' => $pid,
            'tanggal' => $p['tanggal'],
            'filter' => $p['filter_json'] ? json_decode($p['filter_json'], true) : null,
            'jumlah_alternatif' => (int)$p['jumlah_alternatif'],
            'top5' => $top5,
        ];
    }
    $stmtLast->close();

    sendJson(true, 'Data dashboard pengguna berhasil dimuat.', [
        'role' => 'pengguna',
        'kpi' => [
            'total_smartphone_aktif' => $totalHpAktif,
            'total_kriteria_aktif' => $totalKriteriaAktif,
            'total_riwayat' => $totalRiwayat,
            'ahp_status' => $ahpStatus,
            'ahp_cr' => $ahpCr,
            'ahp_updated_at' => $ahpUpdatedAt,
        ],
        'bobot_ahp' => $bobotList,
        'perhitungan_terakhir' => $lastPerhitungan,
    ]);
}
