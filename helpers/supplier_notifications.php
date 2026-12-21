<?php
/**
 * Supplier Onboarding & Account Notifications Helper
 * Handles automated emails for:
 * 1. Supplier account creation / registration (Welcome email + Admin alert)
 * 2. Supplier verification & approval (Approval email with login link)
 * 3. Status updates (Suspension / Rejection with admin notes)
 */

require_once __DIR__ . '/email.php';

if (!function_exists('ezymart_supplier_admin_email')) {
    function ezymart_supplier_admin_email(): string
    {
        return defined('STORE_EMAIL') && !empty(STORE_EMAIL) ? STORE_EMAIL : 'info@cinnamonlanka.com';
    }
}

/**
 * Supplier: Account Creation & Registration Welcome Template
 */
if (!function_exists('ezymart_supplier_welcome_template')) {
    function ezymart_supplier_welcome_template(array $supplier): string
    {
        $name = htmlspecialchars($supplier['full_name'] ?? $supplier['contact_person_name'] ?? 'Supplier');
        $code = htmlspecialchars($supplier['supplier_code'] ?? 'SL-SUP-' . ($supplier['id'] ?? ''));
        $business = htmlspecialchars($supplier['business_name'] ?? $supplier['store_name'] ?? 'Registered Business');
        $type = htmlspecialchars(ucfirst($supplier['type'] ?? 'Business'));
        $email = htmlspecialchars($supplier['email'] ?? '');
        $phone = !empty($supplier['phone']) ? htmlspecialchars($supplier['phone']) : 'Not Provided';

        $rows = [
            ['Supplier Reference Code', $code, '#1E1510'],
            ['Business / Farm Name', $business],
            ['Contact Person', $name],
            ['Supplier Category', $type],
            ['Registered Email', $email],
            ['Contact Phone', $phone],
            ['Account Status', 'Pending Verification', '#f59e0b'],
        ];

        $content = '<h2 style="margin:0 0 12px;font-size:22px;color:#96600A;text-align:center;">Welcome to Cinnamon Lanka</h2>'
            . '<p style="margin:0 0 16px;font-size:14px;line-height:1.7;color:#555;text-align:center;">Dear <strong>' . $name . '</strong>, thank you for registering as an export supplier on the '
            . htmlspecialchars(lumak_email_brand_name()) . ' platform. Your producer application has been created successfully.</p>'
            . '<table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin:20px 0;">'
            . '<tr><td align="center">'
            . '<div style="display:inline-block;padding:18px 28px;background:linear-gradient(135deg,#FDFBF8,#fff);border:2px dashed #B37812;border-radius:14px;text-align:center;">'
            . '<p style="margin:0 0 6px;font-size:11px;font-weight:700;color:#888;text-transform:uppercase;letter-spacing:0.08em;">Your Assigned Supplier Code</p>'
            . '<p style="margin:0;font-size:26px;font-weight:800;color:#96600A;letter-spacing:0.06em;">' . $code . '</p>'
            . '</div></td></tr></table>'
            . lumak_email_info_box($rows)
            . '<div style="margin:24px 0 16px; padding:18px 20px; background:#fefce8; border:1px solid #fef08a; border-radius:12px; font-size:13.5px; line-height:1.7; color:#854d0e;">'
            . '<strong>What Happens Next?</strong><br>'
            . 'Our supplier compliance team is reviewing your registered business details, National Identity / Passport, and bank information. Account verification normally takes <strong>1–2 business days</strong>. Once approved, you will receive an official notification email and your supplier portal will be activated.'
            . '</div>'
            . '<p style="margin:18px 0 16px;font-size:13.5px;line-height:1.6;color:#555;text-align:center;">You can check your application status or sign in once approved using your registered email and password.</p>'
            . lumak_email_button(lumak_email_store_url() . 'supplier/login.php', 'Go to Supplier Portal');

        return lumak_email_wrap('Supplier Account Created', $content);
    }
}

/**
 * Admin: New Supplier Registered Notification Template
 */
