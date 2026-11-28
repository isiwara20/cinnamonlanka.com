<?php
/**
 * Order status change notifications (email + SMS).
 * Comprehensive support for all 12 SRS 8.5 order statuses with automated customer emails.
 */

require_once __DIR__ . '/../dal/OrderDAL.php';
require_once __DIR__ . '/../services/MailService.php';
require_once __DIR__ . '/sms.php';

/**
 * All 12 Canonical Order Statuses (SRS 8.5)
 * @return array<string, array{label:string,color:string,badge_bg:string,badge_color:string,headline:string,message:string,sms_label:string}>
 */
function lumak_order_statuses(): array {
    return [
        'pending' => [
            'label' => 'Pending',
            'color' => '#f59e0b',
            'badge_bg' => '#fff7ed',
            'badge_color' => '#ea580c',
            'headline' => 'Order Received & Pending',
            'message' => 'Your order has been received and is pending confirmation. We will begin processing it shortly.',
            'sms_label' => 'received and is pending'
        ],
        'receipt_uploaded' => [
            'label' => 'Receipt Uploaded',
            'color' => '#0284c7',
            'badge_bg' => '#f0f9ff',
            'badge_color' => '#0284c7',
            'headline' => 'Payment / Waybill Receipt Uploaded',
            'message' => 'Your payment / courier receipt has been successfully uploaded and recorded. Our operations team will verify it shortly.',
            'sms_label' => 'receipt uploaded and under review'
        ],
        'awaiting_admin_verification' => [
            'label' => 'Awaiting Admin Verification',
            'color' => '#6366f1',
            'badge_bg' => '#eef2ff',
            'badge_color' => '#4f46e5',
            'headline' => 'Awaiting Admin Verification',
            'message' => 'Your order is currently awaiting administrative review and verification. Once approved, packaging and fulfillment will start immediately.',
            'sms_label' => 'awaiting admin verification'
        ],
        'processing' => [
            'label' => 'Processing',
            'color' => '#2563eb',
            'badge_bg' => '#eff6ff',
            'badge_color' => '#2563eb',
            'headline' => 'Order Being Prepared & Processed',
            'message' => 'Great news! Your order has been verified and is now being carefully prepared and packaged for shipment.',
            'sms_label' => 'being processed'
        ],
        'shipped' => [
            'label' => 'Shipped',
            'color' => '#B37812',
            'badge_bg' => '#fefce8',
            'badge_color' => '#ca8a04',
            'headline' => 'Your Order Has Been Shipped',
            'message' => 'Your consignment has been dispatched with our courier partner and is on its way to your destination.',
            'sms_label' => 'shipped and on its way'
        ],
        'in_transit' => [
            'label' => 'In Transit',
            'color' => '#7c3aed',
            'badge_bg' => '#f5f3ff',
            'badge_color' => '#7c3aed',
            'headline' => 'Package In Transit',
            'message' => 'Your shipment is actively moving through the courier logistics network and is progressing towards delivery.',
            'sms_label' => 'in transit'
        ],
        'delivered' => [
            'label' => 'Delivered',
            'color' => '#16a34a',
            'badge_bg' => '#f0fdf4',
            'badge_color' => '#16a34a',
            'headline' => 'Order Successfully Delivered',
            'message' => 'Your order has been delivered! We hope you love your Ceylon cinnamon products. Thank you for shopping with us!',
            'sms_label' => 'delivered'
        ],
        'completed' => [
            'label' => 'Completed',
            'color' => '#059669',
            'badge_bg' => '#ecfdf5',
            'badge_color' => '#059669',
            'headline' => 'Order Completed',
            'message' => 'Your order is officially marked as completed. Thank you for being a valued customer of Cinnamon Lanka!',
            'sms_label' => 'completed'
        ],
        'cancelled' => [
            'label' => 'Cancelled',
            'color' => '#ef4444',
            'badge_bg' => '#fef2f2',
            'badge_color' => '#ef4444',
            'headline' => 'Order Cancelled',
            'message' => 'Your order has been cancelled. If you did not request this cancellation or have questions, please reach out to our customer support.',
            'sms_label' => 'cancelled'
        ],
        'refund_requested' => [
            'label' => 'Refund Requested',
            'color' => '#d97706',
            'badge_bg' => '#fffbeb',
            'badge_color' => '#d97706',
            'headline' => 'Refund Request Received',
            'message' => 'A refund request has been logged for your order. Our billing and customer relations team is currently reviewing your request.',
            'sms_label' => 'refund requested'
        ],
        'refunded' => [
            'label' => 'Refunded',
            'color' => '#0d9488',
            'badge_bg' => '#f0fdfa',
            'badge_color' => '#0d9488',
            'headline' => 'Refund Processed Successfully',
            'message' => 'Your refund has been approved and successfully processed. Depending on your bank or payment gateway, funds typically reflect within 3-7 business days.',
            'sms_label' => 'refunded'
        ],
        'disputed' => [
            'label' => 'Disputed',
            'color' => '#dc2626',
            'badge_bg' => '#fef2f2',
            'badge_color' => '#dc2626',
            'headline' => 'Order Case Under Dispute',
            'message' => 'A dispute has been initiated for this order. Our management team is examining the case details and will contact you directly.',
            'sms_label' => 'in dispute and under review'
        ],
    ];
}

/**
 * Get configuration and metadata for a specific order status.
 */
