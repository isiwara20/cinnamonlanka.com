<?php
/**
 * Admin POST-redirect-GET flash messages (prevents form resubmission on refresh).
 */

function admin_flash_set(string $type, string $message): void
{
    $_SESSION['admin_flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function admin_flash_consume(): array
{
    $flash = $_SESSION['admin_flash'] ?? null;
    unset($_SESSION['admin_flash']);

    if (!is_array($flash)) {
        return ['message' => '', 'type' => ''];
    }

    $res = [
        'message' => (string)($flash['message'] ?? ''),
        'type' => (string)($flash['type'] ?? 'success'),
    ];
    $GLOBALS['CONSUMED_ADMIN_FLASH'] = $res;
    return $res;
}

function admin_flash_peek(): array
{
    if (isset($GLOBALS['CONSUMED_ADMIN_FLASH']) && !empty($GLOBALS['CONSUMED_ADMIN_FLASH']['message'])) {
        return $GLOBALS['CONSUMED_ADMIN_FLASH'];
    }
    $flash = $_SESSION['admin_flash'] ?? null;
    if (is_array($flash)) {
        return [
            'message' => (string)($flash['message'] ?? ''),
            'type' => (string)($flash['type'] ?? 'success'),
        ];
    }
    return ['message' => '', 'type' => ''];
}

function admin_redirect_after_post(string $adminPath, string $type, string $message, array $query = []): void
{
    admin_flash_set($type, $message);
    $url = BASE_URL . ltrim($adminPath, '/');
    if ($query !== []) {
        $url .= '?' . http_build_query($query);
    }
    header('Location: ' . $url);
    exit;
}
