<?php
/**
 * B2B Wholesale RFQ Notifications Helper
 * Handles automated emails to buyers, admin export desk, and suppliers on RFQ lifecycle events:
 * 1. Customer submissions (Buyer confirmation + Admin alert)
 * 2. Supplier proforma quotes (Admin notification)
 * 3. Admin status updates & quotations (Buyer notification)
 */

require_once __DIR__ . '/email.php';

if (!function_exists('ezymart_rfq_admin_email')) {
    function ezymart_rfq_admin_email(): string
    {
        return defined('STORE_EMAIL') && !empty(STORE_EMAIL) ? STORE_EMAIL : 'info@cinnamonlanka.com';
    }
}

/**
 * Format status label for human-readable display
 */
if (!function_exists('ezymart_rfq_format_status')) {
    function ezymart_rfq_format_status(string $status): string
    {
        return match (strtolower(trim($status))) {
            'submitted', 'pending' => 'Inquiry Received (Under Review)',
            'under_review'         => 'Assigned to Export Desk / Under Review',
            'quoted'               => 'Official Proforma Quote Ready',
            'accepted'             => 'Quote Accepted (Commercial Order Processing)',
            'ordered'              => 'Commercial Order Confirmed',
            'rejected', 'declined' => 'Inquiry Declined / Closed',
            default                => ucfirst($status)
        };
    }
}

/**
 * Buyer: RFQ Submission Confirmation Email Template
 */
if (!function_exists('ezymart_rfq_customer_confirmation_template')) {
    function ezymart_rfq_customer_confirmation_template(array $rfq): string
    {
        $buyerName = htmlspecialchars($rfq['buyer_name'] ?? $rfq['full_name'] ?? 'Valued Partner');
        $rfqNum = htmlspecialchars($rfq['rfq_number'] ?? 'RFQ-' . ($rfq['id'] ?? ''));
        $product = htmlspecialchars($rfq['product_name'] ?? $rfq['product_interest'] ?? $rfq['catalog_product_name'] ?? 'Pure Ceylon Cinnamon');
        $qty = htmlspecialchars($rfq['target_quantity'] ?? $rfq['estimated_quantity'] ?? 'Bulk Commercial');
        $country = htmlspecialchars($rfq['country'] ?? 'International');
        $port = !empty($rfq['destination_port']) ? htmlspecialchars($rfq['destination_port']) : 'Standard CIF/FOB Delivery';

        $rows = [
            ['RFQ Reference', $rfqNum, '#1E1510'],
            ['Product Interest', $product],
            ['Estimated Volume', $qty],
            ['Destination / Delivery', $port],
            ['Country of Destination', $country],
            ['Current Status', ezymart_rfq_format_status('submitted'), '#B37812'],
        ];

        if (!empty($rfq['target_price'])) {
            $currency = htmlspecialchars($rfq['currency'] ?? 'USD');
            $rows[] = ['Target Price', $currency . ' ' . number_format((float)$rfq['target_price'], 2)];
        }

        $content = '<h2 style="margin:0 0 12px;font-size:22px;color:#96600A;text-align:center;">Wholesale RFQ Received</h2>'
            . '<p style="margin:0 0 16px;font-size:14px;line-height:1.7;color:#555;text-align:center;">Hi <strong>' . $buyerName . '</strong>, thank you for choosing '
            . htmlspecialchars(lumak_email_brand_name()) . '. Your B2B wholesale quotation request has been officially received by our international trade desk.</p>'
            . '<table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin:20px 0;">'
            . '<tr><td align="center">'
            . '<div style="display:inline-block;padding:18px 28px;background:linear-gradient(135deg,#FDFBF8,#fff);border:2px dashed #B37812;border-radius:14px;text-align:center;">'
            . '<p style="margin:0 0 6px;font-size:11px;font-weight:700;color:#888;text-transform:uppercase;letter-spacing:0.08em;">Your Wholesale RFQ Number</p>'
            . '<p style="margin:0;font-size:26px;font-weight:800;color:#96600A;letter-spacing:0.06em;">' . $rfqNum . '</p>'
            . '</div></td></tr></table>'
            . lumak_email_info_box($rows);

        if (!empty($rfq['specifications'])) {
            $content .= '<p style="margin:20px 0 8px;font-size:12px;font-weight:700;color:#96600A;text-transform:uppercase;letter-spacing:0.04em;">Your Specifications & Requirements</p>'
                . '<div style="padding:14px 18px;background:#FDFBF8;border:1px solid #FFE7D9;border-radius:10px;font-size:13.5px;line-height:1.7;color:#333;white-space:pre-wrap;">'
                . nl2br(htmlspecialchars($rfq['specifications'])) . '</div>';
        }

        $content .= '<p style="margin:22px 0 16px;font-size:14px;line-height:1.7;color:#555;text-align:center;">'
            . 'Our export specialists and verified Sri Lankan spice producers are reviewing your inquiry. We will provide an official proforma quote and commercial terms via email within <strong>24–48 business hours</strong>.'
            . '</p>'
            . lumak_email_button(lumak_email_store_url() . 'contact.php', 'Contact Trade Desk');

        return lumak_email_wrap('Wholesale RFQ Confirmation', $content);
    }
}

