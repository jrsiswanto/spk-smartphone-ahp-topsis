<?php
/**
 * Koneksi PDO MySQL dan adaptor kompatibilitas untuk endpoint yang sudah ada.
 * Semua statement prepared dijalankan oleh PDO; adaptor menjaga kontrak endpoint lama.
 */

final class PdoCompatResult {
    private array $rows;
    public int $num_rows;
    private int $position = 0;

    public function __construct(array $rows = []) {
        $this->rows = $rows;
        $this->num_rows = count($rows);
    }

    public function fetch_assoc(): ?array {
        return $this->rows[$this->position++] ?? null;
    }
}

final class PdoCompatStatement {
    private PDOStatement $statement;
    private array $bound = [];
    public string $error = '';
    public int $insert_id = 0;
    public int $affected_rows = 0;

    public function __construct(private PdoCompatConnection $connection, string $sql) {
        $this->statement = $connection->pdo->prepare($sql);
    }

    public function bind_param(string $types, &...$values): bool {
        $this->bound = [];
        foreach ($values as $index => &$value) {
            $this->bound[$index] = &$value;
        }
        unset($value);
        return true;
    }

    public function execute(?array $params = null): bool {
        try {
            if ($params === null) {
                $values = [];
                foreach ($this->bound as &$value) {
                    $values[] = $value;
                }
                unset($value);
            } else {
                $values = $params;
            }
            $ok = $this->statement->execute($values);
            $this->insert_id = (int)$this->connection->pdo->lastInsertId();
            $this->affected_rows = $this->statement->rowCount();
            $this->error = '';
            return $ok;
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
            $this->connection->error = $this->error;
            return false;
        }
    }

    public function get_result(): PdoCompatResult {
        try {
            return new PdoCompatResult($this->statement->fetchAll(PDO::FETCH_ASSOC));
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
            return new PdoCompatResult();
        }
    }

    public function close(): void {
        $this->statement->closeCursor();
    }
}

final class PdoCompatConnection {
    public string $error = '';
    public int $insert_id = 0;

    public function __construct(public PDO $pdo) {}

    public function prepare(string $sql): PdoCompatStatement {
        return new PdoCompatStatement($this, $sql);
    }

    public function query(string $sql, array $params = []) {
        try {
            $statement = $this->pdo->prepare($sql);
            $statement->execute($params);
            $this->insert_id = (int)$this->pdo->lastInsertId();
            $this->error = '';
            return $statement->columnCount() > 0
                ? new PdoCompatResult($statement->fetchAll(PDO::FETCH_ASSOC))
                : true;
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
            return false;
        }
    }

    public function set_charset(string $charset): bool {
        return $charset === 'utf8mb4';
    }

    public function begin_transaction(): bool { return $this->pdo->beginTransaction(); }
    public function commit(): bool { return $this->pdo->commit(); }
    public function rollback(): bool { return $this->pdo->rollBack(); }
}

$DB_HOST = getenv('SPK_DB_HOST') ?: 'localhost';
$DB_PORT = getenv('SPK_DB_PORT') ?: '3306';
$DB_USER = getenv('SPK_DB_USER') ?: 'root';
$DB_PASS = getenv('SPK_DB_PASS') ?: '';
$DB_NAME = getenv('SPK_DB_NAME') ?: 'db_spk_smartphone';

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};port={$DB_PORT};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    $conn = new PdoCompatConnection($pdo);
} catch (PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['success' => false, 'message' => 'Koneksi database gagal: ' . $e->getMessage(), 'data' => null], JSON_UNESCAPED_UNICODE);
    exit();
}

function sendJson(bool $success, string $message, $data = null, int $statusCode = 200): void {
    http_response_code($statusCode);
    echo json_encode(['success' => $success, 'message' => $message, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit();
}

function getJsonBody(): array {
    $raw = file_get_contents('php://input');
    $decoded = $raw ? json_decode($raw, true) : [];
    return is_array($decoded) ? $decoded : [];
}
