<?php
/**
 * Endpoint CRUD Kriteria
 * GET    -> Daftar kriteria (wajib login; ?aktif_only=1 opsional)
 * POST   -> Tambah kriteria baru (Admin) + tandai bobot AHP kedaluwarsa jika aktif
 * PUT    -> Edit kriteria (Admin) + tandai bobot AHP kedaluwarsa jika status/jenis berubah
 * DELETE -> Soft delete jika sudah digunakan di data/riwayat, atau hapus permanen (Admin)
 */

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/auth_helper.php';

$method = $_SERVER['REQUEST_METHOD'];

/**
 * Menandai seluruh bobot AHP pengguna sebagai kedaluwarsa setiap kali
 * komposisi kriteria aktif berubah.
 */
function invalidateAllAhpWeights(PdoCompatConnection $conn): void {
    $conn->query("UPDATE ahp_bobot SET status = 'kedaluwarsa'");
}

if ($method === 'GET') {
    getAuthUser($conn);
    $aktifOnly = isset($_GET['aktif_only']) && $_GET['aktif_only'] === '1';
    $sql = "SELECT id, kode, nama, jenis, satuan, keterangan, status_aktif, created_at, updated_at FROM kriteria";
    if ($aktifOnly) {
        $sql .= " WHERE status_aktif = 1";
    }
    $sql .= " ORDER BY id ASC";

    $res = $conn->query($sql);
    $list = [];
    while ($row = $res->fetch_assoc()) {
        $row['id'] = (int)$row['id'];
        $row['status_aktif'] = (int)$row['status_aktif'];
        $list[] = $row;
    }

    sendJson(true, 'Daftar kriteria berhasil dimuat.', $list);
}

// Operasi tulis khusus Admin
requireAdmin($conn);