/**
 * Admin: New RFQ Alert Email Template
 */
if (!function_exists('ezymart_rfq_admin_new_inquiry_template')) {
    function ezymart_rfq_admin_new_inquiry_template(array $rfq): string
    {
        $buyerName = htmlspecialchars($rfq['buyer_name'] ?? $rfq['full_name'] ?? 'Buyer');
        $rfqNum = htmlspecialchars($rfq['rfq_number'] ?? 'RFQ-' . ($rfq['id'] ?? ''));
        $company = !empty($rfq['company_name']) ? htmlspecialchars($rfq['company_name']) : 'Not Specified';
        $email = htmlspecialchars($rfq['email'] ?? '');
        $phone = !empty($rfq['phone']) ? htmlspecialchars($rfq['phone']) : 'Not Provided';
        $country = htmlspecialchars($rfq['country'] ?? 'Global');
        $product = htmlspecialchars($rfq['product_name'] ?? $rfq['product_interest'] ?? $rfq['catalog_product_name'] ?? 'Ceylon Cinnamon Product');
        $qty = htmlspecialchars($rfq['target_quantity'] ?? $rfq['estimated_quantity'] ?? 'Bulk');
        $port = !empty($rfq['destination_port']) ? htmlspecialchars($rfq['destination_port']) : 'Standard CIF/FOB';

        $rows = [
            ['RFQ Reference', $rfqNum, '#1E1510'],
            ['Buyer Name', $buyerName],
            ['Company', $company],
            ['Country', $country],
            ['Email Address', $email],
            ['Phone Number', $phone],
            ['Product Interest', $product],
            ['Required Quantity', $qty . (!empty($rfq['unit']) && !str_contains((string)$qty, (string)$rfq['unit']) ? ' ' . htmlspecialchars($rfq['unit']) : '')],
            ['Destination Port', $port],
        ];

        if (!empty($rfq['target_price'])) {
            $currency = htmlspecialchars($rfq['currency'] ?? 'USD');
            $rows[] = ['Buyer Target Price', $currency . ' ' . number_format((float)$rfq['target_price'], 2)];
        }
        if (!empty($rfq['packaging_requirements'])) {
            $rows[] = ['Packaging Preferences', htmlspecialchars($rfq['packaging_requirements'])];
        }

        $content = '<h2 style="margin:0 0 12px;font-size:22px;color:#96600A;">New B2B Wholesale RFQ</h2>'
            . '<p style="margin:0 0 16px;font-size:14px;line-height:1.7;color:#555;">An international buyer submitted a new wholesale quote inquiry on '
            . htmlspecialchars(lumak_email_brand_name()) . '.</p>'
            . lumak_email_info_box($rows);

        if (!empty($rfq['specifications'])) {
            $content .= '<p style="margin:18px 0 8px;font-size:12px;font-weight:700;color:#96600A;text-transform:uppercase;letter-spacing:0.04em;">Buyer Specifications & Notes</p>'
                . '<div style="padding:16px 18px;background:#FDFBF8;border:1px solid #FFE7D9;border-radius:12px;font-size:14px;line-height:1.75;color:#333;white-space:pre-wrap;">'
                . nl2br(htmlspecialchars($rfq['specifications'])) . '</div>';
        }

        $content .= '<p style="margin:18px 0 0;font-size:12px;color:#888;">Submitted on ' . htmlspecialchars(date('d M Y, h:i A')) . '</p>'
            . '<div style="margin-top:20px;">'
            . lumak_email_button(lumak_email_store_url() . 'admin/rfq.php', 'Review RFQ in Admin Dashboard')
            . '</div>';

        return lumak_email_wrap('New Wholesale RFQ Alert', $content);
    }
}

