<?php
/**
 * Migrate all data from eazymart_db (or ezymart_db) into etrending_db.
 *
 * Run once in browser: http://localhost/database/migrate_from_eazymart.php
 * DELETE this file after migration completes.
 */

require_once __DIR__ . '/../config/database.php';

$sourceDatabases = ['eazymart_db', 'ezymart_db'];
$targetDatabase = 'etrending_db';

header('Content-Type: text/html; charset=utf-8');
echo '<!DOCTYPE html><html><head><title>Database Migration</title>';
echo '<style>body{font-family:Arial,sans-serif;max-width:800px;margin:40px auto;padding:0 20px;} .ok{color:green;} .warn{color:#b45309;} .err{color:red;} code{background:#f4f4f4;padding:2px 6px;border-radius:4px;}</style>';
echo '</head><body><h1>ETRENDING.LK — Database Migration</h1>';

try {
    $db = new Database();
    $ref = new ReflectionClass($db);
    $host = $ref->getProperty('host'); $host->setAccessible(true);
    $port = $ref->getProperty('port'); $port->setAccessible(true);
    $user = $ref->getProperty('username'); $user->setAccessible(true);
    $pass = $ref->getProperty('password'); $pass->setAccessible(true);

    $dsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $host->getValue($db), $port->getValue($db));
    $pdo = new PDO($dsn, $user->getValue($db), $pass->getValue($db), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $sourceDb = null;
    foreach ($sourceDatabases as $candidate) {
        $stmt = $pdo->query("SHOW DATABASES LIKE " . $pdo->quote($candidate));
        if ($stmt->fetch()) {
            $sourceDb = $candidate;
            break;
        }
    }

    echo '<p>Target database: <code>' . htmlspecialchars($targetDatabase) . '</code></p>';

    // Create target database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$targetDatabase}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo '<p class="ok">✓ Target database <code>' . htmlspecialchars($targetDatabase) . '</code> is ready.</p>';

    // Run full schema + defaults from setup.sql (without CREATE DATABASE / USE lines)
    $setupSql = file_get_contents(__DIR__ . '/setup.sql');
    $setupSql = preg_replace('/^CREATE DATABASE.*?;\s*/mi', '', $setupSql);
    $setupSql = preg_replace('/^USE\s+\w+\s*;\s*/mi', '', $setupSql);
    $pdo->exec("USE `{$targetDatabase}`");
    foreach (array_filter(array_map('trim', explode(';', $setupSql))) as $statement) {
        if ($statement === '' || str_starts_with($statement, '--')) {
            continue;
        }
        try {
            $pdo->exec($statement);
        } catch (PDOException $e) {
            // Ignore duplicate insert errors from ON DUPLICATE KEY
            if (strpos($e->getMessage(), 'Duplicate') === false) {
                echo '<p class="warn">Schema note: ' . htmlspecialchars($e->getMessage()) . '</p>';
            }
        }
    }
    echo '<p class="ok">✓ Schema and default settings applied.</p>';

    if ($sourceDb === null) {
        echo '<p class="warn">No source database found (<code>eazymart_db</code> or <code>ezymart_db</code>). Fresh <code>etrending_db</code> created with default data only.</p>';
        echo '<p>Update <code>config/database.php</code> — already set to <code>etrending_db</code>.</p>';
        echo '<p><strong>Delete this file after use:</strong> <code>database/migrate_from_eazymart.php</code></p>';
        echo '</body></html>';
        exit;
    }

    echo '<p>Source database: <code>' . htmlspecialchars($sourceDb) . '</code></p>';

    $tables = $pdo->query("SHOW TABLES FROM `{$sourceDb}`")->fetchAll(PDO::FETCH_COLUMN);
    $copied = 0;
    $skipped = 0;

    foreach ($tables as $table) {
        $pdo->exec("USE `{$targetDatabase}`");

        // Copy table structure if missing
        $exists = $pdo->query("SHOW TABLES LIKE " . $pdo->quote($table))->fetch();
        if (!$exists) {
            $pdo->exec("CREATE TABLE `{$targetDatabase}`.`{$table}` LIKE `{$sourceDb}`.`{$table}`");
        }

        $count = (int)$pdo->query("SELECT COUNT(*) FROM `{$sourceDb}`.`{$table}`")->fetchColumn();
        if ($count === 0) {
            $skipped++;
            continue;
        }

        // Truncate target then copy all rows (preserves IDs and relations)
        $pdo->exec("SET FOREIGN_KEY_CHECKS=0");
        $pdo->exec("TRUNCATE TABLE `{$targetDatabase}`.`{$table}`");
        $pdo->exec("INSERT INTO `{$targetDatabase}`.`{$table}` SELECT * FROM `{$sourceDb}`.`{$table}`");
        $pdo->exec("SET FOREIGN_KEY_CHECKS=1");

        echo '<p class="ok">✓ Copied <strong>' . (int)$count . '</strong> rows → <code>' . htmlspecialchars($table) . '</code></p>';
        $copied++;
    }

    // Update branding in site_settings after copy
    $pdo->exec("USE `{$targetDatabase}`");
    $brandingUpdates = [
        'store_name' => 'ETRENDING.LK',
        'store_tagline' => 'Your Trusted Online Shopping Destination',
        'store_email' => 'hello@etrending.lk',
        'public_site_url' => 'https://etrending.lk',
    ];
    $upsert = $pdo->prepare("INSERT INTO site_settings (setting_key, value) VALUES (:k, :v) ON DUPLICATE KEY UPDATE value = VALUES(value)");
    foreach ($brandingUpdates as $key => $value) {
        $upsert->execute([':k' => $key, ':v' => $value]);
    }

    // Update admin email branding if copied from old DB
    $pdo->exec("UPDATE admins SET email = 'hello@etrending.lk', name = 'ETRENDING.LK Admin' WHERE email LIKE '%ezymart%' OR email LIKE '%eazymart%'");

    echo '<hr><p class="ok"><strong>Migration complete.</strong> Copied data from <code>' . htmlspecialchars($sourceDb) . '</code> into <code>' . htmlspecialchars($targetDatabase) . '</code>.</p>';
    echo '<p>Tables with data copied: <strong>' . $copied . '</strong>. Empty tables skipped: <strong>' . $skipped . '</strong>.</p>';
    echo '<p>Config already points to <code>etrending_db</code>. Test the site, then delete this file.</p>';
} catch (Throwable $e) {
    echo '<p class="err">Migration failed: ' . htmlspecialchars($e->getMessage()) . '</p>';
}

echo '<p style="margin-top:30px;color:#888;font-size:12px;">Delete <code>database/migrate_from_eazymart.php</code> when finished.</p>';
echo '</body></html>';
