<?php
/**
 * Database Configuration
 * Handles MySQL connection via PDO
 */

class Database {
    private $host = "127.0.0.1";
    private $port = "3306";
    private $db_name = "cinnamon_db";
    private $username = "root";
    private $password = "";
    private $conn;
    private static $instance = null;
    private static $connectionFailed = false;
    private $connectTimeout = 3;

    /**
     * Get singleton database connection (reuses connection per request)
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance->getConnection();
    }

    public function getConnection() {
        if ($this->conn !== null) {
            return $this->conn;
        }
        if (self::$connectionFailed) {
            return null;
        }

        $pdoOptions = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => $this->connectTimeout,
        ];
        if (defined('PDO::MYSQL_ATTR_CONNECT_TIMEOUT')) {
            $pdoOptions[PDO::MYSQL_ATTR_CONNECT_TIMEOUT] = $this->connectTimeout;
        }

        // 1) Try configured database first.
        $this->conn = $this->connectToDatabase($this->db_name, $pdoOptions);
        if ($this->conn !== null) {
            return $this->conn;
        }

        // 2) If target DB does not exist yet, try to create it and reconnect.
        if ($this->ensureDatabaseExists($this->db_name, $pdoOptions)) {
            $this->conn = $this->connectToDatabase($this->db_name, $pdoOptions);
            if ($this->conn !== null) {
                return $this->conn;
            }
        }

        self::$connectionFailed = true;
        return null;
    }

    private function connectToDatabase(string $databaseName, array $pdoOptions = []) {
        if ($pdoOptions === []) {
            $pdoOptions = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT => $this->connectTimeout,
            ];
            if (defined('PDO::MYSQL_ATTR_CONNECT_TIMEOUT')) {
                $pdoOptions[PDO::MYSQL_ATTR_CONNECT_TIMEOUT] = $this->connectTimeout;
            }
        }
        try {
            return new PDO(
                "mysql:host=" . $this->host . ";port=" . $this->port . ";dbname=" . $databaseName . ";charset=utf8mb4",
                $this->username,
                $this->password,
                $pdoOptions
            );
        } catch (PDOException $exception) {
            error_log("Connection error for DB '" . $databaseName . "': " . $exception->getMessage());
            return null;
        }
    }

    private function ensureDatabaseExists(string $databaseName, array $pdoOptions = []): bool
    {
        if ($pdoOptions === []) {
            $pdoOptions = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT => $this->connectTimeout,
            ];
            if (defined('PDO::MYSQL_ATTR_CONNECT_TIMEOUT')) {
                $pdoOptions[PDO::MYSQL_ATTR_CONNECT_TIMEOUT] = $this->connectTimeout;
            }
        }
        try {
            $serverConn = new PDO(
                "mysql:host=" . $this->host . ";port=" . $this->port . ";charset=utf8mb4",
                $this->username,
                $this->password,
                $pdoOptions
            );
            $safeDb = str_replace("`", "``", $databaseName);
            $serverConn->exec("CREATE DATABASE IF NOT EXISTS `{$safeDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            return true;
        } catch (PDOException $exception) {
            error_log("Database create error for '" . $databaseName . "': " . $exception->getMessage());
            return false;
        }
    }
}
