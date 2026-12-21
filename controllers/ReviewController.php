<?php
/**
 * Review Controller
 * Handles review submission by logged-in users
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/ReviewDAL.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_review') {
        // Check if user is logged in
        if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true)) {
            $_SESSION['login_error'] = 'Please login to submit a review.';
            header('Location: ' . BASE_URL . 'login.php');
            exit;
        }

        $productId = (int)($_POST['product_id'] ?? 0);
        $orderId = !empty($_POST['order_id']) ? (int)$_POST['order_id'] : null;
        $rating = (int)($_POST['rating'] ?? 5);
        $comment = trim($_POST['comment'] ?? '');
        $slug = $_POST['product_slug'] ?? '';
        $redirectTo = trim((string)($_POST['redirect_to'] ?? ''));

        // Validate
        if ($productId === 0 || empty($comment)) {
            if ($redirectTo === 'my_orders' && $orderId) {
                $_SESSION['myorders_flash'] = ['type' => 'error', 'message' => 'Please enter your review comment.'];
                header('Location: ' . BASE_URL . 'my-orders.php?id=' . $orderId);
                exit;
            }
            header('Location: ' . BASE_URL . 'product.php?slug=' . urlencode($slug) . '&review_error=1');
            exit;
        }

        if ($rating < 1) $rating = 1;
        if ($rating > 5) $rating = 5;

        $reviewDAL = new ReviewDAL();
        $userName = $_SESSION['user_name'] ?? 'Anonymous';
        $userId = (int)$_SESSION['user_id'];

        $isVerifiedPurchase = $reviewDAL->isVerifiedCompletedPurchase($userId, $productId, $orderId);
        $reviewStatus = ($isVerifiedPurchase || ($redirectTo === 'my_orders' && $orderId !== null && $orderId > 0))
            ? 'approved'
            : 'pending';

        $result = $reviewDAL->create($productId, $userId, $userName, $rating, $comment, $orderId, $reviewStatus);

        if ($redirectTo === 'my_orders' && $orderId) {
            $_SESSION['myorders_flash'] = $result
                ? ['type' => 'success', 'message' => $reviewStatus === 'approved'
                    ? 'Thank you! Your rating & review has been published on the product page.'
                    : 'Thank you! Your product review has been submitted for approval.']
                : ['type' => 'error', 'message' => 'Failed to submit review. Please try again.'];
            header('Location: ' . BASE_URL . 'my-orders.php?id=' . $orderId);
            exit;
        }

        if ($result) {
            header('Location: ' . BASE_URL . 'product.php?slug=' . urlencode($slug) . '&review_success=1#tab-reviews');
        } else {
            header('Location: ' . BASE_URL . 'product.php?slug=' . urlencode($slug) . '&review_error=1#tab-reviews');
        }
        exit;
    }
}

header('Location: ' . BASE_URL);
exit;
