<?php
/**
 * Cinnamon Lanka Multi-Vendor Marketplace — Complaint Controller
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/ComplaintDAL.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$complaintDAL = new ComplaintDAL();

function handleComplaintProofUpload(string $field): ?string
{
    if (empty($_FILES[$field]['tmp_name']) || !is_uploaded_file($_FILES[$field]['tmp_name'])) {
        return null;
    }
    $file = $_FILES[$field];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }

    $allowed = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
    $mime = function_exists('lumak_detect_mime_type')
        ? lumak_detect_mime_type($file['tmp_name'], $file['name'] ?? null)
        : '';
    if ($mime === '') {
        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            $mime = $finfo ? (string)@finfo_file($finfo, $file['tmp_name']) : '';
            if ($finfo) @finfo_close($finfo);
        } elseif (function_exists('mime_content_type')) {
            $mime = (string)@mime_content_type($file['tmp_name']);
        }
    }

    if (!in_array($mime, $allowed, true)) {
        return null;
    }

    $ext = match ($mime) {
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
        default => 'jpg'
    };

    $dir = dirname(__DIR__) . '/assets/uploads/complaints';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    $filename = 'proof_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest = $dir . '/' . $filename;
    if (move_uploaded_file($file['tmp_name'], $dest)) {
        return 'assets/uploads/complaints/' . $filename;
    }
    return null;
}

switch ($action) {
    case 'customer_submit':
        if (empty($_SESSION['logged_in']) || empty($_SESSION['user_id'])) {
            header('Location: ' . BASE_URL . 'login.php');
            exit;
        }

        $userId = (int)$_SESSION['user_id'];
        $orderId = (int)($_POST['order_id'] ?? 0);
        $category = trim($_POST['category'] ?? 'other');
        $subject = trim($_POST['subject'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($orderId <= 0 || empty($subject) || empty($description)) {
            $_SESSION['complaint_flash'] = ['type' => 'error', 'message' => 'Please provide the order number, subject, and detailed description of the issue.'];
            header('Location: ' . BASE_URL . 'my-complaints.php');
            exit;
        }

        $proof1 = handleComplaintProofUpload('proof_image_1');
        $proof2 = handleComplaintProofUpload('proof_image_2');

        $complaintId = $complaintDAL->submitComplaint($orderId, $userId, $category, $subject, $description, $proof1, $proof2);
        if ($complaintId) {
            $_SESSION['complaint_flash'] = ['type' => 'success', 'message' => "Complaint #$complaintId filed successfully. Our customer support team will investigate and follow up promptly."];
        } else {
            $_SESSION['complaint_flash'] = ['type' => 'error', 'message' => 'Could not submit complaint. Please check your order details.'];
        }

        header('Location: ' . BASE_URL . 'my-complaints.php');
        exit;
        break;

    case 'supplier_respond':
        if (empty($_SESSION['supplier_logged_in']) || empty($_SESSION['supplier_id'])) {
            header('Location: ' . BASE_URL . 'supplier/login.php');
            exit;
        }

        $supplierId = (int)$_SESSION['supplier_id'];
        $complaintRecordId = (int)($_POST['complaint_id'] ?? 0);
        $response = trim($_POST['supplier_response'] ?? '');

        if ($complaintRecordId > 0 && !empty($response)) {
            $complaintDAL->supplierResponse($complaintRecordId, $supplierId, $response);
            $_SESSION['supplier_flash'] = ['type' => 'success', 'message' => 'Response submitted to customer support.'];
        }

        header('Location: ' . BASE_URL . 'supplier/complaints.php');
        exit;
        break;

    case 'admin_update':
        if (empty($_SESSION['logged_in']) || empty($_SESSION['is_admin'])) {
            header('Location: ' . BASE_URL . 'admin/login.php');
            exit;
        }

        $id = (int)($_POST['id'] ?? 0);
        $status = trim($_POST['status'] ?? 'under_review');
        $notes = trim($_POST['admin_notes'] ?? '');
        $hold = isset($_POST['hold_supplier_payout']) ? (int)$_POST['hold_supplier_payout'] : null;

        $complaintDAL->updateStatus($id, $status, $notes, $hold);

        // Notify customer via email on complaint status change
        $cRecord = $complaintDAL->getById($id);
        if ($cRecord && !empty($cRecord['customer_email'])) {
            require_once __DIR__ . '/../helpers/email.php';
            lumak_send_complaint_status_email(
                $cRecord['customer_email'],
                $cRecord['customer_name'] ?? 'Valued Customer',
                $cRecord['complaint_id'] ?? ('CLM-' . $id),
                $cRecord['order_number'] ?? (string)$cRecord['order_id'],
                $status,
                $notes !== '' ? $notes : null
            );
        }

        $_SESSION['admin_flash'] = ['type' => 'success', 'message' => 'Complaint updated and customer notified successfully.'];

        header('Location: ' . BASE_URL . 'admin/complaints.php');
        exit;
        break;

    default:
        header('Location: ' . BASE_URL);
        exit;
}
