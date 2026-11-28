<?php
/**
 * RfqController - B2B Wholesale Request for Quotation Controller
 * Handles customer RFQ submissions, supplier quote responses, and admin status updates.
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../dal/RfqDAL.php';

class RfqController {
    private $rfqDAL;

    public function __construct() {
        $this->rfqDAL = new RfqDAL();
    }

    /**
     * Submit an RFQ from the customer/buyer facing page
     */
    public function submitCustomerRfq() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . 'rfq.php');
            exit;
        }

        // CSRF verification if session token exists
        if (isset($_POST['csrf_token']) && isset($_SESSION['csrf_token']) && !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            $_SESSION['rfq_error'] = 'Invalid security token. Please try again.';
            header('Location: ' . BASE_URL . 'rfq.php');
            exit;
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
        $customerId = isset($_SESSION['customer_id']) ? intval($_SESSION['customer_id']) : null;

        if (empty($fullName) || empty($email) || empty($country) || empty($productInterest) || empty($estimatedQuantity)) {
            $_SESSION['rfq_error'] = 'Please fill in all required fields (Name, Email, Country, Product Interest, Quantity).';
            header('Location: ' . BASE_URL . 'rfq.php' . ($productId ? "?product_id={$productId}" : ''));
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['rfq_error'] = 'Please enter a valid email address.';
            header('Location: ' . BASE_URL . 'rfq.php');
            exit;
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
            $_SESSION['rfq_success'] = "Your wholesale RFQ ({$rfqNumber}) has been submitted successfully! Our export desk and verified suppliers will get back to you with official pricing and terms within 24-48 business hours.";
            header('Location: ' . BASE_URL . 'rfq.php?success=1&rfq_number=' . urlencode($rfqNumber));
            exit;
        } else {
            $_SESSION['rfq_error'] = 'Failed to submit quote request. Please try again or contact us directly at info@cinnamonlanka.com.';
            header('Location: ' . BASE_URL . 'rfq.php');
            exit;
        }
    }

    /**
     * Supplier submits official quote response
     */
    public function submitSupplierQuote() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (empty($_SESSION['supplier_id'])) {
            header('Location: ' . BASE_URL . 'supplier/login.php');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . 'supplier/rfq.php');
            exit;
        }

        $rfqId = intval($_POST['rfq_id'] ?? 0);
        $supplierId = intval($_SESSION['supplier_id']);
        $quotedPrice = floatval($_POST['quoted_price'] ?? 0);
        $quotedLeadTime = trim($_POST['quoted_lead_time'] ?? '');
        $supplierNotes = trim($_POST['supplier_notes'] ?? '');

        if ($rfqId <= 0 || $quotedPrice <= 0) {
            $_SESSION['error'] = 'Invalid quotation price or RFQ ID.';
            header('Location: ' . BASE_URL . 'supplier/rfq.php');
            exit;
        }

        $rfq = $this->rfqDAL->getById($rfqId);
        // Verify this RFQ is either unassigned or assigned to this supplier
        if ($rfq && (!empty($rfq['supplier_id']) && $rfq['supplier_id'] != $supplierId)) {
            $_SESSION['error'] = 'You are not authorized to quote on this RFQ.';
            header('Location: ' . BASE_URL . 'supplier/rfq.php');
            exit;
        }

        $quoteData = [
            'supplier_id'      => $supplierId,
            'quoted_price'     => $quotedPrice,
            'quoted_lead_time' => $quotedLeadTime,
            'supplier_notes'   => $supplierNotes
        ];

        $updated = $this->rfqDAL->submitQuote($rfqId, $quoteData);
        if ($updated) {
            $_SESSION['success'] = 'Wholesale quote submitted successfully. Admin export desk has been notified.';
        } else {
            $_SESSION['error'] = 'Failed to submit quote. Please try again.';
        }

        header('Location: ' . BASE_URL . 'supplier/rfq.php');
        exit;
    }

    /**
     * Admin updates RFQ status
     */
    public function updateAdminRfq() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (empty($_SESSION['admin_logged_in']) && empty($_SESSION['is_admin'])) {
            header('Location: ' . BASE_URL . 'admin/login.php');
            exit;
        }

        $rfqId = intval($_POST['rfq_id'] ?? 0);
        $status = trim($_POST['status'] ?? '');
        $adminNotes = trim($_POST['admin_notes'] ?? '');
        $supplierId = !empty($_POST['supplier_id']) ? intval($_POST['supplier_id']) : null;

        if ($rfqId <= 0 || empty($status)) {
            $_SESSION['admin_error'] = 'Missing RFQ ID or status.';
            header('Location: ' . BASE_URL . 'admin/rfq.php');
            exit;
        }

        // Map status to DB enum values if legacy values were passed
        $statusMap = [
            'pending' => 'submitted',
            'assigned' => 'under_review',
            'declined' => 'rejected',
            'closed' => 'ordered'
        ];
        $mappedStatus = $statusMap[$status] ?? $status;

        $updated = $this->rfqDAL->updateStatus($rfqId, $mappedStatus, $adminNotes, $supplierId);
        if ($updated) {
            $_SESSION['admin_success'] = "RFQ status successfully updated to {$mappedStatus}.";
        } else {
            $_SESSION['admin_error'] = 'Failed to update RFQ status.';
        }

        header('Location: ' . BASE_URL . 'admin/rfq.php');
        exit;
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
        default => null
    };
}