/**
 * Buyer: RFQ Status & Official Proforma Quote Email Template
 */
if (!function_exists('ezymart_rfq_customer_status_template')) {
    function ezymart_rfq_customer_status_template(array $rfq, string $newStatus, ?string $adminNotes = null): string
    {
        $buyerName = htmlspecialchars($rfq['buyer_name'] ?? $rfq['full_name'] ?? 'Valued Buyer');
        $rfqNum = htmlspecialchars($rfq['rfq_number'] ?? 'RFQ-' . ($rfq['id'] ?? ''));
        $product = htmlspecialchars($rfq['product_name'] ?? $rfq['product_interest'] ?? $rfq['catalog_product_name'] ?? 'Ceylon Cinnamon Product');
        $qty = htmlspecialchars($rfq['target_quantity'] ?? $rfq['estimated_quantity'] ?? 'Bulk');
        $statusFormatted = ezymart_rfq_format_status($newStatus);

        $badgeColor = match (strtolower(trim($newStatus))) {
            'quoted'               => '#059669',
            'accepted', 'ordered'  => '#10b981',
            'rejected', 'declined' => '#ef4444',
            default                => '#B37812'
        };

        $rows = [
            ['RFQ Reference', $rfqNum, '#1E1510'],
            ['Product', $product],
            ['Quantity', $qty],
            ['Status Update', $statusFormatted, $badgeColor],
        ];

        // If a proforma quote is ready
        $quoteBox = '';
        if (strtolower(trim($newStatus)) === 'quoted' && !empty($rfq['quoted_price'])) {
            $currency = htmlspecialchars($rfq['quoted_currency'] ?? $rfq['currency'] ?? 'USD');
            $unit = !empty($rfq['quoted_unit']) ? htmlspecialchars($rfq['quoted_unit']) : (!empty($rfq['unit']) ? htmlspecialchars($rfq['unit']) : 'kg');
            $priceFormatted = $currency . ' ' . number_format((float)$rfq['quoted_price'], 2);
            $leadTime = !empty($rfq['quoted_lead_time']) ? htmlspecialchars($rfq['quoted_lead_time']) : '10-14 business days';
            $qtNumber = !empty($rfq['quotation_number']) ? htmlspecialchars($rfq['quotation_number']) : '';
            $deliveryTerms = !empty($rfq['delivery_terms']) ? htmlspecialchars($rfq['delivery_terms']) : '';
            $validUntil = !empty($rfq['valid_until']) ? htmlspecialchars($rfq['valid_until']) : '';

            if ($qtNumber !== '') {
                $rows[] = ['Quotation Reference', $qtNumber, '#059669'];
            }
            $rows[] = ['Official Quoted Price', $priceFormatted . ' (' . $unit . ')', '#059669'];
            if ($deliveryTerms !== '') {
                $rows[] = ['Delivery / Incoterms', $deliveryTerms];
            }
            $rows[] = ['Estimated Lead Time', $leadTime];
            if ($validUntil !== '') {
                $rows[] = ['Quote Valid Until', $validUntil];
            }

            $quoteBox = '<div style="margin:20px 0; padding:18px 24px; background:#f0fdf4; border:1.5px solid #86efac; border-radius:14px; text-align:center;">'
                . '<p style="margin:0 0 4px; font-size:11.5px; font-weight:700; color:#166534; text-transform:uppercase; letter-spacing:0.06em;">Official Proforma Quotation' . ($qtNumber !== '' ? ' (' . $qtNumber . ')' : '') . '</p>'
                . '<p style="margin:0; font-size:28px; font-weight:800; color:#059669;">' . $priceFormatted . ' <span style="font-size:14px; font-weight:600; color:#374151;">/ ' . $unit . '</span></p>'
                . '<p style="margin:6px 0 0; font-size:12.5px; color:#166534;">Dispatch / Lead Time: <strong>' . $leadTime . '</strong>' . ($deliveryTerms !== '' ? ' &bull; ' . $deliveryTerms : '') . '</p>'
                . '</div>';
        }

        $notesHtml = '';
        $effectiveNotes = $adminNotes ?: ($rfq['quoted_notes'] ?? '');
        if (!empty($effectiveNotes)) {
            $notesHtml = '<p style="margin:20px 0 8px;font-size:12px;font-weight:700;color:#96600A;text-transform:uppercase;letter-spacing:0.04em;">Export Desk & Commercial Terms</p>'
                . '<div style="padding:14px 18px;background:#FDFBF8;border:1px solid #FFE7D9;border-radius:10px;font-size:13.5px;line-height:1.7;color:#333;white-space:pre-wrap;">'
                . nl2br(htmlspecialchars($effectiveNotes)) . '</div>';
        }

        $content = '<h2 style="margin:0 0 12px;font-size:22px;color:#96600A;text-align:center;">Wholesale RFQ Update</h2>'
            . '<p style="margin:0 0 16px;font-size:14px;line-height:1.7;color:#555;text-align:center;">Hi <strong>' . $buyerName . '</strong>, here is an official update regarding your wholesale inquiry <strong>' . $rfqNum . '</strong> from '
            . htmlspecialchars(lumak_email_brand_name()) . '.</p>'
            . $quoteBox
            . lumak_email_info_box($rows)
            . $notesHtml
            . '<p style="margin:22px 0 16px;font-size:14px;line-height:1.7;color:#555;text-align:center;">'
            . 'To proceed with this quotation, request formal Proforma Invoices, or modify terms, please reply directly to this email or contact our trade desk via WhatsApp / phone.'
            . '</p>'
            . lumak_email_button('mailto:' . ezymart_rfq_admin_email() . '?subject=Re: RFQ ' . urlencode($rfqNum), 'Reply to Export Desk');

        return lumak_email_wrap('RFQ Status Update', $content);
    }
}

