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
require_once __DIR__ . '/../helpers/mailer.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'GET' && $action === 'me') {
    $user = getAuthUser($conn);
    sendJson(true, 'Sesi aktif valid.', ['user' => $user]);
}

if ($method === 'GET' && $action === 'activate') {
    $token = trim((string)($_GET['token'] ?? ''));
    if ($token === '') sendJson(false, 'Token aktivasi wajib diisi.', null, 400);
    $conn->begin_transaction();
    try {
        $hash = hash('sha256', $token);
        $stmt = $conn->prepare('SELECT id, user_id FROM account_verification_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1 FOR UPDATE');
        $stmt->bind_param('s', $hash);
        $stmt->execute();
        $activation = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$activation) {
            $conn->rollback();
            sendJson(false, 'Tautan aktivasi tidak valid atau sudah kedaluwarsa.', null, 410);
        }
        $userId = (int)$activation['user_id'];
        $update = $conn->prepare('UPDATE users SET email_verified = 1, status_aktif = 1 WHERE id = ? AND email_verified = 0');
        $update->bind_param('i', $userId);
        if (!$update->execute()) throw new RuntimeException('Gagal mengaktifkan akun.');
        $update->close();
        $mark = $conn->prepare('UPDATE account_verification_tokens SET used_at = NOW() WHERE id = ? AND used_at IS NULL');
        $activationId = (int)$activation['id'];
        $mark->bind_param('i', $activationId);
        if (!$mark->execute() || $mark->affected_rows !== 1) throw new RuntimeException('Token aktivasi telah digunakan.');
        $mark->close();
        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        sendJson(false, 'Aktivasi akun gagal.', null, 500);
    }
    sendJson(true, 'Email terverifikasi. Akun Anda sudah aktif dan dapat digunakan untuk login.');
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

        $stmt = $conn->prepare("SELECT id, nama, email, password, role, status_aktif, email_verified FROM users WHERE email = ? LIMIT 1");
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

        if ((int)$user['email_verified'] !== 1) {
            sendJson(false, 'Email belum diverifikasi. Buka tautan aktivasi yang dikirim saat registrasi.', null, 403);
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
        if (strlen($password) < 8) {
            sendJson(false, 'Password minimal terdiri dari 8 karakter.', null, 400);
        }
        if (getenv('SPK_MAIL_ENABLED') !== '1') {
            sendJson(false, 'Registrasi memerlukan layanan email aktif. Atur SPK_MAIL_ENABLED dan SMTP/sendmail XAMPP terlebih dahulu.', null, 503);
        }

        $cek = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $cek->bind_param('s', $email);
        $cek->execute();
        if ($cek->get_result()->num_rows > 0) {
            sendJson(false, 'Email sudah terdaftar. Silakan gunakan email lain atau login.', null, 409);
        }
        $cek->close();

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $ins = $conn->prepare("INSERT INTO users (nama, email, password, role, status_aktif, email_verified) VALUES (?, ?, ?, 'pengguna', 0, 0)");
        $ins->bind_param('sss', $nama, $email, $hash);
        if (!$ins->execute()) {
            sendJson(false, 'Gagal mendaftarkan akun: ' . $conn->error, null, 500);
        }
        $newId = (int)$ins->insert_id;
        $ins->close();

        $activationToken = bin2hex(random_bytes(32));
        $activationHash = hash('sha256', $activationToken);
        $tokenStmt = $conn->prepare('INSERT INTO account_verification_tokens (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 24 HOUR))');
        $tokenStmt->bind_param('is', $newId, $activationHash);
        if (!$tokenStmt->execute()) sendJson(false, 'Gagal membuat token aktivasi.', null, 500);
        $tokenStmt->close();
        $frontendUrl = rtrim(getenv('SPK_FRONTEND_URL') ?: 'http://localhost:5173', '/');
        $activationUrl = $frontendUrl . '/verify-email?token=' . rawurlencode($activationToken);
        $sent = sendAppEmail($email, 'Verifikasi akun SPK Smartphone', "Aktifkan akun Anda dalam 24 jam melalui tautan berikut:\r\n\r\n{$activationUrl}\r\n");
        if (!$sent) {
            $conn->query('DELETE FROM users WHERE id = ?', [$newId]);
            error_log('SPK account verification mail delivery failed. Check XAMPP SMTP/sendmail configuration.');
            sendJson(false, 'Email aktivasi gagal dikirim. Periksa konfigurasi SMTP/sendmail lalu coba lagi.', null, 503);
        }

        sendJson(true, 'Registrasi berhasil. Periksa email Anda dan klik tautan aktivasi yang berlaku 24 jam sebelum login.', [
            'id' => $newId,
            'nama' => $nama,
            'email' => $email,
            'role' => 'pengguna'
        ], 201);
        break;

    case 'forgot':
        $email = trim((string)($body['email'] ?? ''));

        // Kirim link reset tanpa membocorkan apakah email terdaftar.
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            sendJson(false, 'Masukkan alamat email yang valid.', null, 400);
        }
        if (getenv('SPK_MAIL_ENABLED') !== '1') {
            sendJson(false, 'Layanan email reset belum dikonfigurasi. Aktifkan SPK_MAIL_ENABLED dan SMTP/sendmail XAMPP.', null, 503);
        }
        $stmt = $conn->prepare("SELECT id, status_aktif FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $account = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($account && (int)$account['status_aktif'] === 1) {
            $uid = (int)$account['id'];
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);
            $conn->query('UPDATE password_reset_tokens SET used_at = NOW() WHERE user_id = ?', [$uid]);
            $ins = $conn->prepare('INSERT INTO password_reset_tokens (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))');
            $ins->bind_param('is', $uid, $tokenHash);
            $ins->execute();
            $ins->close();
            $frontendUrl = rtrim(getenv('SPK_FRONTEND_URL') ?: 'http://localhost:5173', '/');
            $resetUrl = $frontendUrl . '/forgot-password?token=' . rawurlencode($token);
            $subject = 'Tautan reset password SPK Smartphone';
            $message = "Gunakan tautan berikut untuk mengganti password. Tautan berlaku 30 menit dan hanya dapat digunakan sekali:\r\n\r\n{$resetUrl}\r\n";
            $sent = sendAppEmail($email, $subject, $message);
            if (!$sent) {
                $conn->query('DELETE FROM password_reset_tokens WHERE user_id = ? AND token_hash = ?', [$uid, $tokenHash]);
                error_log('SPK password reset mail delivery failed. Check XAMPP SMTP/sendmail configuration.');
            }
        }
        sendJson(true, 'Jika email terdaftar, tautan reset akan dikirim dan berlaku selama 30 menit.');
        break;

    case 'reset':
        $token = trim((string)($body['token'] ?? ''));
        $passwordBaru = (string)($body['password_baru'] ?? '');
        if ($token === '' || strlen($passwordBaru) < 8) {
            sendJson(false, 'Token reset dan password minimal 8 karakter wajib diisi.', null, 400);
        }
        $tokenHash = hash('sha256', $token);
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare('SELECT id, user_id FROM password_reset_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1 FOR UPDATE');
            $stmt->bind_param('s', $tokenHash);
            $stmt->execute();
            $reset = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$reset) {
                $conn->rollback();
                sendJson(false, 'Tautan reset tidak valid atau sudah kedaluwarsa. Minta tautan baru.', null, 410);
            }
            $uid = (int)$reset['user_id'];
            $hash = password_hash($passwordBaru, PASSWORD_BCRYPT);
            $upd = $conn->prepare('UPDATE users SET password = ?, api_token = NULL WHERE id = ?');
            $upd->bind_param('si', $hash, $uid);
            $upd->execute();
            $upd->close();
            $mark = $conn->prepare('UPDATE password_reset_tokens SET used_at = NOW() WHERE id = ? AND used_at IS NULL');
            $resetId = (int)$reset['id'];
            $mark->bind_param('i', $resetId);
            $mark->execute();
            if ($mark->affected_rows !== 1) {
                throw new RuntimeException('Token reset sudah digunakan.');
            }
            $mark->close();
            $conn->commit();
        } catch (Throwable $e) {
            $conn->rollback();
            sendJson(false, 'Gagal memperbarui password.', null, 500);
        }
        sendJson(true, 'Password berhasil diperbarui. Silakan login dengan password baru.');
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
            if (strlen($passwordBaru) < 8) {
                sendJson(false, 'Password baru minimal 8 karakter.', null, 400);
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
