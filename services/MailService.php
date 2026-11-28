<?php
/**
 * Mail Service
 * Handles sending emails via PHPMailer + Gmail SMTP
 */

require_once __DIR__ . '/../helpers/email.php';

class MailService {

  public function sendPasswordResetEmail($toEmail, $toName, $resetLink) {
    $brand = lumak_email_brand_name();
    $sent = lumak_send_html_mail(
      $toEmail,
      $toName,
      'Reset Your Password - ' . $brand,
      lumak_email_reset_password_template($toName, $resetLink),
      "Hi {$toName}, click this link to reset your password: {$resetLink} (expires in 1 hour.)"
    );

    if ($sent) {
      return ['success' => true, 'message' => 'Email sent successfully.'];
    }
    return ['success' => false, 'message' => 'Failed to send email.'];
  }

  public function sendOrderStatusEmail($toEmail, $customerName, $orderNumber, $newStatus, ?string $trackingId = null, ?string $courierCompany = null) {
    require_once __DIR__ . '/../helpers/order_notifications.php';
    $statusInfo = lumak_get_order_status_info($newStatus);
    $brand = lumak_email_brand_name();
    $subject = 'Order #' . $orderNumber . ' - ' . $statusInfo['label'] . ' | ' . $brand;
    $sent = lumak_send_html_mail(
      $toEmail,
      $customerName,
      $subject,
      lumak_email_order_status_template($customerName, $orderNumber, $newStatus, $trackingId, $courierCompany),
      lumak_email_order_status_plaintext($customerName, $orderNumber, $newStatus, $trackingId, $courierCompany)
    );

    return $sent ? ['success' => true] : ['success' => false, 'message' => 'Failed to send email.'];
  }

  public function sendOrderDispatchedEmail(
      string $toEmail,
      string $customerName,
      string $orderNumber,
      string $courierCompany,
      string $trackingNumber,
      ?string $notes = null,
      ?string $shipmentDate = null
  ): array {
    $brand = lumak_email_brand_name();
    $subject = 'Order #' . $orderNumber . ' Dispatched via ' . $courierCompany . ' (Tracking #' . $trackingNumber . ') | ' . $brand;
    $sent = lumak_send_html_mail(
      $toEmail,
      $customerName,
      $subject,
      lumak_email_order_dispatched_template($customerName, $orderNumber, $courierCompany, $trackingNumber, $notes, $shipmentDate),
      lumak_email_order_dispatched_plaintext($customerName, $orderNumber, $courierCompany, $trackingNumber, $notes)
    );

    return $sent ? ['success' => true] : ['success' => false, 'message' => 'Failed to send dispatch email.'];
  }

  public function sendPaymentStatusEmail($toEmail, $customerName, $orderNumber, $newStatus) {
    $brand = lumak_email_brand_name();
    $sent = lumak_send_html_mail(
      $toEmail,
      $customerName,
      'Order #' . $orderNumber . ' - Payment ' . ucfirst($newStatus) . ' | ' . $brand,
      lumak_email_payment_status_template($customerName, $orderNumber, $newStatus),
      "Hi {$customerName}, payment for order #{$orderNumber} is now: " . ucfirst($newStatus)
    );

    return $sent ? ['success' => true] : ['success' => false, 'message' => 'Failed to send email.'];
  }

  /**
   * Generic HTML email sender via configured SMTP
   */
  public function send(string $toEmail, string $subject, string $htmlBody, string $altBody = '', ?string $toName = null): bool {
    return lumak_send_html_mail($toEmail, $toName, $subject, $htmlBody, $altBody);
  }

  /**
   * Dedicated 2FA OTP verification email
   */
  public function send2FAEmail(string $toEmail, string $toName, string $code): bool {
    if (function_exists('admin_send_2fa_email')) {
      return admin_send_2fa_email($toEmail, $toName, $code);
    }
    $brand = lumak_email_brand_name();
    $subject = "Admin 2FA Security Code: {$code} - {$brand}";
    return lumak_send_html_mail($toEmail, $toName, $subject, "<p>Hello {$toName},</p><p>Your 2FA verification code is: <strong>{$code}</strong> (valid for 10 minutes).</p>");
  }
}