/**
 * Admin: Supplier Submitted Quote Alert Email Template
 */
if (!function_exists('ezymart_rfq_admin_supplier_quote_template')) {
    function ezymart_rfq_admin_supplier_quote_template(array $rfq, array $quoteData): string
    {
        $rfqNum = htmlspecialchars($rfq['rfq_number'] ?? 'RFQ-' . ($rfq['id'] ?? ''));
        $buyerName = htmlspecialchars($rfq['buyer_name'] ?? $rfq['full_name'] ?? 'Buyer');
        $supplierName = htmlspecialchars($rfq['supplier_name'] ?? 'Verified Supplier');
        $currency = htmlspecialchars($rfq['currency'] ?? 'USD');
        $price = $currency . ' ' . number_format((float)($quoteData['quoted_price'] ?? 0), 2);
        $leadTime = htmlspecialchars($quoteData['quoted_lead_time'] ?? '14 Business Days');

        $rows = [
            ['RFQ Reference', $rfqNum, '#1E1510'],
            ['Buyer', $buyerName],
            ['Supplier', $supplierName],
            ['Quoted Price', $price, '#059669'],
            ['Estimated Lead Time', $leadTime],
        ];

        $content = '<h2 style="margin:0 0 12px;font-size:22px;color:#96600A;">Supplier Wholesale Quote Submitted</h2>'
            . '<p style="margin:0 0 16px;font-size:14px;line-height:1.7;color:#555;">Supplier <strong>' . $supplierName . '</strong> has submitted official wholesale pricing for inquiry <strong>' . $rfqNum . '</strong>.</p>'
            . lumak_email_info_box($rows);

        if (!empty($quoteData['supplier_notes'])) {
            $content .= '<p style="margin:18px 0 8px;font-size:12px;font-weight:700;color:#96600A;text-transform:uppercase;letter-spacing:0.04em;">Supplier Terms & Notes</p>'
                . '<div style="padding:14px 18px;background:#FDFBF8;border:1px solid #FFE7D9;border-radius:10px;font-size:13.5px;line-height:1.7;color:#333;white-space:pre-wrap;">'
                . nl2br(htmlspecialchars($quoteData['supplier_notes'])) . '</div>';
        }

        $content .= '<div style="margin-top:20px;">'
            . lumak_email_button(lumak_email_store_url() . 'admin/rfq.php', 'Review Quote in Admin Dashboard')
            . '</div>';

        return lumak_email_wrap('Supplier Quote Submitted', $content);
    }
}

