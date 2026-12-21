<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/schema_guard.php';

class SiteSettingsDAL {
    private $conn;
    private static $cache = null;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        if ($this->conn === null) {
            throw new Exception("Database connection failed.");
        }
    }

    private function ensureLoaded() {
        if (self::$cache === null) {
            $cached = ezymart_cache_get('site_settings_all', 120);
            if (is_array($cached)) {
                self::$cache = $cached;
                return;
            }
            self::$cache = [];
            try {
                $stmt = $this->conn->query("SELECT setting_key, value FROM site_settings");
                if ($stmt) {
                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        self::$cache[$row['setting_key']] = $row['value'];
                    }
                    ezymart_cache_set('site_settings_all', self::$cache);
                }
            } catch (Throwable $t) {}
        }
    }

    public function get($key, $default = '') {
        $this->ensureLoaded();
        return array_key_exists($key, self::$cache) ? (self::$cache[$key] ?? $default) : $default;
    }

    public function set($key, $value) {
        $this->ensureLoaded();
        self::$cache[$key] = $value;
        ezymart_cache_delete('site_settings_all');
        $stmt = $this->conn->prepare("INSERT INTO site_settings (setting_key, value) VALUES (:key, :value) ON DUPLICATE KEY UPDATE value = :value2");
        return $stmt->execute([':key' => $key, ':value' => $value, ':value2' => $value]);
    }

    public function getAll() {
        $this->ensureLoaded();
        return self::$cache;
    }

    public static function clearCache() {
        self::$cache = null;
        ezymart_cache_delete('site_settings_all');
    }
}
