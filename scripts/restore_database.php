<?php
declare(strict_types=1);

if ($argc !== 2 || !is_file($argv[1]) || filesize($argv[1]) < 100) {
    fwrite(STDERR, "Usage: php scripts/restore_database.php backup/sebelum_import_YYYYMMDD_HHMM.sql\n");
    exit(2);
}
require __DIR__ . '/../backend/config/koneksi.php';
$mysql = getenv('SPK_MYSQL') ?: 'C:/xampp/mysql/bin/mysql.exe';
if (!is_file($mysql)) throw new RuntimeException('mysql.exe tidak ditemukan: ' . $mysql);
$database = (string)$pdo->query('SELECT DATABASE()')->fetchColumn();
$host = getenv('SPK_DB_HOST') ?: 'localhost';
$port = getenv('SPK_DB_PORT') ?: '3306';
$user = getenv('SPK_DB_USER') ?: 'root';
$password = getenv('SPK_DB_PASS') ?: '';
$command = escapeshellarg($mysql) . ' --host=' . escapeshellarg($host) . ' --port=' . escapeshellarg($port) . ' --user=' . escapeshellarg($user) . ' ' . escapeshellarg($database);
if ($password === '') $command .= ' --password=';
else putenv('MYSQL_PWD=' . $password);
$process = proc_open($command, [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']], $pipes);
if (!is_resource($process)) throw new RuntimeException('Gagal memulai proses restore MySQL.');
$input = fopen($argv[1], 'rb');
while (!feof($input)) {
    $chunk = fread($input, 65536);
    if ($chunk === false || fwrite($pipes[0], $chunk) === false) break;
}
fclose($input); fclose($pipes[0]);
$stdout = stream_get_contents($pipes[1]); fclose($pipes[1]);
$stderr = stream_get_contents($pipes[2]); fclose($pipes[2]);
$status = proc_close($process);
if ($password !== '') putenv('MYSQL_PWD');
if ($status !== 0) throw new RuntimeException('Restore gagal: ' . trim((string)$stderr . ' ' . (string)$stdout));
echo "Restore berhasil dari {$argv[1]} ke {$database}.\n";