/**
 * Dispatcher: Notify Buyer on RFQ Creation
 */
if (!function_exists('ezymart_rfq_notify_buyer_creation')) {
    function ezymart_rfq_notify_buyer_creation(array $rfq): bool
    {
        $toEmail = trim($rfq['email'] ?? '');
        if (empty($toEmail) || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $rfqNum = $rfq['rfq_number'] ?? 'RFQ-' . ($rfq['id'] ?? '');
        $subject = "[{$rfqNum}] Wholesale Quote Request Received - " . lumak_email_brand_name();
        $buyerName = $rfq['buyer_name'] ?? $rfq['full_name'] ?? 'Buyer';

        return lumak_send_html_mail(
            $toEmail,
            $buyerName,
            $subject,
            ezymart_rfq_customer_confirmation_template($rfq)
        );
    }
}

/**
 * Dispatcher: Notify Admin on New RFQ Creation
 */
if (!function_exists('ezymart_rfq_notify_admin_creation')) {
    function ezymart_rfq_notify_admin_creation(array $rfq): bool
    {
        $rfqNum = $rfq['rfq_number'] ?? 'RFQ-' . ($rfq['id'] ?? '');
        $company = !empty($rfq['company_name']) ? $rfq['company_name'] : ($rfq['buyer_name'] ?? 'Buyer');
        $country = $rfq['country'] ?? 'Global';
        $subject = "New B2B Wholesale RFQ [{$rfqNum}] - {$company} ({$country})";

        return lumak_send_html_mail(
            ezymart_rfq_admin_email(),
            lumak_email_brand_name() . ' Export Desk',
            $subject,
            ezymart_rfq_admin_new_inquiry_template($rfq)
        );
    }
}

/**
 * Dispatcher: Notify Buyer on Status Update or Quotation
 */
if (!function_exists('ezymart_rfq_notify_buyer_status_update')) {
    function ezymart_rfq_notify_buyer_status_update(array $rfq, string $newStatus, ?string $adminNotes = null): bool
    {
        $toEmail = trim($rfq['email'] ?? '');
        if (empty($toEmail) || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $rfqNum = $rfq['rfq_number'] ?? 'RFQ-' . ($rfq['id'] ?? '');
        $statusFormatted = ezymart_rfq_format_status($newStatus);
        $subject = "[{$rfqNum}] Update on Wholesale Inquiry: {$statusFormatted}";
        $buyerName = $rfq['buyer_name'] ?? $rfq['full_name'] ?? 'Buyer';

        return lumak_send_html_mail(
            $toEmail,
            $buyerName,
            $subject,
            ezymart_rfq_customer_status_template($rfq, $newStatus, $adminNotes)
        );
    }
}

/**
 * Dispatcher: Notify Admin on Supplier Quote
 */
if (!function_exists('ezymart_rfq_notify_admin_supplier_quote')) {
    function ezymart_rfq_notify_admin_supplier_quote(array $rfq, array $quoteData): bool
    {
        $rfqNum = $rfq['rfq_number'] ?? 'RFQ-' . ($rfq['id'] ?? '');
        $supplier = $rfq['supplier_name'] ?? 'Verified Supplier';
        $subject = "[{$rfqNum}] Supplier Quote Submitted by {$supplier}";

        return lumak_send_html_mail(
            ezymart_rfq_admin_email(),
            lumak_email_brand_name() . ' Export Desk',
            $subject,
            ezymart_rfq_admin_supplier_quote_template($rfq, $quoteData)
        );
    }
}
