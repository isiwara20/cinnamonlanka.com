<?php
/**
 * Admin Theme Controller
 * Handles saving and retrieving dashboard button color and sidebar color.
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/SiteSettingsDAL.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$dal = new SiteSettingsDAL();

if ($action === 'save_theme') {
    $buttonColor = trim($_POST['button_color'] ?? '');
    $sidebarColor = trim($_POST['sidebar_color'] ?? '');

    if ($buttonColor !== '') {
        $dal->set('admin_button_color', $buttonColor);
    }
    if ($sidebarColor !== '') {
        $dal->set('admin_sidebar_color', $sidebarColor);
    }

    echo json_encode([
        'success' => true,
        'button_color' => $buttonColor ?: $dal->get('admin_button_color', '#B37812'),
        'sidebar_color' => $sidebarColor ?: $dal->get('admin_sidebar_color', 'linear-gradient(180deg, #992E00 0%, #B37812 100%)')
    ]);
    exit;
}

if ($action === 'reset_theme') {
    $defaultBtn = '#B37812';
    $defaultSidebar = 'linear-gradient(180deg, #992E00 0%, #B37812 100%)';
    $dal->set('admin_button_color', $defaultBtn);
    $dal->set('admin_sidebar_color', $defaultSidebar);
    echo json_encode([
        'success' => true,
        'button_color' => $defaultBtn,
        'sidebar_color' => $defaultSidebar
    ]);
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'error' => 'Invalid action']);