if (!function_exists('ezymart_supplier_admin_alert_template')) {
    function ezymart_supplier_admin_alert_template(array $supplier): string
    {
        $code = htmlspecialchars($supplier['supplier_code'] ?? 'SL-SUP-' . ($supplier['id'] ?? ''));
        $name = htmlspecialchars($supplier['full_name'] ?? $supplier['contact_person_name'] ?? 'Supplier');
        $business = htmlspecialchars($supplier['business_name'] ?? $supplier['store_name'] ?? 'Business');
        $email = htmlspecialchars($supplier['email'] ?? '');
        $phone = htmlspecialchars($supplier['phone'] ?? 'N/A');
        $district = htmlspecialchars($supplier['district'] ?? 'Sri Lanka');
        $province = !empty($supplier['province']) ? htmlspecialchars($supplier['province']) : '';
        $locationDisplay = $province !== '' ? ($district . ', ' . $province . ' Province') : $district;
        $type = htmlspecialchars(ucfirst($supplier['type'] ?? 'Business'));

        $rows = [
            ['Supplier Code', $code, '#1E1510'],
            ['Business / Enterprise', $business],
            ['Contact Person', $name],
            ['Category', $type],
            ['Email Address', $email],
            ['Phone Number', $phone],
            ['District / Province', $locationDisplay],
            ['Verification Status', 'Pending Review', '#d97706'],
        ];

        $content = '<h2 style="margin:0 0 12px;font-size:22px;color:#96600A;">New Supplier Application Received</h2>'
            . '<p style="margin:0 0 16px;font-size:14px;line-height:1.7;color:#555;">A new Sri Lankan producer / vendor has completed supplier registration on '
            . htmlspecialchars(lumak_email_brand_name()) . ' and is awaiting compliance verification.</p>'
            . lumak_email_info_box($rows)
            . '<p style="margin:18px 0 0;font-size:12px;color:#888;">Registered on ' . htmlspecialchars(date('d M Y, h:i A')) . '</p>'
            . '<div style="margin-top:20px;">'
            . lumak_email_button(lumak_email_store_url() . 'admin/suppliers.php', 'Review Application & Verify in Admin')
            . '</div>';

        return lumak_email_wrap('New Supplier Registered', $content);
    }
}

/**
 * Supplier: Account Approved & Verified Template
 */
