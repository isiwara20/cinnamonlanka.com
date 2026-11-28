<?php
/**
 * One-time repair for chat tables missing AUTO_INCREMENT / PRIMARY KEY.
 * Open once in browser: /database/repair_chat.php
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';

function repairChatTable(PDO $conn, string $table): array
{
    $log = [];

    $column = $conn->query("SHOW COLUMNS FROM `{$table}` LIKE 'id'")->fetch(PDO::FETCH_ASSOC);
    if (!$column) {
        throw new RuntimeException("Missing id column on {$table}");
    }

    $extra = strtolower((string)($column['Extra'] ?? ''));
    if (str_contains($extra, 'auto_increment')) {
        $log[] = "{$table}: already has AUTO_INCREMENT";
        return $log;
    }

    $hasRepairCol = (bool)$conn->query("SHOW COLUMNS FROM `{$table}` LIKE '_repair_id'")->fetch(PDO::FETCH_ASSOC);
    if (!$hasRepairCol) {
        $conn->exec("ALTER TABLE `{$table}` ADD COLUMN `_repair_id` INT NULL");
        $log[] = "{$table}: added _repair_id";
    }

    $conn->exec("SET @chat_seq := 0");
    $conn->exec("UPDATE `{$table}` SET `_repair_id` = (@chat_seq := @chat_seq + 1) ORDER BY created_at ASC, id ASC");
    $log[] = "{$table}: assigned sequential _repair_id values";

    $hasPrimary = (bool)$conn->query("SHOW INDEX FROM `{$table}` WHERE Key_name = 'PRIMARY'")->fetch(PDO::FETCH_ASSOC);
    if ($hasPrimary) {
        $conn->exec("ALTER TABLE `{$table}` DROP PRIMARY KEY");
        $log[] = "{$table}: dropped old primary key";
    }

    $conn->exec("ALTER TABLE `{$table}` DROP COLUMN `id`");
    $conn->exec("ALTER TABLE `{$table}` CHANGE COLUMN `_repair_id` `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST");
    $log[] = "{$table}: rebuilt id as AUTO_INCREMENT PRIMARY KEY";

    return $log;
}

$result = ['ok' => false, 'steps' => [], 'error' => null];

try {
    $db = new Database();
    $conn = $db->getConnection();
    if ($conn === null) {
        throw new RuntimeException('Database connection failed');
    }

    $conn->exec('SET SESSION wait_timeout = 600');
    $result['steps'] = array_merge(
        repairChatTable($conn, 'chat_conversations'),
        repairChatTable($conn, 'chat_messages')
    );

    $conn->exec("ALTER TABLE chat_messages MODIFY COLUMN message_type ENUM('text','products','quick_replies','categories') DEFAULT 'text'");
    $result['steps'][] = 'chat_messages: added categories message_type';

    $convId = (int)$conn->query('SELECT COALESCE(MAX(id), 0) + 1 FROM chat_conversations')->fetchColumn();
    $stmt = $conn->prepare("INSERT INTO chat_conversations (id, user_id, guest_name, guest_email, status) VALUES (?, NULL, NULL, NULL, 'bot')");
    $stmt->execute([$convId]);

    $msgId = (int)$conn->query('SELECT COALESCE(MAX(id), 0) + 1 FROM chat_messages')->fetchColumn();
    $stmt = $conn->prepare("INSERT INTO chat_messages (id, conversation_id, sender, message, message_type) VALUES (?, ?, 'bot', 'Chat repair test message', 'text')");
    $stmt->execute([$msgId, $convId]);

    $result['test'] = ['conversation_id' => $convId, 'message_id' => $msgId];
    $result['ok'] = $convId > 0 && $msgId > 0;
} catch (Throwable $e) {
    $result['error'] = $e->getMessage();
}

echo json_encode($result, JSON_PRETTY_PRINT);
