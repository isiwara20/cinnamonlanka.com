<?php
/**
 * Customer Account — Printable Official Wholesale Quotation
 */
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/dal/RfqDAL.php';
require_once __DIR__ . '/services/CourierApiService.php';
require_once __DIR__ . '/helpers/images.php';

if (empty($_SESSION['logged_in']) || !empty($_SESSION['is_admin']) || empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

$rfqId = (int)($_GET['id'] ?? 0);
if ($rfqId <= 0) {
    exit('Invalid RFQ ID.');
}

$userId = (int)$_SESSION['user_id'];
$userEmail = trim((string)($_SESSION['user_email'] ?? ''));

$rfqDAL = new RfqDAL();
$rfq = $rfqDAL->getByIdForUser($rfqId, $userId, $userEmail);
if (!$rfq) {
    http_response_code(403);
    exit('Quotation not found or access denied.');
}

if (empty($rfq['quoted_price']) && empty($rfq['quotation_number'])) {
    exit('Cinnamon Lanka has not issued an official quotation for this RFQ yet.');
}

$hub = (new CourierApiService())->getHubDispatchAddress();
$logoUrl = asset_image_url('assets/images/logo.png');

require __DIR__ . '/views/partials/rfq-quotation-document.php';