if (!function_exists('ezymart_supplier_approval_template')) {
    function ezymart_supplier_approval_template(array $supplier, ?string $adminNotes = null): string
    {
        $name = htmlspecialchars($supplier['full_name'] ?? $supplier['contact_person_name'] ?? 'Supplier');
        $code = htmlspecialchars($supplier['supplier_code'] ?? 'SL-SUP-' . ($supplier['id'] ?? ''));
        $business = htmlspecialchars($supplier['business_name'] ?? $supplier['store_name'] ?? 'Your Enterprise');

        $rows = [
            ['Supplier Reference Code', $code, '#1E1510'],
            ['Business / Enterprise', $business],
            ['Contact Person', $name],
            ['Verification Status', 'Verified & Active', '#059669'],
            ['Effective Date', htmlspecialchars(date('d M Y'))],
        ];

        $content = '<h2 style="margin:0 0 12px;font-size:22px;color:#059669;text-align:center;">Supplier Account Approved!</h2>'
            . '<p style="margin:0 0 16px;font-size:14px;line-height:1.7;color:#555;text-align:center;">Dear <strong>' . $name . '</strong> (<strong>' . $business . '</strong>),</p>'
            . '<p style="margin:0 0 16px;font-size:14px;line-height:1.7;color:#555;text-align:center;">Congratulations! Your supplier application and verification documents have been officially <strong>approved</strong> by '
            . htmlspecialchars(lumak_email_brand_name()) . '. Your account is now fully active.</p>'
            . '<div style="margin:20px 0; padding:18px 24px; background:#f0fdf4; border:1.5px solid #86efac; border-radius:14px; text-align:center;">'
            . '<p style="margin:0 0 4px; font-size:11.5px; font-weight:700; color:#166534; text-transform:uppercase; letter-spacing:0.06em;">Account Status</p>'
            . '<p style="margin:0; font-size:24px; font-weight:800; color:#059669;">Verified Supplier</p>'
            . '<p style="margin:6px 0 0; font-size:13px; color:#166534;">Supplier Code: <strong>' . $code . '</strong></p>'
            . '</div>'
            . lumak_email_info_box($rows);

        if (!empty($adminNotes)) {
            $content .= '<p style="margin:20px 0 8px;font-size:12px;font-weight:700;color:#96600A;text-transform:uppercase;letter-spacing:0.04em;">Notes from Onboarding Desk</p>'
                . '<div style="padding:14px 18px;background:#FDFBF8;border:1px solid #FFE7D9;border-radius:10px;font-size:13.5px;line-height:1.7;color:#333;white-space:pre-wrap;">'
                . nl2br(htmlspecialchars($adminNotes)) . '</div>';
        }

        $content .= '<div style="margin:24px 0 16px; padding:18px 20px; background:#fafafa; border:1px solid #e5e7eb; border-radius:12px; font-size:13.5px; line-height:1.7; color:#374151;">'
            . '<strong>What Can You Do Now?</strong>'
            . '<ul style="margin:8px 0 0 18px; padding:0;">'
            . '<li>Access the <strong>Supplier Portal</strong> to view B2B Wholesale RFQs and commercial container inquiries.</li>'
            . '<li>Submit competitive proforma quotes for verified international buyers.</li>'
            . '<li>Manage your products, Ceylon cinnamon grade certifications, and dispatch lead times.</li>'
            . '<li>Track your sales, commissions, and bank payouts.</li>'
            . '</ul>'
            . '</div>'
            . '<p style="margin:18px 0 16px;font-size:14px;line-height:1.7;color:#555;text-align:center;">You may log in immediately using your registered email and password.</p>'
            . lumak_email_button(lumak_email_store_url() . 'supplier/login.php', 'Log In to Supplier Portal');

        return lumak_email_wrap('Supplier Account Approved', $content);
    }
}

/**
 * Supplier: Account Status Changed (Suspended, Under Review, or Rejected)
 */
if (!function_exists('ezymart_supplier_status_changed_template')) {
    function ezymart_supplier_status_changed_template(array $supplier, string $newStatus, ?string $adminNotes = null): string
    {
        $name = htmlspecialchars($supplier['full_name'] ?? $supplier['contact_person_name'] ?? 'Supplier');
        $code = htmlspecialchars($supplier['supplier_code'] ?? 'SL-SUP-' . ($supplier['id'] ?? ''));
        $business = htmlspecialchars($supplier['business_name'] ?? $supplier['store_name'] ?? 'Your Enterprise');

        $statusLabel = match (strtolower(trim($newStatus))) {
            'under_review'   => 'Under Review (Document Verification in Progress)',
            'suspended'      => 'Account Suspended',
            'rejected'       => 'Application Not Approved',
            'pending_review' => 'Pending Review',
            default          => ucfirst(str_replace('_', ' ', $newStatus))
        };

        $badgeColor = match (strtolower(trim($newStatus))) {
            'suspended', 'rejected' => '#ef4444',
            'under_review'          => '#0284c7',
            default                 => '#B37812'
        };

        $rows = [
            ['Supplier Reference Code', $code, '#1E1510'],
            ['Business / Enterprise', $business],
            ['Contact Person', $name],
            ['Updated Status', $statusLabel, $badgeColor],
        ];

        $content = '<h2 style="margin:0 0 12px;font-size:22px;color:#96600A;text-align:center;">Supplier Account Status Update</h2>'
            . '<p style="margin:0 0 16px;font-size:14px;line-height:1.7;color:#555;text-align:center;">Dear <strong>' . $name . '</strong>, your Cinnamon Lanka supplier account status has been updated by the administration team.</p>'
            . lumak_email_info_box($rows);

        if (!empty($adminNotes)) {
            $content .= '<p style="margin:20px 0 8px;font-size:12px;font-weight:700;color:#96600A;text-transform:uppercase;letter-spacing:0.04em;">Administrative Remarks</p>'
                . '<div style="padding:14px 18px;background:#FDFBF8;border:1px solid #FFE7D9;border-radius:10px;font-size:13.5px;line-height:1.7;color:#333;white-space:pre-wrap;">'
                . nl2br(htmlspecialchars($adminNotes)) . '</div>';
        }

        $content .= '<p style="margin:22px 0 16px;font-size:14px;line-height:1.7;color:#555;text-align:center;">'
            . 'If you have questions regarding this update or wish to submit updated documentation, please contact our supplier desk.'
            . '</p>'
            . lumak_email_button('mailto:' . ezymart_supplier_admin_email() . '?subject=Supplier%20Inquiry%20' . urlencode($code), 'Contact Supplier Desk');

        return lumak_email_wrap('Supplier Status Update', $content);
    }
}

