<?php
/**
 * Endpoint Manajemen Pengguna (Khusus Admin)
 * GET    -> Daftar seluruh pengguna beserta jumlah perhitungan & status AHP
 * PUT    -> Toggle status aktif/nonaktif akun atau reset password pengguna
 * DELETE -> Hapus akun pengguna (mencegah hapus akun sendiri / admin terakhir)
 */

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/auth_helper.php';

$admin = requireAdmin($conn);
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $search = trim((string)($_GET['search'] ?? ''));
    $roleFilter = trim((string)($_GET['role'] ?? ''));

    $where = [];
    $queryParams = [];
    if ($search !== '') {
        $where[] = '(u.nama LIKE ? OR u.email LIKE ?)';
        $needle = "%{$search}%";
        array_push($queryParams, $needle, $needle);
    }
    if ($roleFilter !== '' && in_array($roleFilter, ['admin', 'pengguna'], true)) {
        $where[] = 'u.role = ?';
        $queryParams[] = $roleFilter;
    }

    $sql = "
        SELECT u.id, u.nama, u.email, u.role, u.status_aktif, u.created_at, u.updated_at,
               (SELECT COUNT(*) FROM perhitungan p WHERE p.user_id = u.id) AS total_perhitungan,
               (SELECT ab.status FROM ahp_bobot ab WHERE ab.user_id = u.id LIMIT 1) AS ahp_status
        FROM users u
    ";
    if (count($where) > 0) {
        $sql .= " WHERE " . implode(' AND ', $where);
    }
    $sql .= " ORDER BY u.role ASC, u.created_at DESC, u.id ASC";

    $res = $conn->query($sql, $queryParams);
    $list = [];
    while ($row = $res->fetch_assoc()) {
        $list[] = [
            'id' => (int)$row['id'],
            'nama' => $row['nama'],
            'email' => $row['email'],
            'role' => $row['role'],
            'status_aktif' => (int)$row['status_aktif'],
            'total_perhitungan' => (int)$row['total_perhitungan'],
            'ahp_status' => $row['ahp_status'] ?? 'belum_diisi',
            'created_at' => $row['created_at'],
            'updated_at' => $row['updated_at'],
        ];
    }

    sendJson(true, 'Daftar pengguna berhasil dimuat.', $list);
}

if ($method === 'PUT') {
    $body = getJsonBody();
    $id = (int)($body['id'] ?? $_GET['id'] ?? 0);
    $action = trim((string)($body['action'] ?? ''));

    if ($id <= 0 || $action === '') {
        sendJson(false, 'ID pengguna dan aksi wajib diisi.', null, 400);
    }

    $resU = $conn->query("SELECT id, nama, email, role, status_aktif FROM users WHERE id = {$id} LIMIT 1");
    if (!$resU || $resU->num_rows === 0) {
        sendJson(false, 'Pengguna tidak ditemukan.', null, 404);
    }
    $target = $resU->fetch_assoc();

    if ($action === 'toggle_status') {
        if ($id === (int)$admin['id']) {
            sendJson(false, 'Anda tidak dapat menonaktifkan akun Admin Anda sendiri.', null, 422);
        }

        $newStatus = ((int)$target['status_aktif'] === 1) ? 0 : 1;
        if ($newStatus === 0) {
            // Hapus token sesi agar user langsung keluar saat dinonaktifkan
            $stmt = $conn->prepare("UPDATE users SET status_aktif = 0, api_token = NULL WHERE id = ?");
        } else {
            $stmt = $conn->prepare("UPDATE users SET status_aktif = 1 WHERE id = ?");
        }
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();

        $label = $newStatus === 1 ? 'diaktifkan' : 'dinonaktifkan';
        sendJson(true, "Akun {$target['nama']} berhasil {$label}.", [
            'id' => $id,
            'status_aktif' => $newStatus,
        ]);
    }

    if ($action === 'reset_password') {
        $passwordBaru = trim((string)($body['password_baru'] ?? ''));
        if ($passwordBaru === '') {
            $passwordBaru = 'user123';
        }
        if (strlen($passwordBaru) < 8) {
            sendJson(false, 'Password baru minimal 8 karakter.', null, 400);
        }

        $hash = password_hash($passwordBaru, PASSWORD_BCRYPT);
        $stmt = $conn->prepare("UPDATE users SET password = ?, api_token = NULL WHERE id = ?");
        $stmt->bind_param('si', $hash, $id);
        $stmt->execute();
        $stmt->close();

        sendJson(true, "Password akun {$target['nama']} berhasil direset menjadi \"{$passwordBaru}\".", [
            'id' => $id,
            'password_sementara' => $passwordBaru,
        ]);
    }

    sendJson(false, 'Aksi tidak dikenal. Gunakan "toggle_status" atau "reset_password".', null, 400);
}

if ($method === 'DELETE') {
    $body = getJsonBody();
    $id = (int)($_GET['id'] ?? $body['id'] ?? 0);
    if ($id <= 0) {
        sendJson(false, 'ID pengguna tidak valid.', null, 400);
    }
    if ($id === (int)$admin['id']) {
        sendJson(false, 'Anda tidak dapat menghapus akun Admin yang sedang login.', null, 422);
    }

    $resU = $conn->query("SELECT id, role FROM users WHERE id = {$id} LIMIT 1");
    if (!$resU || $resU->num_rows === 0) {
        sendJson(false, 'Pengguna tidak ditemukan.', null, 404);
    }
    $target = $resU->fetch_assoc();

    if ($target['role'] === 'admin') {
        $adminCount = (int)$conn->query("SELECT COUNT(*) AS c FROM users WHERE role = 'admin' AND status_aktif = 1")->fetch_assoc()['c'];
        if ($adminCount <= 1) {
            sendJson(false, 'Tidak dapat menghapus satu-satunya Admin aktif.', null, 422);
        }
    }

    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();

    sendJson(true, 'Pengguna berhasil dihapus.');
}

sendJson(false, 'Metode HTTP tidak didukung.', null, 405);