if ($method === 'POST') {
    $body = getJsonBody();
    $kode = strtoupper(trim((string)($body['kode'] ?? '')));
    $nama = trim((string)($body['nama'] ?? ''));
    $jenis = strtolower(trim((string)($body['jenis'] ?? '')));
    $satuan = trim((string)($body['satuan'] ?? ''));
    $keterangan = trim((string)($body['keterangan'] ?? ''));
    $statusAktif = isset($body['status_aktif']) ? ((int)$body['status_aktif'] ? 1 : 0) : 1;

    if ($kode === '' || $nama === '' || $satuan === '') {
        sendJson(false, 'Kode, nama kriteria, dan satuan wajib diisi.', null, 400);
    }
    if (!in_array($jenis, ['benefit', 'cost'], true)) {
        sendJson(false, 'Jenis kriteria harus "benefit" atau "cost".', null, 400);
    }

    $cek = $conn->prepare("SELECT id FROM kriteria WHERE kode = ? LIMIT 1");
    $cek->bind_param('s', $kode);
    $cek->execute();
    if ($cek->get_result()->num_rows > 0) {
        sendJson(false, "Kode kriteria '{$kode}' sudah digunakan.", null, 409);
    }
    $cek->close();

    $stmt = $conn->prepare("INSERT INTO kriteria (kode, nama, jenis, satuan, keterangan, status_aktif) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param('sssssi', $kode, $nama, $jenis, $satuan, $keterangan, $statusAktif);
    if (!$stmt->execute()) {
        sendJson(false, 'Gagal menambah kriteria: ' . $conn->error, null, 500);
    }
    $newId = (int)$stmt->insert_id;
    $stmt->close();

    if ($statusAktif === 1) {
        invalidateAllAhpWeights($conn);
    }

    sendJson(true, 'Kriteria berhasil ditambahkan. Bobot AHP pengguna ditandai kedaluwarsa agar dihitung ulang.', [
        'id' => $newId,
        'kode' => $kode,
        'nama' => $nama,
        'jenis' => $jenis,
        'satuan' => $satuan,
        'keterangan' => $keterangan,
        'status_aktif' => $statusAktif,
    ], 201);
}

if ($method === 'PUT') {
    $body = getJsonBody();
    $id = (int)($body['id'] ?? $_GET['id'] ?? 0);
    $kode = strtoupper(trim((string)($body['kode'] ?? '')));
    $nama = trim((string)($body['nama'] ?? ''));
    $jenis = strtolower(trim((string)($body['jenis'] ?? '')));
    $satuan = trim((string)($body['satuan'] ?? ''));
    $keterangan = trim((string)($body['keterangan'] ?? ''));
    $statusAktif = isset($body['status_aktif']) ? ((int)$body['status_aktif'] ? 1 : 0) : 1;

    if ($id <= 0 || $kode === '' || $nama === '' || $satuan === '') {
        sendJson(false, 'ID, kode, nama, dan satuan kriteria wajib diisi.', null, 400);
    }
    if (!in_array($jenis, ['benefit', 'cost'], true)) {
        sendJson(false, 'Jenis kriteria harus "benefit" atau "cost".', null, 400);
    }

    $oldRes = $conn->query("SELECT * FROM kriteria WHERE id = {$id} LIMIT 1");
    if (!$oldRes || $oldRes->num_rows === 0) {
        sendJson(false, 'Kriteria tidak ditemukan.', null, 404);
    }
    $old = $oldRes->fetch_assoc();

    // Validasi aturan minimal 5 kriteria aktif jika menonaktifkan kriteria yang sedang aktif
    if ((int)$old['status_aktif'] === 1 && $statusAktif === 0) {
        $aktifCount = (int)$conn->query("SELECT COUNT(*) AS c FROM kriteria WHERE status_aktif = 1")->fetch_assoc()['c'];
        if ($aktifCount <= 5) {
            sendJson(false, 'Tidak dapat menonaktifkan kriteria. Sistem wajib memiliki minimal 5 kriteria aktif.', null, 422);
        }
    }

    $cek = $conn->prepare("SELECT id FROM kriteria WHERE kode = ? AND id != ? LIMIT 1");
    $cek->bind_param('si', $kode, $id);
    $cek->execute();
    if ($cek->get_result()->num_rows > 0) {
        sendJson(false, "Kode kriteria '{$kode}' sudah digunakan kriteria lain.", null, 409);
    }
    $cek->close();

    $stmt = $conn->prepare("UPDATE kriteria SET kode = ?, nama = ?, jenis = ?, satuan = ?, keterangan = ?, status_aktif = ? WHERE id = ?");
    $stmt->bind_param('sssssii', $kode, $nama, $jenis, $satuan, $keterangan, $statusAktif, $id);
    if (!$stmt->execute()) {
        sendJson(false, 'Gagal memperbarui kriteria: ' . $conn->error, null, 500);
    }
    $stmt->close();

    $invalidated = false;
    if ((int)$old['status_aktif'] !== $statusAktif || $old['jenis'] !== $jenis) {
        invalidateAllAhpWeights($conn);
        $invalidated = true;
    }

    $msg = $invalidated
        ? 'Kriteria berhasil diperbarui dan bobot AHP pengguna ditandai kedaluwarsa.'
        : 'Kriteria berhasil diperbarui.';
    sendJson(true, $msg);
}

if ($method === 'DELETE') {
    $body = getJsonBody();
    $id = (int)($_GET['id'] ?? $body['id'] ?? 0);
    if ($id <= 0) {
        sendJson(false, 'ID kriteria tidak valid.', null, 400);
    }

    $oldRes = $conn->query("SELECT * FROM kriteria WHERE id = {$id} LIMIT 1");
    if (!$oldRes || $oldRes->num_rows === 0) {
        sendJson(false, 'Kriteria tidak ditemukan.', null, 404);
    }
    $old = $oldRes->fetch_assoc();

    if ((int)$old['status_aktif'] === 1) {
        $aktifCount = (int)$conn->query("SELECT COUNT(*) AS c FROM kriteria WHERE status_aktif = 1")->fetch_assoc()['c'];
        if ($aktifCount <= 5) {
            sendJson(false, 'Tidak dapat menghapus/menonaktifkan kriteria. Sistem wajib memiliki minimal 5 kriteria aktif.', null, 422);
        }
    }

    // Cek apakah kriteria sudah pernah dipakai di penilaian, bobot AHP, atau riwayat perhitungan
    $usedPenilaian = (int)$conn->query("SELECT COUNT(*) AS c FROM penilaian WHERE kriteria_id = {$id}")->fetch_assoc()['c'];
    $usedAhp = (int)$conn->query("SELECT COUNT(*) AS c FROM ahp_bobot WHERE kriteria_id = {$id}")->fetch_assoc()['c'];
    $usedRiwayat = (int)$conn->query("SELECT COUNT(*) AS c FROM perhitungan")->fetch_assoc()['c'];

    if ($usedPenilaian > 0 || $usedAhp > 0 || $usedRiwayat > 0) {
        // Soft delete untuk menjaga keutuhan riwayat dan data penilaian
        $stmt = $conn->prepare("UPDATE kriteria SET status_aktif = 0 WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();

        if ((int)$old['status_aktif'] === 1) {
            invalidateAllAhpWeights($conn);
        }

        sendJson(true, 'Kriteria dinonaktifkan (soft delete) karena sudah terkait dengan data/riwayat perhitungan. Bobot AHP pengguna ditandai kedaluwarsa.', [
            'soft_deleted' => true
        ]);
    } else {
        $stmt = $conn->prepare("DELETE FROM kriteria WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();

        if ((int)$old['status_aktif'] === 1) {
            invalidateAllAhpWeights($conn);
        }

        sendJson(true, 'Kriteria berhasil dihapus secara permanen.', [
            'soft_deleted' => false
        ]);
    }
}

sendJson(false, 'Metode HTTP tidak didukung.', null, 405);
