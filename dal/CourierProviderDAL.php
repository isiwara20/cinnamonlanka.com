<?php
/**
 * Courier / Postal providers available to suppliers when uploading waybills.
 */
require_once __DIR__ . '/../config/database.php';

class CourierProviderDAL
{
    private $conn;
    private $table = 'courier_providers';

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
        if ($this->conn === null) {
            throw new Exception('Database connection failed.');
        }
        $this->ensureTable();
    }

    private function ensureTable(): void
    {
        $this->conn->exec("CREATE TABLE IF NOT EXISTS {$this->table} (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            code VARCHAR(80) NULL,
            sort_order INT DEFAULT 0,
            status ENUM('active', 'inactive') DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $count = (int)$this->conn->query("SELECT COUNT(*) FROM {$this->table}")->fetchColumn();
        if ($count === 0) {
            $defaults = [
                ['DHL Express', 'dhl', 1],
                ['FedEx', 'fedex', 2],
                ['Aramex', 'aramex', 3],
                ['Sri Lanka Post EMS', 'sl-post-ems', 4],
                ['UPS', 'ups', 5],
                ['Pronto / Domestic', 'pronto', 6],
                ['Certis Lanka', 'certis', 7],
                ['Other', 'other', 99],
            ];
            $stmt = $this->conn->prepare(
                "INSERT INTO {$this->table} (name, code, sort_order, status) VALUES (:name, :code, :sort, 'active')"
            );
            foreach ($defaults as $row) {
                $stmt->execute([':name' => $row[0], ':code' => $row[1], ':sort' => $row[2]]);
            }
        }
    }

    public function getAll(): array
    {
        $stmt = $this->conn->query("SELECT * FROM {$this->table} ORDER BY sort_order ASC, name ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getActive(): array
    {
        $stmt = $this->conn->query(
            "SELECT * FROM {$this->table} WHERE status = 'active' ORDER BY sort_order ASC, name ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function create(string $name, string $code, int $sortOrder, string $status = 'active'): bool
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO {$this->table} (name, code, sort_order, status) VALUES (:name, :code, :sort, :status)"
        );
        return $stmt->execute([
            ':name' => $name,
            ':code' => $code !== '' ? $code : null,
            ':sort' => $sortOrder,
            ':status' => $status === 'inactive' ? 'inactive' : 'active',
        ]);
    }

    public function update(int $id, string $name, string $code, int $sortOrder, string $status = 'active'): bool
    {
        $stmt = $this->conn->prepare(
            "UPDATE {$this->table}
             SET name = :name, code = :code, sort_order = :sort, status = :status
             WHERE id = :id"
        );
        return $stmt->execute([
            ':id' => $id,
            ':name' => $name,
            ':code' => $code !== '' ? $code : null,
            ':sort' => $sortOrder,
            ':status' => $status === 'inactive' ? 'inactive' : 'active',
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->conn->prepare("DELETE FROM {$this->table} WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}
