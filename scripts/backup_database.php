<?php
declare(strict_types=1);

if ($argc !== 2) {
    fwrite(STDERR, "Usage: php scripts/backup_database.php backup/sebelum_import_YYYYMMDD_HHMM.sql\n");
    exit(2);
}

require __DIR__ . '/../backend/config/koneksi.php';
$path = $argv[1];
$directory = dirname($path);
if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) throw new RuntimeException('Folder backup tidak dapat dibuat.');
if (file_exists($path)) throw new RuntimeException('Path backup sudah ada; pilih nama file baru agar tidak tertimpa.');
$dump = getenv('SPK_MYSQLDUMP') ?: 'C:/xampp/mysql/bin/mysqldump.exe';
if (!is_file($dump)) throw new RuntimeException('mysqldump tidak ditemukan: ' . $dump);
$database = (string)$pdo->query('SELECT DATABASE()')->fetchColumn();
$host = getenv('SPK_DB_HOST') ?: 'localhost';
$port = getenv('SPK_DB_PORT') ?: '3306';
$user = getenv('SPK_DB_USER') ?: 'root';
$password = getenv('SPK_DB_PASS') ?: '';
$command = escapeshellarg($dump) . ' --host=' . escapeshellarg($host) . ' --port=' . escapeshellarg($port)
    . ' --user=' . escapeshellarg($user) . ' --default-character-set=utf8mb4 --single-transaction --quick --lock-tables=false';
$command .= $password === '' ? ' --password=' : '';
if ($password !== '') putenv('MYSQL_PWD=' . $password);
$command .= ' ' . escapeshellarg($database);
$process = proc_open($command, [0=>['pipe','r'],1=>['file',$path,'w'],2=>['pipe','w']], $pipes);
if (!is_resource($process)) throw new RuntimeException('Gagal menjalankan mysqldump.');
fclose($pipes[0]);
$error = stream_get_contents($pipes[2]); fclose($pipes[2]);
$status = proc_close($process);
if ($password !== '') putenv('MYSQL_PWD');
if ($status !== 0 || !is_file($path) || filesize($path) < 100) {
    if (is_file($path)) unlink($path);
    throw new RuntimeException('Backup SQL gagal: ' . trim((string)$error));
}
echo "Backup berhasil: {$path}\nDatabase: {$database}\nUkuran: " . filesize($path) . " bytes\n";
