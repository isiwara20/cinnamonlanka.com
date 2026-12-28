<?php
/**
 * RfqController - B2B Wholesale Request for Quotation Controller
 * Handles customer RFQ submissions, supplier quote responses, and admin status updates.
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../dal/RfqDAL.php';
require_once __DIR__ . '/../helpers/rfq_notifications.php';
require_once __DIR__ . '/../helpers/recaptcha.php';
require_once __DIR__ . '/../services/AsyncMailQueue.php';

class RfqController {
    private $rfqDAL;

    public function __construct() {
        $this->rfqDAL = new RfqDAL();
    }

    /**
     * Safe redirect helper that works even if output was already started
     */
    private function redirect($url) {
        if (!headers_sent()) {
            header('Location: ' . $url);
            if (class_exists('AsyncMailQueue')) {
                AsyncMailQueue::flushAfterRedirect();
            }
            exit;
        }
        echo '<script>window.location.href=' . json_encode($url) . ';</script>';
        echo '<noscript><meta http-equiv="refresh" content="0;url=' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '"></noscript>';
        if (class_exists('AsyncMailQueue')) {
            AsyncMailQueue::flush();
        }
        exit;
    }

    /**
     * Submit an RFQ from the customer/buyer facing page
     */
    public function submitCustomerRfq() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect(BASE_URL . 'rfq.php');
        }

        // CSRF verification if session token exists
        if (isset($_POST['csrf_token']) && isset($_SESSION['csrf_token']) && !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            $_SESSION['rfq_error'] = 'Invalid security token. Please try again.';
            $this->redirect(BASE_URL . 'rfq.php');
        }

        $recaptchaErr = ezymart_recaptcha_validate_post();
        if ($recaptchaErr !== null) {
            $_SESSION['rfq_error'] = $recaptchaErr;
            $this->redirect(BASE_URL . 'rfq.php');
        }

        $fullName = trim($_POST['full_name'] ?? '');
        $companyName = trim($_POST['company_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $country = trim($_POST['country'] ?? '');
        $productInterest = trim($_POST['product_interest'] ?? '');
        $estimatedQuantity = trim($_POST['estimated_quantity'] ?? '');
        $unit = trim($_POST['unit'] ?? 'kg');
        $targetPrice = !empty($_POST['target_price']) ? floatval($_POST['target_price']) : null;
        $currency = trim($_POST['currency'] ?? 'USD');
        $destinationPort = trim($_POST['destination_port'] ?? '');
        $packagingRequirements = trim($_POST['packaging_requirements'] ?? '');
        $specifications = trim($_POST['specifications'] ?? '');
        $supplierId = !empty($_POST['supplier_id']) ? intval($_POST['supplier_id']) : null;
        $productId = !empty($_POST['product_id']) ? intval($_POST['product_id']) : null;
        $customerId = !empty($_SESSION['user_id']) && empty($_SESSION['is_admin'])
            ? intval($_SESSION['user_id'])
            : (isset($_SESSION['customer_id']) ? intval($_SESSION['customer_id']) : null);

        if (empty($fullName) || empty($email) || empty($country) || empty($productInterest) || empty($estimatedQuantity)) {
            $_SESSION['rfq_error'] = 'Please fill in all required fields (Name, Email, Country, Product Interest, Quantity).';
            $this->redirect(BASE_URL . 'rfq.php' . ($productId ? "?product_id={$productId}" : ''));
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['rfq_error'] = 'Please enter a valid email address.';
            $this->redirect(BASE_URL . 'rfq.php');
        }

        $rfqData = [
            'customer_id'            => $customerId,
            'supplier_id'            => $supplierId,
            'product_id'             => $productId,
            'full_name'              => $fullName,
            'company_name'           => $companyName,
            'email'                  => $email,
            'phone'                  => $phone,
            'country'                => $country,
            'product_interest'       => $productInterest,
            'estimated_quantity'     => $estimatedQuantity,
            'unit'                   => $unit,
            'target_price'           => $targetPrice,
            'currency'               => $currency,
            'destination_port'       => $destinationPort,
            'packaging_requirements' => $packagingRequirements,
            'specifications'         => $specifications
        ];

        $rfqId = $this->rfqDAL->create($rfqData);

        if ($rfqId) {
            $rfq = $this->rfqDAL->getById($rfqId);
            $rfqNumber = $rfq['rfq_number'] ?? "RFQ-{$rfqId}";

            // Queue automatic email notifications (Buyer confirmation + Admin alert)
            if ($rfq) {
                $rfqCopy = $rfq;
                AsyncMailQueue::add(function () use ($rfqCopy) {
                    ezymart_rfq_notify_buyer_creation($rfqCopy);
                    ezymart_rfq_notify_admin_creation($rfqCopy);
                });
            }

            $_SESSION['rfq_success'] = "Your wholesale RFQ ({$rfqNumber}) has been submitted successfully! Our export desk and verified suppliers will get back to you with official pricing and terms within 24-48 business hours.";
            $this->redirect(BASE_URL . 'rfq.php?success=1&rfq_number=' . urlencode($rfqNumber));
        } else {
            $_SESSION['rfq_error'] = 'Failed to submit quote request. Please try again or contact us directly at info@cinnamonlanka.com.';
            $this->redirect(BASE_URL . 'rfq.php');
        }
    }

    /**
     * Supplier submits official quote response
     */
    public function submitSupplierQuote() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (empty($_SESSION['supplier_id'])) {
            $this->redirect(BASE_URL . 'supplier/login.php');
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect(BASE_URL . 'supplier/rfq.php');
        }

        $rfqId = intval($_POST['rfq_id'] ?? 0);
        $supplierId = intval($_SESSION['supplier_id']);
        $quotedPrice = floatval($_POST['quoted_price'] ?? 0);
        $quotedLeadTime = trim($_POST['quoted_lead_time'] ?? '');
        $supplierNotes = trim($_POST['supplier_notes'] ?? '');

        if ($rfqId <= 0 || $quotedPrice <= 0) {
            $_SESSION['error'] = 'Invalid quotation price or RFQ ID.';
            $this->redirect(BASE_URL . 'supplier/rfq.php');
        }

        $rfq = $this->rfqDAL->getById($rfqId);
        // Verify this RFQ is either unassigned or assigned to this supplier
        if ($rfq && (!empty($rfq['supplier_id']) && $rfq['supplier_id'] != $supplierId)) {
            $_SESSION['error'] = 'You are not authorized to quote on this RFQ.';
            $this->redirect(BASE_URL . 'supplier/rfq.php');
        }

        $quoteData = [
            'supplier_id'      => $supplierId,
            'quoted_price'     => $quotedPrice,
            'quoted_lead_time' => $quotedLeadTime,
            'supplier_notes'   => $supplierNotes
        ];

        $updated = $this->rfqDAL->submitQuote($rfqId, $quoteData);
        if ($updated) {
            // Queue notification to admin export desk
            $updatedRfq = $this->rfqDAL->getById($rfqId);
            if ($updatedRfq) {
                $rfqCopy = $updatedRfq;
                $quoteCopy = $quoteData;
                AsyncMailQueue::add(function () use ($rfqCopy, $quoteCopy) {
                    ezymart_rfq_notify_admin_supplier_quote($rfqCopy, $quoteCopy);
                });
            }

            $_SESSION['success'] = 'Wholesale quote submitted successfully. Admin export desk has been notified.';
        } else {
            $_SESSION['error'] = 'Failed to submit quote. Please try again.';
        }

        $this->redirect(BASE_URL . 'supplier/rfq.php');
    }

    /**
     * Admin updates RFQ status
     */
    public function updateAdminRfq() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (empty($_SESSION['admin_logged_in']) && empty($_SESSION['is_admin'])) {
            $this->redirect(BASE_URL . 'admin/login.php');
        }

        $rfqId = intval($_POST['rfq_id'] ?? 0);
        $status = trim($_POST['status'] ?? '');
        $adminNotes = trim($_POST['admin_notes'] ?? '');
        $supplierId = !empty($_POST['supplier_id']) ? intval($_POST['supplier_id']) : null;
        $quotedPrice = !empty($_POST['quoted_price']) ? floatval($_POST['quoted_price']) : null;

        if ($rfqId <= 0 || empty($status)) {
            $_SESSION['admin_error'] = 'Missing RFQ ID or status.';
            $this->redirect(BASE_URL . 'admin/rfq.php');
        }

        // Map status to DB enum values if legacy values were passed
        $statusMap = [
            'pending' => 'submitted',
            'assigned' => 'under_review',
            'declined' => 'rejected',
            'closed' => 'ordered'
        ];
        $mappedStatus = $statusMap[$status] ?? $status;

        $updated = $this->rfqDAL->updateStatus($rfqId, $mappedStatus, $adminNotes, $supplierId, $quotedPrice);
        if ($updated) {
            // Fetch updated RFQ and queue buyer notification
            $rfq = $this->rfqDAL->getById($rfqId);
            if ($rfq) {
                $rfqCopy = $rfq;
                $statusCopy = $mappedStatus;
                $notesCopy = $adminNotes;
                AsyncMailQueue::add(function () use ($rfqCopy, $statusCopy, $notesCopy) {
                    ezymart_rfq_notify_buyer_status_update($rfqCopy, $statusCopy, $notesCopy);
                });
            }

            $_SESSION['admin_success'] = "RFQ status successfully updated to {$mappedStatus}. Notification email sent to buyer.";
        } else {
            $_SESSION['admin_error'] = 'Failed to update RFQ status.';
        }

        $this->redirect(BASE_URL . 'admin/rfq.php');
    }

    /**
     * Admin creates and sends an official B2B Proforma Quotation from an RFQ
     */
    public function createQuotation(): void
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (empty($_SESSION['admin_logged_in']) && empty($_SESSION['is_admin'])) {
            $this->redirect(BASE_URL . 'admin/login.php');
        }

        $rfqId = intval($_POST['rfq_id'] ?? 0);
        $quotedPrice = floatval($_POST['quoted_price'] ?? 0);
        if ($rfqId <= 0 || $quotedPrice <= 0) {
            $_SESSION['admin_error'] = 'Please enter a valid positive quoted price to generate the quotation.';
            $this->redirect(BASE_URL . 'admin/rfq.php');
        }

        $quoteData = [
            'supplier_id'      => !empty($_POST['supplier_id']) ? intval($_POST['supplier_id']) : null,
            'quoted_price'     => $quotedPrice,
            'quoted_currency'  => trim((string)($_POST['quoted_currency'] ?? 'USD')),
            'quoted_unit'      => trim((string)($_POST['quoted_unit'] ?? 'kg')),
            'quoted_lead_time' => trim((string)($_POST['quoted_lead_time'] ?? '10-14 business days')),
            'delivery_terms'   => trim((string)($_POST['delivery_terms'] ?? 'FOB Colombo')),
            'valid_until'      => trim((string)($_POST['valid_until'] ?? '')),
            'admin_notes'      => trim((string)($_POST['admin_notes'] ?? '')),
        ];

        $qtNumber = $this->rfqDAL->createQuotation($rfqId, $quoteData);
        if ($qtNumber) {
            $sendEmail = !isset($_POST['send_email']) || $_POST['send_email'] === '1';
            $rfq = $this->rfqDAL->getById($rfqId);
            if ($rfq && $sendEmail) {
                $rfqCopy = $rfq;
                $notesCopy = $quoteData['admin_notes'];
                AsyncMailQueue::add(function () use ($rfqCopy, $notesCopy) {
                    ezymart_rfq_notify_buyer_status_update($rfqCopy, 'quoted', $notesCopy);
                });
            }
            $_SESSION['admin_success'] = "Proforma Quotation {$qtNumber} created successfully" . ($sendEmail ? ' and emailed to the buyer.' : '.');
        } else {
            $_SESSION['admin_error'] = 'Failed to create quotation for this RFQ.';
        }

        $this->redirect(BASE_URL . 'admin/rfq.php');
    }
}

// Request dispatcher
$action = $_GET['action'] ?? $_POST['action'] ?? '';
if (!empty($action)) {
    $rfqCtrl = new RfqController();
    match ($action) {
        'submit', 'customer_rfq' => $rfqCtrl->submitCustomerRfq(),
        'supplier_quote', 'quote' => $rfqCtrl->submitSupplierQuote(),
        'update_admin', 'admin_update' => $rfqCtrl->updateAdminRfq(),
        'create_quotation' => $rfqCtrl->createQuotation(),
        default => null
    };
}