/**
 * Dispatcher: Send Welcome Email to Supplier on Registration
 */
if (!function_exists('ezymart_supplier_notify_registration')) {
    function ezymart_supplier_notify_registration(array $supplier): bool
    {
        $toEmail = trim($supplier['email'] ?? '');
        if (empty($toEmail) || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $code = $supplier['supplier_code'] ?? ('SL-SUP-' . ($supplier['id'] ?? ''));
        $subject = "[{$code}] Welcome to Cinnamon Lanka - Supplier Account Created";
        $name = $supplier['full_name'] ?? $supplier['contact_person_name'] ?? 'Supplier';

        return lumak_send_html_mail(
            $toEmail,
            $name,
            $subject,
            ezymart_supplier_welcome_template($supplier)
        );
    }
}

/**
 * Dispatcher: Send New Supplier Alert to Admin
 */
if (!function_exists('ezymart_supplier_notify_admin_new')) {
    function ezymart_supplier_notify_admin_new(array $supplier): bool
    {
        $code = $supplier['supplier_code'] ?? ('SL-SUP-' . ($supplier['id'] ?? ''));
        $business = $supplier['business_name'] ?? $supplier['full_name'] ?? 'Supplier';
        $subject = "New Supplier Registration [{$code}] - {$business}";

        return lumak_send_html_mail(
            ezymart_supplier_admin_email(),
            lumak_email_brand_name() . ' Supplier Onboarding',
            $subject,
            ezymart_supplier_admin_alert_template($supplier)
        );
    }
}

/**
 * Dispatcher: Send Approval Email to Supplier
 */
if (!function_exists('ezymart_supplier_notify_approval')) {
    function ezymart_supplier_notify_approval(array $supplier, ?string $adminNotes = null): bool
    {
        $toEmail = trim($supplier['email'] ?? '');
        if (empty($toEmail) || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $code = $supplier['supplier_code'] ?? ('SL-SUP-' . ($supplier['id'] ?? ''));
        $subject = "[{$code}] Your Supplier Account Has Been Approved! - " . lumak_email_brand_name();
        $name = $supplier['full_name'] ?? $supplier['contact_person_name'] ?? 'Supplier';

        return lumak_send_html_mail(
            $toEmail,
            $name,
            $subject,
            ezymart_supplier_approval_template($supplier, $adminNotes)
        );
    }
}

/**
 * Supplier: Registration WhatsApp Number Verification OTP Sender
 * Uses WhatsApp Cloud API or configured WhatsApp Webhook when available,
 * and falls back to SMS OTP dispatch to the normalized WhatsApp number.
 */
if (!function_exists('ezymart_supplier_send_whatsapp_otp')) {
    function ezymart_supplier_send_whatsapp_otp(string $whatsappPhone, string $otp): bool
    {
        require_once __DIR__ . '/sms.php';
        require_once __DIR__ . '/../dal/SiteSettingsDAL.php';

        $normalized = ezymart_normalize_phone($whatsappPhone);
        if (!$normalized) {
            return false;
        }

        try {
            $settingsDAL = new SiteSettingsDAL();
            $all = $settingsDAL->getAll();
        } catch (Throwable $e) {
            $all = [];
        }

        $brand = function_exists('lumak_email_brand_name') ? lumak_email_brand_name() : 'Cinnamon Lanka';
        $messageText = "Your {$brand} supplier WhatsApp verification code is: {$otp}. Valid for 10 minutes.";

        // 1. WhatsApp Cloud API (Meta Graph) if configured in Site Settings
        $waPhoneId = trim((string)($all['whatsapp_cloud_phone_id'] ?? ''));
        $waToken = trim((string)($all['whatsapp_cloud_access_token'] ?? ''));
        $waTemplate = trim((string)($all['whatsapp_otp_template'] ?? ''));

        if ($waPhoneId !== '' && $waToken !== '' && function_exists('curl_init')) {
            $endpoint = 'https://graph.facebook.com/v19.0/' . rawurlencode($waPhoneId) . '/messages';
            $payload = $waTemplate !== ''
                ? [
                    'messaging_product' => 'whatsapp',
                    'to' => $normalized,
                    'type' => 'template',
                    'template' => [
                        'name' => $waTemplate,
                        'language' => ['code' => 'en'],
                        'components' => [
                            [
                                'type' => 'body',
                                'parameters' => [
                                    ['type' => 'text', 'text' => $otp],
                                ],
                            ],
                        ],
                    ],
                ]
                : [
                    'messaging_product' => 'whatsapp',
                    'to' => $normalized,
                    'type' => 'text',
                    'text' => ['preview_url' => false, 'body' => $messageText],
                ];

            $ch = curl_init($endpoint);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode($payload),
                CURLOPT_HTTPHEADER => [
                    'Authorization: Bearer ' . $waToken,
                    'Content-Type: application/json',
                ],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 15,
            ]);
            curl_exec($ch);
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($httpCode >= 200 && $httpCode < 300) {
                return true;
            }
        }

        // 2. Custom WhatsApp Webhook Gateway if configured
        $waWebhookUrl = trim((string)($all['whatsapp_otp_webhook_url'] ?? ''));
        if ($waWebhookUrl !== '' && function_exists('curl_init')) {
            $waWebhookToken = trim((string)($all['whatsapp_otp_webhook_token'] ?? ''));
            $headers = ['Content-Type: application/json'];
            if ($waWebhookToken !== '') {
                $headers[] = 'Authorization: Bearer ' . $waWebhookToken;
            }
            $ch = curl_init($waWebhookUrl);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode([
                    'channel' => 'whatsapp',
                    'to' => $normalized,
                    'otp' => $otp,
                    'message' => $messageText,
                ]),
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 15,
            ]);
            curl_exec($ch);
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($httpCode >= 200 && $httpCode < 300) {
                return true;
            }
        }

        // 3. Fallback: Notify.lk SMS dispatch to the WhatsApp mobile number
        if (function_exists('ezymart_sms_is_configured') && ezymart_sms_is_configured()) {
            if (ezymart_sms_send($normalized, $messageText, 'supplier_whatsapp_otp')) {
                return true;
            }
        }

        return false;
    }
}

/**
 * Dispatcher: General Status Update Dispatcher
 */
if (!function_exists('ezymart_supplier_notify_status_update')) {
    function ezymart_supplier_notify_status_update(array $supplier, string $newStatus, ?string $adminNotes = null): bool
    {
        if (strtolower(trim($newStatus)) === 'verified') {
            return ezymart_supplier_notify_approval($supplier, $adminNotes);
        }

        $toEmail = trim($supplier['email'] ?? '');
        if (empty($toEmail) || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $code = $supplier['supplier_code'] ?? ('SL-SUP-' . ($supplier['id'] ?? ''));
        $statusLabel = ucfirst(str_replace('_', ' ', $newStatus));
        $subject = "[{$code}] Supplier Account Status: {$statusLabel}";
        $name = $supplier['full_name'] ?? $supplier['contact_person_name'] ?? 'Supplier';

        return lumak_send_html_mail(
            $toEmail,
            $name,
            $subject,
            ezymart_supplier_status_changed_template($supplier, $newStatus, $adminNotes)
        );
    }
}
