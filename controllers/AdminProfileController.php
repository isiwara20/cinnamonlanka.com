<?php
/**
 * Admin Profile Controller
 * Handles admin profile inspection, credentials update, and password changes.
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/AdminDAL.php';

header('Content-Type: application/json; charset=UTF-8');

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

$adminId = (int)($_SESSION['user_id'] ?? 0);
$adminDAL = new AdminDAL();
$action = $_GET['action'] ?? $_POST['action'] ?? 'get';

if ($action === 'get') {
    $admin = $adminDAL->getById($adminId);
    if (!$admin) {
        // Fallback search by session email
        $admin = $adminDAL->findByEmail($_SESSION['user_email'] ?? '');
    }
    if (!$admin) {
        echo json_encode(['success' => false, 'message' => 'Admin profile not found.']);
        exit;
    }
    unset($admin['password']);
    echo json_encode(['success' => true, 'admin' => $admin]);
    exit;
}

if ($action === 'update') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $currentPassword = (string)($_POST['current_password'] ?? '');
    $newPassword = (string)($_POST['new_password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');

    if ($name === '' || $email === '') {
        echo json_encode(['success' => false, 'message' => 'Full Name and Email are required.']);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
        exit;
    }

    $currentAdmin = $adminDAL->getByIdWithPassword($adminId);
    if (!$currentAdmin) {
        $currentAdmin = $adminDAL->findByEmail($_SESSION['user_email'] ?? '');
        if ($currentAdmin) {
            $adminId = (int)$currentAdmin['id'];
        }
    }

    if (!$currentAdmin) {
        echo json_encode(['success' => false, 'message' => 'Admin record could not be located.']);
        exit;
    }

    // Check if another admin already uses this email
    $existing = $adminDAL->findByEmail($email);
    if ($existing && (int)$existing['id'] !== $adminId) {
        echo json_encode(['success' => false, 'message' => 'This email address is already assigned to another admin.']);
        exit;
    }

    // If changing password, validate
    $passwordChanged = false;
    if ($newPassword !== '' || $confirmPassword !== '' || $currentPassword !== '') {
        if ($currentPassword === '') {
            echo json_encode(['success' => false, 'message' => 'Current password is required to set a new password.']);
            exit;
        }

        if (!password_verify($currentPassword, $currentAdmin['password'])) {
            echo json_encode(['success' => false, 'message' => 'Incorrect current password. Please try again.']);
            exit;
        }

        if (strlen($newPassword) < 6) {
            echo json_encode(['success' => false, 'message' => 'New password must be at least 6 characters long.']);
            exit;
        }

        if ($newPassword !== $confirmPassword) {
            echo json_encode(['success' => false, 'message' => 'New password and confirm password do not match.']);
            exit;
        }

        $adminDAL->updatePassword($adminId, $newPassword);
        $passwordChanged = true;
    }

    // Update profile info
    $adminDAL->updateProfile($adminId, $name, $email);

    // Update session variables
    $_SESSION['user_name'] = $name;
    $_SESSION['user_email'] = $email;

    $msg = 'Profile updated successfully!';
    if ($passwordChanged) {
        $msg .= ' Password has been changed.';
    }

    echo json_encode([
        'success' => true,
        'message' => $msg,
        'user_name' => $name,
        'user_email' => $email,
    ]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action.']);
