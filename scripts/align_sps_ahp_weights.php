<?php
declare(strict_types=1);

/** Apply the workbook's AHP pairwise matrix to one explicitly named user. */
require __DIR__ . '/../backend/config/koneksi.php';
require __DIR__ . '/../backend/helpers/ahp_math.php';

$email = '';
$apply = false;
foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--email=')) $email = trim(substr($arg, 8));
    if ($arg === '--apply') $apply = true;
}
if ($email === '') {
    fwrite(STDERR, "Gunakan --email=akun_pengguna --apply agar akun yang diubah eksplisit.\n");
    exit(2);
}

$pdo = $conn->pdo;
$userStmt = $pdo->prepare("SELECT id, email, role FROM users WHERE email = ? LIMIT 1");
$userStmt->execute([$email]);
$user = $userStmt->fetch(PDO::FETCH_ASSOC);
if (!$user || $user['role'] !== 'pengguna') {
    fwrite(STDERR, "Akun pengguna tidak ditemukan.\n");
    exit(1);
}
$criteria = $pdo->query("SELECT id, kode FROM kriteria WHERE status_aktif = 1 ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
if (array_column($criteria, 'kode') !== ['C1', 'C2', 'C3', 'C4', 'C5', 'C6']) {
    fwrite(STDERR, "Kriteria aktif harus C1 sampai C6 untuk memakai bobot workbook.\n");
    exit(1);
}

$matrix = [
    [1, 2, 2, 3, 1, 6],
    [1/2, 1, 1, 1, 1/2, 3],
    [1/2, 1, 1, 2, 1, 4],
    [1/3, 1, 1/2, 1, 1/2, 2],
    [1, 2, 1, 2, 1, 5],
    [1/6, 1/3, 1/4, 1/2, 1/5, 1],
];
$result = hitungAHP($matrix);
if (!$result['konsisten']) {
    fwrite(STDERR, "Matriks SPS tidak lolos CR <= 0.10.\n");
    exit(1);
}
if (!$apply) {
    echo json_encode([
        'user' => $user['email'],
        'weights' => array_map(static fn($criterion, $i) => ['kode' => $criterion['kode'], 'bobot' => $result['bobot'][$i]], $criteria, array_keys($criteria)),
        'cr' => $result['cr'],
        'action' => 'dry-run: tambahkan --apply untuk menyimpan',
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
    exit(0);
}

$pdo->beginTransaction();
try {
    $activeIds = array_map(static fn(array $criterion): int => (int)$criterion['id'], $criteria);
    $placeholders = implode(',', array_fill(0, count($activeIds), '?'));
    $deletePairs = $pdo->prepare("DELETE FROM ahp_perbandingan WHERE user_id = ? AND kriteria_i IN ({$placeholders}) AND kriteria_j IN ({$placeholders})");
    $deletePairs->execute(array_merge([(int)$user['id']], $activeIds, $activeIds));
    $insertPair = $pdo->prepare("INSERT INTO ahp_perbandingan (user_id, kriteria_i, kriteria_j, nilai) VALUES (?, ?, ?, ?)");
    foreach ($criteria as $i => $rowI) {
        foreach ($criteria as $j => $rowJ) {
            $insertPair->execute([(int)$user['id'], (int)$rowI['id'], (int)$rowJ['id'], $result['matriks'][$i][$j]]);
        }
    }

    $deleteWeights = $pdo->prepare("DELETE FROM ahp_bobot WHERE user_id = ? AND kriteria_id IN ({$placeholders})");
    $deleteWeights->execute(array_merge([(int)$user['id']], $activeIds));
    $insertWeight = $pdo->prepare("INSERT INTO ahp_bobot (user_id, kriteria_id, bobot, lambda_max, ci, cr, status) VALUES (?, ?, ?, ?, ?, ?, 'konsisten')");
    foreach ($criteria as $i => $criterion) {
        $insertWeight->execute([
            (int)$user['id'], (int)$criterion['id'], $result['bobot'][$i],
            $result['lambda_max'], $result['ci'], $result['cr'],
        ]);
    }
    $pdo->commit();
    echo json_encode([
        'user' => $user['email'],
        'comparisons_saved' => 36,
        'weights_saved' => count($criteria),
        'weights' => array_map(static fn($criterion, $i) => ['kode' => $criterion['kode'], 'bobot' => $result['bobot'][$i]], $criteria, array_keys($criteria)),
        'cr' => $result['cr'],
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, 'Penyelarasan bobot dibatalkan: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
