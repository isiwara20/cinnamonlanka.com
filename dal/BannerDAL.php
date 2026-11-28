<?php
require_once __DIR__ . '/../config/database.php';

class BannerDAL {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        if ($this->conn === null) {
            throw new Exception("Database connection failed.");
        }

        $this->conn->exec("CREATE TABLE IF NOT EXISTS banners (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NULL,
            subtitle VARCHAR(500) NULL,
            image VARCHAR(255) NOT NULL,
            video_url VARCHAR(500) NULL,
            media_type ENUM('image','video') DEFAULT 'image',
            link VARCHAR(255) NULL,
            button_text VARCHAR(100) NULL DEFAULT 'Explore Now',
            sort_order INT DEFAULT 0,
            status ENUM('active','inactive') DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // Safely check and add video_url & media_type columns if they don't exist
        try {
            $cols = $this->conn->query("SHOW COLUMNS FROM banners LIKE 'video_url'")->fetchAll();
            if (empty($cols)) {
                $this->conn->exec("ALTER TABLE banners ADD COLUMN video_url VARCHAR(500) NULL AFTER image");
            }
        } catch (Throwable $t) {}

        try {
            $cols = $this->conn->query("SHOW COLUMNS FROM banners LIKE 'media_type'")->fetchAll();
            if (empty($cols)) {
                $this->conn->exec("ALTER TABLE banners ADD COLUMN media_type ENUM('image','video') DEFAULT 'image' AFTER video_url");
            }
        } catch (Throwable $t) {}

        try {
            $cols = $this->conn->query("SHOW COLUMNS FROM banners LIKE 'subtitle'")->fetchAll();
            if (empty($cols)) {
                $this->conn->exec("ALTER TABLE banners ADD COLUMN subtitle VARCHAR(500) NULL AFTER title");
            }
        } catch (Throwable $t) {}

        try {
            $cols = $this->conn->query("SHOW COLUMNS FROM banners LIKE 'button_text'")->fetchAll();
            if (empty($cols)) {
                $this->conn->exec("ALTER TABLE banners ADD COLUMN button_text VARCHAR(100) NULL DEFAULT 'Explore Now' AFTER link");
            }
        } catch (Throwable $t) {}
    }

    public function getActive() {
        $stmt = $this->conn->prepare("SELECT * FROM banners WHERE status = 'active' ORDER BY sort_order ASC, created_at DESC");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getAll() {
        $stmt = $this->conn->prepare("SELECT * FROM banners ORDER BY sort_order ASC, created_at DESC");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function create($title, $image, $link, $sortOrder, $videoUrl = null, $mediaType = 'image', $subtitle = null, $buttonText = 'Explore Now') {
        $stmt = $this->conn->prepare("INSERT INTO banners (title, subtitle, image, video_url, media_type, link, button_text, sort_order) VALUES (:title, :subtitle, :image, :video_url, :media_type, :link, :button_text, :sort_order)");
        return $stmt->execute([
            ':title' => $title,
            ':subtitle' => $subtitle,
            ':image' => $image,
            ':video_url' => $videoUrl,
            ':media_type' => $mediaType,
            ':link' => $link,
            ':button_text' => $buttonText ?: 'Explore Now',
            ':sort_order' => (int)$sortOrder
        ]);
    }

    public function updateMedia($id, $title, $image, $videoUrl, $mediaType, $link, $sortOrder, $subtitle = null, $buttonText = 'Explore Now') {
        $stmt = $this->conn->prepare("UPDATE banners SET title = :title, subtitle = :subtitle, image = :image, video_url = :video_url, media_type = :media_type, link = :link, button_text = :button_text, sort_order = :sort_order WHERE id = :id");
        return $stmt->execute([
            ':id' => (int)$id,
            ':title' => $title,
            ':subtitle' => $subtitle,
            ':image' => $image,
            ':video_url' => $videoUrl,
            ':media_type' => $mediaType,
            ':link' => $link,
            ':button_text' => $buttonText ?: 'Explore Now',
            ':sort_order' => (int)$sortOrder
        ]);
    }

    public function delete($id) {
        $stmt = $this->conn->prepare("SELECT image FROM banners WHERE id = :id");
        $stmt->execute([':id' => (int)$id]);
        $banner = $stmt->fetch();
        if ($banner && $banner['image']) {
            $path = __DIR__ . '/../' . $banner['image'];
            if (file_exists($path)) unlink($path);
        }
        $stmt = $this->conn->prepare("DELETE FROM banners WHERE id = :id");
        return $stmt->execute([':id' => (int)$id]);
    }

    public function updateStatus($id, $status) {
        $stmt = $this->conn->prepare("UPDATE banners SET status = :status WHERE id = :id");
        return $stmt->execute([':status' => $status, ':id' => (int)$id]);
    }
}
