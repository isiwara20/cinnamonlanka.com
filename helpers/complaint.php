<?php
/**
 * Complaint Management System Helpers
 * Implements SRS Section 11 (Complaint Management System)
 * 11.1 Complaint Categories & 11.3 Complaint Statuses
 */

/**
 * All 9 Complaint Statuses (SRS 11.3)
 * @return array<string, array{label:string,badge_bg:string,badge_color:string,icon:string,desc:string}>
 */
function lumak_complaint_statuses(): array {
    return [
        'new' => [
            'label' => 'New Complaint',
            'badge_bg' => '#fef3c7',
            'badge_color' => '#d97706',
            'icon' => 'fa-bell',
            'desc' => 'Newly submitted complaint awaiting initial intake review'
        ],
        'under_review' => [
            'label' => 'Under Review',
            'badge_bg' => '#e0f2fe',
            'badge_color' => '#0284c7',
            'icon' => 'fa-search',
            'desc' => 'Support team is reviewing complaint details and order history'
        ],
        'waiting_supplier' => [
            'label' => 'Waiting for Supplier Response',
            'badge_bg' => '#fef9c3',
            'badge_color' => '#854d0e',
            'icon' => 'fa-store',
            'desc' => 'Inquiry dispatched to supplier; awaiting supplier explanation'
        ],
        'waiting_customer' => [
            'label' => 'Waiting for Customer Response',
            'badge_bg' => '#f3e8ff',
            'badge_color' => '#7e22ce',
            'icon' => 'fa-user-clock',
            'desc' => 'Additional photographs or clarification requested from customer'
        ],
        'investigation' => [
            'label' => 'Investigation',
            'badge_bg' => '#ffedd5',
            'badge_color' => '#c2410c',
            'icon' => 'fa-microscope',
            'desc' => 'Active courier waybill and packaging quality investigation underway'
        ],
        'refund_processing' => [
            'label' => 'Refund Processing',
            'badge_bg' => '#ccfbf1',
            'badge_color' => '#0f766e',
            'icon' => 'fa-hand-holding-usd',
            'desc' => 'Refund authorized; finance team processing disbursement'
        ],
        'resolved' => [
            'label' => 'Resolved',
            'badge_bg' => '#dcfce7',
            'badge_color' => '#15803d',
            'icon' => 'fa-check-circle',
            'desc' => 'Dispute resolved with customer agreement and settled outcome'
        ],
        'rejected' => [
            'label' => 'Rejected',
            'badge_bg' => '#fee2e2',
            'badge_color' => '#b91c1c',
            'icon' => 'fa-times-circle',
            'desc' => 'Complaint rejected based on evidence and marketplace policy'
        ],
        'closed' => [
            'label' => 'Closed',
            'badge_bg' => '#f1f5f9',
            'badge_color' => '#475569',
            'icon' => 'fa-archive',
            'desc' => 'Case officially closed and archived'
        ],
    ];
}

/**
 * All 8 Complaint Categories (SRS 11.1)
 * @return array<string, array{label:string,icon:string}>
 */
function lumak_complaint_categories(): array {
    return [
        'product_not_received' => [
            'label' => 'Product Not Received',
            'icon' => 'fa-box-open'
        ],
        'damaged_product' => [
            'label' => 'Damaged Product',
            'icon' => 'fa-heart-broken'
        ],
        'wrong_product' => [
            'label' => 'Wrong Product Received',
            'icon' => 'fa-exchange-alt'
        ],
        'quality_issue' => [
            'label' => 'Product Quality Issue',
            'icon' => 'fa-award'
        ],
        'delivery_delay' => [
            'label' => 'Delivery Delay',
            'icon' => 'fa-shipping-fast'
        ],
        'supplier_unresponsive' => [
            'label' => 'Supplier Not Responding',
            'icon' => 'fa-comment-slash'
        ],
        'refund_request' => [
            'label' => 'Refund Request',
            'icon' => 'fa-undo'
        ],
        'other' => [
            'label' => 'Other Issues',
            'icon' => 'fa-question-circle'
        ],
    ];
}

function lumak_get_complaint_status_info(string $status): array {
    $statuses = lumak_complaint_statuses();
    $key = strtolower(trim($status));
    return $statuses[$key] ?? [
        'label' => ucwords(str_replace('_', ' ', $key)),
        'badge_bg' => '#f1f5f9',
        'badge_color' => '#475569',
        'icon' => 'fa-info-circle',
        'desc' => 'Complaint status updated'
    ];
}

function lumak_get_complaint_category_label(string $category): string {
    $categories = lumak_complaint_categories();
    $key = strtolower(trim($category));
    return $categories[$key]['label'] ?? ucwords(str_replace('_', ' ', $key));
}
