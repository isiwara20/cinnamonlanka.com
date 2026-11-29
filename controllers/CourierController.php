<?php
/**
 * Cinnamon Lanka Multi-Vendor Marketplace — Courier Controller
 * Handles supplier courier receipt uploads and Admin verification.
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/CourierDAL.php';
require_once __DIR__ . '/../dal/OrderDAL.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$courierDAL = new CourierDAL();
$orderDAL = new OrderDAL();

function handleCourierReceiptUpload(string $field): ?string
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
        default => 'pdf'
    };

    $dir = dirname(__DIR__) . '/assets/uploads/courier';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    $filename = 'receipt_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest = $dir . '/' . $filename;
    if (move_uploaded_file($file['tmp_name'], $dest)) {
        return 'assets/uploads/courier/' . $filename;
    }
    return null;
}

switch ($action) {
    case 'supplier_upload':
        if (empty($_SESSION['supplier_logged_in']) || empty($_SESSION['supplier_id'])) {
            header('Location: ' . BASE_URL . 'supplier/login.php');
            exit;
        }

        $supplierId = (int)$_SESSION['supplier_id'];
        $orderId = (int)($_POST['order_id'] ?? 0);
        $courierCompany = trim($_POST['courier_company'] ?? '');
        $trackingNumber = trim($_POST['tracking_number'] ?? '');
        $shipmentDate = trim($_POST['shipment_date'] ?? date('Y-m-d'));
        $packageWeight = (float)($_POST['package_weight'] ?? 0);
        $notes = trim($_POST['notes'] ?? '');

        if ($orderId <= 0 || empty($courierCompany) || empty($trackingNumber)) {
            $_SESSION['supplier_flash'] = ['type' => 'error', 'message' => 'Please provide the courier service name and valid tracking number.'];
            header('Location: ' . BASE_URL . "supplier/order-detail.php?id=$orderId");
            exit;
        }

        $receiptPath = handleCourierReceiptUpload('receipt_file') ?? handleCourierReceiptUpload('courier_receipt');
        if (!$receiptPath) {
            $existingOrder = $orderDAL->getById($orderId);
            if (!empty($existingOrder['courier_receipt_path'])) {
                $receiptPath = $existingOrder['courier_receipt_path'];
            }
        }

        if (!$receiptPath) {
            $_SESSION['supplier_flash'] = ['type' => 'error', 'message' => 'Please upload a valid courier dispatch receipt (PDF, JPG, or PNG).'];
            header('Location: ' . BASE_URL . "supplier/order-detail.php?id=$orderId");
            exit;
        }

        $ok = $courierDAL->uploadReceipt($orderId, $supplierId, $courierCompany, $trackingNumber, $shipmentDate, $packageWeight, $receiptPath, $notes);
        if ($ok) {
            // Update tracking and advance status
            $orderDAL->updateShippingTracking($orderId, $trackingNumber, $courierCompany);
            $orderDAL->updateOrderStatus($orderId, 'shipped');

            // Dispatch email to customer with Tracking ID and Courier Provider name
            $order = $orderDAL->getById($orderId);
            $customerEmail = !empty($order['email']) ? $order['email'] : '';
            $customerName = !empty($order['full_name']) ? $order['full_name'] : 'Valued Customer';
            $orderNumber = !empty($order['order_number']) ? $order['order_number'] : (string)$orderId;

            if ($customerEmail !== '') {
                require_once __DIR__ . '/../services/MailService.php';
                $mailService = new MailService();
                $mailService->sendOrderDispatchedEmail(
                    $customerEmail,
                    $customerName,
                    $orderNumber,
                    $courierCompany,
                    $trackingNumber,
                    $notes,
                    $shipmentDate
                );
            }

            // Also send SMS if phone exists
            if (!empty($order['phone'])) {
                require_once __DIR__ . '/../helpers/sms.php';
                ezymart_sms_notify_order_status(
                    $order['phone'],
                    $orderNumber,
                    'shipped',
                    $trackingNumber,
                    $courierCompany
                );
            }

            $_SESSION['supplier_flash'] = [
                'type' => 'success', 
                'message' => "Courier receipt uploaded! Order marked as Shipped. Tracking ID #{$trackingNumber} ({$courierCompany}) has been emailed to {$customerEmail}."
            ];
        } else {
            $_SESSION['supplier_flash'] = ['type' => 'error', 'message' => 'Could not link courier receipt to order. Ensure this order belongs to your store.'];
        }

        header('Location: ' . BASE_URL . "supplier/order-detail.php?id=$orderId");
        exit;
        break;

    case 'admin_verify':
        if (empty($_SESSION['logged_in']) || empty($_SESSION['is_admin'])) {
            header('Location: ' . BASE_URL . 'admin/login.php');
            exit;
        }

        $adminId = (int)($_SESSION['user_id'] ?? 1);
        $orderId = (int)($_POST['order_id'] ?? 0);
        $newStatus = trim($_POST['order_status'] ?? 'shipped');
        $notes = trim($_POST['notes'] ?? '');

        try {
            $ok = $courierDAL->adminVerifyReceipt($orderId, $adminId, $newStatus, $notes);
            if ($ok) {
                $order = $orderDAL->getById($orderId);
                if ($order && in_array($newStatus, ['shipped', 'in_transit'], true)) {
                    $orderDAL->updateOrderStatus($orderId, $newStatus);
                    $courierName = !empty($order['courier_company']) ? $order['courier_company'] : 'Courier';
                    $trackingNum = !empty($order['tracking_id']) ? $order['tracking_id'] : ($order['courier_tracking_number'] ?? '');

                    if (!empty($order['email']) && $trackingNum !== '') {
                        require_once __DIR__ . '/../services/MailService.php';
                        $mailService = new MailService();
                        $mailService->sendOrderDispatchedEmail(
                            $order['email'],
                            $order['full_name'] ?? 'Customer',
                            $order['order_number'] ?? (string)$orderId,
                            $courierName,
                            $trackingNum,
                            $notes
                        );
                    }
                    if (!empty($order['phone'])) {
                        require_once __DIR__ . '/../helpers/sms.php';
                        ezymart_sms_notify_order_status(
                            $order['phone'],
                            $order['order_number'] ?? (string)$orderId,
                            $newStatus,
                            $trackingNum,
                            $courierName
                        );
                    }
                }
                $_SESSION['admin_flash'] = ['type' => 'success', 'message' => "Order #$orderId shipment verified and status updated to " . strtoupper($newStatus) . ". Tracking details emailed to customer."];
            } else {
                $_SESSION['admin_flash'] = ['type' => 'error', 'message' => 'Could not verify receipt.'];
            }
        } catch (\Throwable $e) {
            $_SESSION['admin_flash'] = ['type' => 'error', 'message' => $e->getMessage()];
        }

        header('Location: ' . BASE_URL . 'admin/courier-receipts.php');
        exit;
        break;

    default:
        header('Location: ' . BASE_URL);
        exit;
}
