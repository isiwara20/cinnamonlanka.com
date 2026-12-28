<?php
/**
 * Admin Portal — Printable B2B Wholesale Proforma Quotation (Feature 44)
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/RfqDAL.php';
require_once __DIR__ . '/../services/CourierApiService.php';
require_once __DIR__ . '/../helpers/images.php';

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    http_response_code(403);
    exit('Unauthorized');
}

$rfqId = (int)($_GET['id'] ?? 0);
if ($rfqId <= 0) {
    exit('Invalid RFQ ID.');
}

$rfqDAL = new RfqDAL();
$rfq = $rfqDAL->getById($rfqId);
if (!$rfq) {
    exit('Wholesale RFQ record not found.');
}

$hub = (new CourierApiService())->getHubDispatchAddress();
$logoUrl = asset_image_url('assets/images/logo.png');

require __DIR__ . '/../views/partials/rfq-quotation-document.php';