function lumak_get_order_status_info(string $status): array {
    $statuses = lumak_order_statuses();
    $key = strtolower(trim($status));
    if (isset($statuses[$key])) {
        return $statuses[$key];
    }
    $label = ucwords(str_replace('_', ' ', $key));
    return [
        'label' => $label,
        'color' => '#B37812',
        'badge_bg' => '#f8fafc',
        'badge_color' => '#475569',
        'headline' => 'Order Status: ' . $label,
        'message' => 'Your order status has been updated to ' . $label . '.',
        'sms_label' => $label
    ];
}

/**
 * @return array{success:bool,message:string,order_id?:int,status?:string}
 */
function lumak_apply_order_status_change(
    OrderDAL $orderDAL,
    int $orderId,
    string $newStatus,
    ?string $trackingId = null,
    ?string $courierCompany = null,
    bool $queueNotifications = false
): array {
    $validStatuses = lumak_order_statuses();
    if (!array_key_exists($newStatus, $validStatuses)) {
        return ['success' => false, 'message' => 'Invalid order status: ' . htmlspecialchars($newStatus)];
    }

    $order = $orderDAL->getById($orderId);
    if (!$order) {
        return ['success' => false, 'message' => 'Order not found.'];
    }

    $oldStatus = (string)($order['order_status'] ?? '');
    if ($oldStatus === $newStatus) {
        return ['success' => true, 'message' => 'Order status is already ' . $validStatuses[$newStatus]['label'] . '.'];
    }

    if ($newStatus === 'shipped') {
        $trackingId = trim((string)$trackingId);
        $courierCompany = trim((string)$courierCompany);
        if ($trackingId === '' || $courierCompany === '') {
            return [
                'success' => false,
                'message' => 'Tracking ID and courier company are required when marking an order as shipped.',
            ];
        }
        $orderDAL->updateShippingTracking($orderId, $trackingId, $courierCompany);
    }

    try {
        $orderDAL->updateOrderStatus($orderId, $newStatus);
    } catch (InvalidArgumentException $e) {
        return [
            'success' => false,
            'message' => $e->getMessage()
        ];
    }

    if ($queueNotifications) {
        lumak_queue_order_status_notifications($orderId, $newStatus);
    } else {
        lumak_dispatch_order_status_notifications($orderId, $newStatus);
    }

    $statusLabel = $validStatuses[$newStatus]['label'];
    $message = $newStatus === 'shipped'
        ? "Order marked as Shipped. Customer has been emailed with tracking details."
        : "Order status updated to {$statusLabel}. Customer notification email sent.";

    return [
        'success' => true,
        'message' => $message,
        'order_id' => $orderId,
        'status' => $newStatus,
    ];
}

function lumak_dispatch_order_status_notifications(int $orderId, string $newStatus): void
{
    $orderDAL = new OrderDAL();
    $order = $orderDAL->getById($orderId);
    if (!$order) {
        return;
    }

    lumak_send_order_status_notifications($order, $newStatus);
    lumak_invoice_try_auto_send($orderId, $newStatus);
}

function lumak_queue_order_status_notifications(int $orderId, string $newStatus): void
{
    require_once __DIR__ . '/../services/AsyncMailQueue.php';

    $orderIdCopy = $orderId;
    $statusCopy = $newStatus;

    AsyncMailQueue::add(static function () use ($orderIdCopy, $statusCopy) {
        lumak_dispatch_order_status_notifications($orderIdCopy, $statusCopy);
    });
}

function lumak_send_order_status_notifications(array $order, string $newStatus): void
{
    $trackingId = trim((string)($order['tracking_id'] ?? ''));
    $courierCompany = trim((string)($order['courier_company'] ?? ''));

    if (!empty($order['email'])) {
        $mailService = new MailService();
        if ($newStatus === 'shipped' && $trackingId !== '' && $courierCompany !== '') {
            $mailService->sendOrderDispatchedEmail(
                $order['email'],
                $order['full_name'] ?? 'Customer',
                $order['order_number'] ?? (string)($order['id'] ?? ''),
                $courierCompany,
                $trackingId,
                $order['courier_notes'] ?? null,
                $order['courier_shipment_date'] ?? null
            );
        } else {
            $mailService->sendOrderStatusEmail(
                $order['email'],
                $order['full_name'],
                $order['order_number'],
                $newStatus,
                $trackingId !== '' ? $trackingId : null,
                $courierCompany !== '' ? $courierCompany : null
            );
        }
    }

    if (!empty($order['phone'])) {
        ezymart_sms_notify_order_status(
            $order['phone'],
            $order['order_number'],
            $newStatus,
            $trackingId !== '' ? $trackingId : null,
            $courierCompany !== '' ? $courierCompany : null
        );
    }
}

function lumak_admin_wants_json_response(): bool
{
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
        && strtolower((string)$_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

function lumak_admin_json_response(array $payload): void
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function lumak_admin_finish_json_request(array $payload): void
{
    require_once __DIR__ . '/../services/AsyncMailQueue.php';

    AsyncMailQueue::sendResponse($payload);

    $detachJob = null;
    if (!empty($payload['success']) && !empty($payload['order_id']) && !empty($payload['status'])) {
        $detachJob = [
            'handler' => 'order_status_notify',
            'order_id' => (int)$payload['order_id'],
            'status' => (string)$payload['status'],
        ];
    }

    AsyncMailQueue::flushAfterResponse($detachJob);
    exit;
}
