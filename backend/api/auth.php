<?php
/**
 * Endpoint Autentikasi & Profil Pengguna
 * Actions:
 *   GET  ?action=me       -> Cek sesi aktif berdasarkan Bearer token
 *   POST ?action=login    -> Login & buat api_token
 *   POST ?action=register -> Daftar akun pengguna baru
 *   POST ?action=forgot   -> Reset password berdasarkan email terdaftar
 *   POST ?action=profil   -> Ubah nama, email, dan/atau password (wajib login)
 *   POST ?action=logout   -> Hapus api_token sesi (wajib login)
 */

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/auth_helper.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'GET' && $action === 'me') {
    $user = getAuthUser($conn);
    sendJson(true, 'Sesi aktif valid.', ['user' => $user]);
}

if ($method !== 'POST') {
    sendJson(false, 'Metode HTTP tidak didukung untuk endpoint ini.', null, 405);
}

$body = getJsonBody();

switch ($action) {
    case 'login':
        $email = trim((string)($body['email'] ?? ''));
        $password = (string)($body['password'] ?? '');

        if ($email === '' || $password === '') {
            sendJson(false, 'Email dan password wajib diisi.', null, 400);
        }

        $stmt = $conn->prepare("SELECT id, nama, email, password, role, status_aktif FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $res = $stmt->get_result();

        if (!$res || $res->num_rows === 0) {
            sendJson(false, 'Email atau password salah.', null, 401);
        }

        $user = $res->fetch_assoc();
        $stmt->close();

        if (!password_verify($password, $user['password'])) {
            sendJson(false, 'Email atau password salah.', null, 401);
        }

        if ((int)$user['status_aktif'] !== 1) {
            sendJson(false, 'Akun Anda dinonaktifkan oleh Admin. Hubungi administrator.', null, 403);
        }

        $token = bin2hex(random_bytes(32));
        $upd = $conn->prepare("UPDATE users SET api_token = ? WHERE id = ?");
        $uid = (int)$user['id'];
        $upd->bind_param('si', $token, $uid);
        $upd->execute();
        $upd->close();

        sendJson(true, 'Login berhasil.', [
            'token' => $token,
            'user' => [
                'id' => $uid,
                'nama' => $user['nama'],
                'email' => $user['email'],
                'role' => $user['role'],
                'status_aktif' => (int)$user['status_aktif'],
            ]
        ]);
        break;

    case 'register':
        $nama = trim((string)($body['nama'] ?? ''));
        $email = trim((string)($body['email'] ?? ''));
        $password = (string)($body['password'] ?? '');

        if ($nama === '' || $email === '' || $password === '') {
            sendJson(false, 'Nama, email, dan password wajib diisi.', null, 400);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            sendJson(false, 'Format email tidak valid.', null, 400);
        }
        if (strlen($password) < 6) {
            sendJson(false, 'Password minimal terdiri dari 6 karakter.', null, 400);
        }

        $cek = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $cek->bind_param('s', $email);
        $cek->execute();
        if ($cek->get_result()->num_rows > 0) {
            sendJson(false, 'Email sudah terdaftar. Silakan gunakan email lain atau login.', null, 409);
        }
        $cek->close();

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $ins = $conn->prepare("INSERT INTO users (nama, email, password, role, status_aktif) VALUES (?, ?, ?, 'pengguna', 1)");
        $ins->bind_param('sss', $nama, $email, $hash);
        if (!$ins->execute()) {
            sendJson(false, 'Gagal mendaftarkan akun: ' . $conn->error, null, 500);
        }
        $newId = (int)$ins->insert_id;
        $ins->close();

        sendJson(true, 'Registrasi berhasil. Silakan login dengan akun baru Anda.', [
            'id' => $newId,
            'nama' => $nama,
            'email' => $email,
            'role' => 'pengguna'
        ], 201);
        break;

    case 'forgot':
        $email = trim((string)($body['email'] ?? ''));
        $passwordBaru = (string)($body['password_baru'] ?? '');

        if ($email === '' || $passwordBaru === '') {
            sendJson(false, 'Email dan password baru wajib diisi.', null, 400);
        }
        if (strlen($passwordBaru) < 6) {
            sendJson(false, 'Password baru minimal terdiri dari 6 karakter.', null, 400);
        }

        $cek = $conn->prepare("SELECT id, status_aktif FROM users WHERE email = ? LIMIT 1");
        $cek->bind_param('s', $email);
        $cek->execute();
        $res = $cek->get_result();
        if (!$res || $res->num_rows === 0) {
            sendJson(false, 'Email tidak ditemukan dalam sistem.', null, 404);
        }
        $row = $res->fetch_assoc();
        $cek->close();

        if ((int)$row['status_aktif'] !== 1) {
            sendJson(false, 'Akun sedang dinonaktifkan oleh Admin.', null, 403);
        }

        $hash = password_hash($passwordBaru, PASSWORD_BCRYPT);
        $uid = (int)$row['id'];
        $upd = $conn->prepare("UPDATE users SET password = ?, api_token = NULL WHERE id = ?");
        $upd->bind_param('si', $hash, $uid);
        $upd->execute();
        $upd->close();

        sendJson(true, 'Password berhasil diperbarui. Silakan login dengan password baru Anda.');
        break;

    case 'profil':
        $user = getAuthUser($conn);
        $nama = trim((string)($body['nama'] ?? ''));
        $email = trim((string)($body['email'] ?? ''));
        $passwordBaru = (string)($body['password_baru'] ?? '');

        if ($nama === '' || $email === '') {
            sendJson(false, 'Nama dan email tidak boleh kosong.', null, 400);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            sendJson(false, 'Format email tidak valid.', null, 400);
        }

        $cek = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1");
        $cek->bind_param('si', $email, $user['id']);
        $cek->execute();
        if ($cek->get_result()->num_rows > 0) {
            sendJson(false, 'Email sudah digunakan oleh akun lain.', null, 409);
        }
        $cek->close();

        if ($passwordBaru !== '') {
            if (strlen($passwordBaru) < 6) {
                sendJson(false, 'Password baru minimal 6 karakter.', null, 400);
            }
            $hash = password_hash($passwordBaru, PASSWORD_BCRYPT);
            $upd = $conn->prepare("UPDATE users SET nama = ?, email = ?, password = ? WHERE id = ?");
            $upd->bind_param('sssi', $nama, $email, $hash, $user['id']);
        } else {
            $upd = $conn->prepare("UPDATE users SET nama = ?, email = ? WHERE id = ?");
            $upd->bind_param('ssi', $nama, $email, $user['id']);
        }

        if (!$upd->execute()) {
            sendJson(false, 'Gagal memperbarui profil: ' . $conn->error, null, 500);
        }
        $upd->close();

        sendJson(true, 'Profil berhasil diperbarui.', [
            'user' => [
                'id' => $user['id'],
                'nama' => $nama,
                'email' => $email,
                'role' => $user['role'],
                'status_aktif' => $user['status_aktif'],
            ]
        ]);
        break;

    case 'logout':
        $user = getAuthUser($conn);
        $upd = $conn->prepare("UPDATE users SET api_token = NULL WHERE id = ?");
        $upd->bind_param('i', $user['id']);
        $upd->execute();
        $upd->close();
        sendJson(true, 'Logout berhasil.');
        break;

    default:
        sendJson(false, 'Aksi autentikasi tidak dikenal.', null, 400);
}
