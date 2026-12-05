<?php
/**
 * Helper Autentikasi Token & Otorisasi Peran (RBAC)
 * Memeriksa header "Authorization: Bearer <api_token>" terhadap tabel users.
 */

function extractBearerToken(): ?string {
    $headers = function_exists('apache_request_headers') ? apache_request_headers() : [];
    $authHeader = $headers['Authorization']
        ?? $headers['authorization']
        ?? $_SERVER['HTTP_AUTHORIZATION']
        ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
        ?? '';

    if (preg_match('/Bearer\s+(\S+)/i', $authHeader, $matches)) {
        return trim($matches[1]);
    }

    // Fallback opsional melalui query string khusus untuk tautan unduhan file CSV
    if (!empty($_GET['token']) && is_string($_GET['token'])) {
        return trim($_GET['token']);
    }

    return null;
}

/**
 * Validasi pengguna yang sedang login.
 * Mengembalikan array data user atau menghentikan eksekusi dengan HTTP 401/403.
 */
function getAuthUser(PdoCompatConnection $conn): array {
    $token = extractBearerToken();
    if (!$token) {
        sendJson(false, 'Sesi tidak valid. Silakan login kembali.', null, 401);
    }

    $stmt = $conn->prepare("SELECT id, nama, email, role, status_aktif FROM users WHERE api_token = ? LIMIT 1");
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $res = $stmt->get_result();

    if (!$res || $res->num_rows === 0) {
        sendJson(false, 'Token tidak ditemukan atau sesi telah berakhir.', null, 401);
    }

    $user = $res->fetch_assoc();
    $stmt->close();

    if ((int)$user['status_aktif'] !== 1) {
        sendJson(false, 'Akun Anda sedang dinonaktifkan oleh Admin.', null, 403);
    }

    $user['id'] = (int)$user['id'];
    $user['status_aktif'] = (int)$user['status_aktif'];
    return $user;
}

/**
 * Membatasi akses endpoint khusus untuk peran Admin (HTTP 403 jika bukan Admin).
 */
function requireAdmin(PdoCompatConnection $conn): array {
    $user = getAuthUser($conn);
    if ($user['role'] !== 'admin') {
        sendJson(false, 'Akses ditolak (403 Forbidden). Halaman/aksi ini khusus untuk Admin.', null, 403);
    }
    return $user;
}

/**
 * Membatasi akses endpoint khusus untuk peran Pengguna biasa.
 */
function requirePengguna(PdoCompatConnection $conn): array {
    $user = getAuthUser($conn);
    if ($user['role'] !== 'pengguna') {
        sendJson(false, 'Akses ditolak (403 Forbidden). Aksi ini khusus untuk akun Pengguna.', null, 403);
    }
    return $user;
}
