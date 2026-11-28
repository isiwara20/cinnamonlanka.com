<?php
/**
 * Data Access Layer - Admin (SRS 15.2 & 15.3 & 2FA)
 * Handles database operations for admin users, roles, permissions, and 2FA
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/admin_auth.php';

class AdminDAL {
    private $conn;
    private $table = "admins";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        if ($this->conn === null) {
            throw new Exception("Database connection failed.");
        }
        $this->ensureSchema();
    }

    /**
     * Ensure database columns for 15.2 and 2FA exist
     */
    public function ensureSchema(): void {
        static $ensured = false;
        if ($ensured) {
            return;
        }

        try {
            $stmt = $this->conn->query("DESCRIBE " . $this->table);
            $fields = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $fields[] = $row['Field'];
            }

            if (!in_array('is_active', $fields, true)) {
                $this->conn->exec("ALTER TABLE {$this->table} ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER role");
            }
            if (!in_array('two_factor_enabled', $fields, true)) {
                $this->conn->exec("ALTER TABLE {$this->table} ADD COLUMN two_factor_enabled TINYINT(1) NOT NULL DEFAULT 0 AFTER is_active");
            }
            if (!in_array('two_factor_code', $fields, true)) {
                $this->conn->exec("ALTER TABLE {$this->table} ADD COLUMN two_factor_code VARCHAR(10) NULL DEFAULT NULL AFTER two_factor_enabled");
            }
            if (!in_array('two_factor_expires_at', $fields, true)) {
                $this->conn->exec("ALTER TABLE {$this->table} ADD COLUMN two_factor_expires_at DATETIME NULL DEFAULT NULL AFTER two_factor_code");
            }

            $this->conn->exec("CREATE TABLE IF NOT EXISTS admin_role_permissions (
                id INT AUTO_INCREMENT PRIMARY KEY,
                role VARCHAR(50) NOT NULL UNIQUE,
                permissions LONGTEXT NOT NULL,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $ensured = true;
        } catch (Throwable $e) {
            // Fail gracefully if schema cannot be inspected or altered
        }
    }

    /**
     * Find admin by email
     */
    public function findByEmail($email) {
        $query = "SELECT * FROM " . $this->table . " WHERE email = :email LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $query = "SELECT id, name, email, role, is_active, two_factor_enabled, created_at, updated_at FROM " . $this->table . " WHERE id = :id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getByIdWithPassword($id) {
        $query = "SELECT id, name, email, password, role, is_active, two_factor_enabled, two_factor_code, two_factor_expires_at, created_at FROM " . $this->table . " WHERE id = :id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Get all admins
     */
    public function getAll() {
        $stmt = $this->conn->prepare("SELECT id, name, email, role, is_active, two_factor_enabled, created_at, updated_at FROM " . $this->table . " ORDER BY created_at DESC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Create a new administrator
     */
    public function create($name, $email, $password, $role = 'super_admin', $isActive = 1, $twoFactor = 0) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->conn->prepare("INSERT INTO " . $this->table . " (name, email, password, role, is_active, two_factor_enabled) VALUES (:name, :email, :password, :role, :is_active, :two_factor_enabled)");
        return $stmt->execute([
            ':name' => $name,
            ':email' => $email,
            ':password' => $hashedPassword,
            ':role' => $role,
            ':is_active' => (int)$isActive,
            ':two_factor_enabled' => (int)$twoFactor
        ]);
    }

    /**
     * Update administrator details (SRS 15.2)
     */
    public function update($id, $name, $email, $role, $isActive, $twoFactor) {
        $stmt = $this->conn->prepare("UPDATE " . $this->table . " SET name = :name, email = :email, role = :role, is_active = :is_active, two_factor_enabled = :two_factor_enabled WHERE id = :id");
        return $stmt->execute([
            ':name' => $name,
            ':email' => $email,
            ':role' => $role,
            ':is_active' => (int)$isActive,
            ':two_factor_enabled' => (int)$twoFactor,
            ':id' => $id
        ]);
    }

    /**
     * Activate or Deactivate administrator account (SRS 15.2)
     */
    public function updateStatus($id, $isActive) {
        $stmt = $this->conn->prepare("UPDATE " . $this->table . " SET is_active = :is_active WHERE id = :id");
        return $stmt->execute([
            ':is_active' => (int)$isActive,
            ':id' => $id
        ]);
    }

    /**
     * Assign role (SRS 15.2 & 15.3)
     */
    public function updateRole($id, $role) {
        $stmt = $this->conn->prepare("UPDATE " . $this->table . " SET role = :role WHERE id = :id");
        return $stmt->execute([':role' => $role, ':id' => $id]);
    }

    /**
     * Update 2FA status for an administrator
     */
    public function updateTwoFactor($id, $enabled) {
        $stmt = $this->conn->prepare("UPDATE " . $this->table . " SET two_factor_enabled = :two_factor_enabled WHERE id = :id");
        return $stmt->execute([
            ':two_factor_enabled' => (int)$enabled,
            ':id' => $id
        ]);
    }

    /**
     * Set 2FA OTP code with expiration
     */
    public function setTwoFactorCode($id, $code, $ttlMinutes = 10): bool {
        $stmt = $this->conn->prepare("UPDATE " . $this->table . " SET two_factor_code = :code, two_factor_expires_at = DATE_ADD(NOW(), INTERVAL :ttl MINUTE) WHERE id = :id");
        return $stmt->execute([
            ':code' => $code,
            ':ttl' => (int)$ttlMinutes,
            ':id' => $id
        ]);
    }

    /**
     * Verify 2FA OTP code
     */
    public function verifyTwoFactorCode($id, $code): bool {
        $cleanCode = trim((string)$code);
        if (strlen($cleanCode) !== 6 || !ctype_digit($cleanCode)) {
            return false;
        }

        $stmt = $this->conn->prepare("SELECT id, two_factor_code, two_factor_expires_at FROM " . $this->table . " WHERE id = :id AND two_factor_code = :code AND two_factor_expires_at >= NOW() LIMIT 1");
        $stmt->execute([
            ':id' => $id,
            ':code' => $cleanCode
        ]);
        return (bool)$stmt->fetch();
    }

    /**
     * Clear 2FA OTP code upon successful login
     */
    public function clearTwoFactorCode($id): bool {
        $stmt = $this->conn->prepare("UPDATE " . $this->table . " SET two_factor_code = NULL, two_factor_expires_at = NULL WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Reset / Update admin password (SRS 15.2)
     */
    public function updatePassword($id, $newPassword) {
        $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $this->conn->prepare("UPDATE " . $this->table . " SET password = :password WHERE id = :id");
        return $stmt->execute([':password' => $hashed, ':id' => $id]);
    }

    /**
     * Update admin profile name and email
     */
    public function updateProfile($id, $name, $email) {
        $stmt = $this->conn->prepare("UPDATE " . $this->table . " SET name = :name, email = :email WHERE id = :id");
        return $stmt->execute([':name' => $name, ':email' => $email, ':id' => $id]);
    }

    /**
     * Delete admin by ID
     */
    public function delete($id) {
        $stmt = $this->conn->prepare("DELETE FROM " . $this->table . " WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Get admin count
     */
    public function getCount() {
        $stmt = $this->conn->prepare("SELECT COUNT(*) as cnt FROM " . $this->table);
        $stmt->execute();
        $row = $stmt->fetch();
        return (int)($row['cnt'] ?? 0);
    }

    /**
     * Get active admin count
     */
    public function getActiveCount() {
        $stmt = $this->conn->prepare("SELECT COUNT(*) as cnt FROM " . $this->table . " WHERE is_active = 1");
        $stmt->execute();
        $row = $stmt->fetch();
        return (int)($row['cnt'] ?? 0);
    }

    /**
     * Check if global 2FA is required for all administrators
     */
    public function isGlobal2FAEnabled(): bool {
        try {
            if (!class_exists('SiteSettingsDAL', false)) {
                require_once __DIR__ . '/SiteSettingsDAL.php';
            }
            $settingsDAL = new SiteSettingsDAL();
            return (bool)($settingsDAL->get('admin_require_2fa_global') === '1');
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     * Toggle global 2FA requirement
     */
    public function setGlobal2FAEnabled(bool $enabled): bool {
        try {
            if (!class_exists('SiteSettingsDAL', false)) {
                require_once __DIR__ . '/SiteSettingsDAL.php';
            }
            $settingsDAL = new SiteSettingsDAL();
            return $settingsDAL->set('admin_require_2fa_global', $enabled ? '1' : '0');
        } catch (Throwable $e) {
            return false;
        }
    }
}
