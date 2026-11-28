<?php
/**
 * Supplier Logout
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../controllers/SupplierAuthController.php';
$auth = new SupplierAuthController();
$auth->logout();
