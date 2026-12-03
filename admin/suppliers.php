<?php
/**
 * Admin Suppliers Management
 * Implements SRS Supplier verification, document review, status tracking, and commission configuration.
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/SupplierDAL.php';

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

$supplierDAL = new SupplierDAL();
$currentPage = 'suppliers';
$adminName = $_SESSION['user_name'] ?? 'Admin';

$message = '';
$messageType = '';
if (function_exists('admin_flash_consume')) {
    $flash = admin_flash_consume();
    if ($flash['message'] !== '') {
        $message = $flash['message'];
        $messageType = $flash['type'];
    }
}

// Handle status & commission updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $supplierId = (int)($_POST['supplier_id'] ?? 0);
    $status = trim($_POST['status'] ?? 'pending_review');
    $allowedStatuses = ['verified', 'under_review', 'pending_review', 'suspended', 'rejected'];
    if (!in_array($status, $allowedStatuses, true)) {
        $status = 'pending_review';
    }
    $commissionRate = is_numeric($_POST['commission_rate'] ?? null) ? (float)$_POST['commission_rate'] : 1.00;
    $notes = trim($_POST['admin_notes'] ?? '');

    if ($supplierId > 0) {
        try {
            $oldSupplier = $supplierDAL->getById($supplierId);
            $oldStatus = $oldSupplier['status'] ?? '';

            // Handle optional document uploads by admin
            require_once __DIR__ . '/../controllers/SupplierAuthController.php';
            $docUpdates = [];
            $uploadErrors = [];
            $upErr = null;
            $upNic = handleSupplierFileUpload('admin_nic_doc', 'nic', $upErr);
            if ($upNic) $docUpdates['nic_doc_front'] = $upNic;
            elseif ($upErr) $uploadErrors[] = $upErr;

            $upErr = null;
            $upBr = handleSupplierFileUpload('admin_br_doc', 'br', $upErr);
            if ($upBr) $docUpdates['br_certificate_path'] = $upBr;
            elseif ($upErr) $uploadErrors[] = $upErr;

            $upErr = null;
            $upBank = handleSupplierFileUpload('admin_bank_doc', 'bank', $upErr);
            if ($upBank) $docUpdates['bank_document_path'] = $upBank;
            elseif ($upErr) $uploadErrors[] = $upErr;

            if (!empty($docUpdates)) {
                $supplierDAL->updateProfile($supplierId, $docUpdates);
            }

            $ok = $supplierDAL->updateStatus($supplierId, $status, $notes, $commissionRate);
            if ($ok) {
                $message = "Supplier status updated to " . strtoupper(str_replace('_', ' ', $status));
                if (!empty($docUpdates)) {
                    $message .= " and new verification document(s) saved.";
                }
                if (!empty($uploadErrors)) {
                    $message .= " (Document upload warning: " . implode(' ', $uploadErrors) . ")";
                }
                $messageType = 'success';

                // Queue notification email after redirect so session flash is preserved and UI doesn't stall
                $updatedSupplier = $supplierDAL->getById($supplierId);
                if ($updatedSupplier && $status !== $oldStatus) {
                    require_once __DIR__ . '/../helpers/supplier_notifications.php';
                    require_once __DIR__ . '/../services/AsyncMailQueue.php';
                    $supCopy = $updatedSupplier;
                    $statusCopy = $status;
                    $notesCopy = $notes;
                    AsyncMailQueue::add(function () use ($supCopy, $statusCopy, $notesCopy) {
                        ezymart_supplier_notify_status_update($supCopy, $statusCopy, $notesCopy);
                    });
                    if ($status === 'verified') {
                        $message .= ". Approval email sent to supplier.";
                    }
                }
            } else {
                $message = "Failed to update supplier status." . (!empty($uploadErrors) ? ' ' . implode(' ', $uploadErrors) : '');
                $messageType = 'error';
            }
        } catch (\Throwable $e) {
            $message = "Supplier verification update failed: " . $e->getMessage();
            $messageType = 'error';
        }
    } else {
        $message = "Invalid supplier record selected.";
        $messageType = 'error';
    }

    $redirectQuery = [];
    if (!empty($_GET['status']) && $_GET['status'] !== 'all') {
        $redirectQuery['status'] = (string)$_GET['status'];
    }
    if (function_exists('admin_flash_set')) {
        admin_flash_set($messageType, $message);
    }
    $redirectUrl = BASE_URL . 'admin/suppliers.php' . ($redirectQuery !== [] ? ('?' . http_build_query($redirectQuery)) : '');
    header('Location: ' . $redirectUrl);
    if (class_exists('AsyncMailQueue', false)) {
        AsyncMailQueue::flushAfterRedirect();
    }
    exit;
}

$statusFilter = $_GET['status'] ?? 'all';
$suppliers = $supplierDAL->getAll($statusFilter);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Favicon -->
    <link rel="icon" type="image/png" sizes="64x64" href="<?php echo BASE_URL; ?>assets/images/favicon.png">
    <link rel="shortcut icon" href="<?php echo BASE_URL; ?>assets/images/favicon.png" type="image/png">
    <link rel="apple-touch-icon" href="<?php echo BASE_URL; ?>assets/images/favicon.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Suppliers Management - Admin | Cinnamon Lanka</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --cl-gold: #B37812; --cl-dark: #1E1510; }
        .cl-badge { padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; display: inline-block; }
        .badge-verified { background: #dcfce7; color: #15803d; }
        .badge-pending { background: #fef3c7; color: #b45309; }
        .badge-review { background: #e0f2fe; color: #0369a1; }
        .badge-suspended { background: #fee2e2; color: #b91c1c; }
        .filter-btn { padding: 8px 16px; border-radius: 20px; text-decoration: none; font-size: 13px; font-weight: 500; color: #64748b; background: #fff; border: 1px solid #e2e8f0; transition: all 0.2s; }
        .filter-btn.active { background: var(--admin-btn-color, #B37812); color: #fff; border-color: var(--admin-btn-color, #B37812); }
        .supplier-row { cursor: pointer; transition: background 0.15s ease; }
        .supplier-row:hover { background-color: #f8fafc !important; }

        /* Full Supplier Details & Documents Modal Overlay */
        .sup-modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(15, 23, 42, 0.78);
            backdrop-filter: blur(5px);
            z-index: 10000;
            align-items: flex-start;
            justify-content: center;
            padding: 24px 16px;
            box-sizing: border-box;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
        }
        .sup-modal-card {
            background: #ffffff;
            border-radius: 16px;
            max-width: 900px;
            width: 100%;
            margin: auto;
            box-shadow: 0 25px 60px rgba(0,0,0,0.35);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            animation: supModalZoom 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        }
        @keyframes supModalZoom {
            from { opacity: 0; transform: scale(0.95) translateY(14px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }
        .sup-modal-header {
            background: linear-gradient(135deg, #1E1510 0%, #2A1D16 55%, #992E00 100%);
            padding: 22px 28px;
            color: #ffffff;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
        }
        .sup-modal-close {
            background: rgba(255,255,255,0.14);
            border: none;
            color: #ffffff;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.2s;
        }
        .sup-modal-close:hover { background: rgba(255,255,255,0.28); }
        .sup-modal-body {
            padding: 24px 28px 30px;
            max-height: calc(85vh - 76px);
            overflow-y: auto;
            box-sizing: border-box;
        }
        .sup-section-title {
            font-size: 12.5px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            font-weight: 700;
            color: #475569;
            margin: 18px 0 12px;
            display: flex;
            align-items: center;
            gap: 8px;
            border-bottom: 1px solid #f1f5f9;
            padding-bottom: 6px;
        }
        .sup-section-title:first-child { margin-top: 0; }
        .sup-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 12px;
            margin-bottom: 16px;
        }
        .sup-info-cell {
            background: #fbfbfb;
            border: 1px solid #f1f5f9;
            border-radius: 8px;
            padding: 10px 14px;
        }
        .sup-info-cell span {
            display: block;
            font-size: 10.5px;
            color: #78716c;
            text-transform: uppercase;
            font-weight: 600;
            margin-bottom: 3px;
        }
        .sup-info-cell strong {
            display: block;
            color: #1c1917;
            font-size: 13px;
            word-break: break-all;
        }
        .sup-doc-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 14px;
            margin-bottom: 22px;
        }
        .sup-doc-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 14px 16px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 12px;
            transition: all 0.2s ease;
        }
        .sup-doc-card.has-doc { border-color: #cbd5e1; background: #fafbfc; }
        .sup-doc-card.no-doc { background: #f8fafc; border-style: dashed; opacity: 0.75; }
        .sup-doc-icon {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
        }
        .sup-doc-icon.pdf { background: #fee2e2; color: #dc2626; }
        .sup-doc-icon.img { background: #dbeafe; color: #2563eb; }
        .sup-doc-icon.none { background: #f1f5f9; color: #94a3b8; }
        .sup-doc-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 6px;
            font-size: 12.5px;
            font-weight: 600;
            text-decoration: none;
            background: var(--admin-btn-color, #B37812);
            color: #ffffff;
            border: none;
            cursor: pointer;
            transition: opacity 0.2s;
        }
        .sup-doc-btn:hover { opacity: 0.9; color: #ffffff; }
        .sup-quick-badge-btn {
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: transform 0.15s, opacity 0.15s;
        }
        .sup-quick-badge-btn:hover { transform: translateY(-1px); opacity: 0.95; }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php require_once __DIR__ . '/partials/sidebar.php'; ?>

        <main class="main-content">
            <?php require_once __DIR__ . '/partials/topbar.php'; ?>

            <div class="dashboard-content" style="padding: 24px;">
                <?php if ($message): ?>
                    <div style="background:<?php echo $messageType === 'success' ? '#f0fdf4' : '#fef2f2'; ?>; border:1px solid <?php echo $messageType === 'success' ? '#bbf7d0' : '#fecaca'; ?>; color:<?php echo $messageType === 'success' ? '#166534' : '#991b1b'; ?>; padding:12px 18px; border-radius:8px; margin-bottom:20px;">
                        <i class="fas <?php echo $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <div class="page-header-flex" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                    <div>
                        <h2 style="font-size:22px; font-weight:700; color:#1E1510; margin:0;">Sri Lankan Export Suppliers</h2>
                        <p style="font-size:13px; color:#64748b; margin-top:2px;">Verify business credentials, bank accounts and monitor seller status</p>
                    </div>
                    <div class="supplier-filters-bar" style="display:flex; gap:8px;">
                        <a href="suppliers.php?status=all" class="filter-btn <?php echo $statusFilter === 'all' ? 'active' : ''; ?>">All Suppliers</a>
                        <a href="suppliers.php?status=pending_review" class="filter-btn <?php echo $statusFilter === 'pending_review' ? 'active' : ''; ?>">Pending Review</a>
                        <a href="suppliers.php?status=verified" class="filter-btn <?php echo $statusFilter === 'verified' ? 'active' : ''; ?>">Verified</a>
                        <a href="suppliers.php?status=suspended" class="filter-btn <?php echo $statusFilter === 'suspended' ? 'active' : ''; ?>">Suspended</a>
                    </div>
                </div>

                <div class="table-card" style="background:#fff; border-radius:12px; box-shadow:0 1px 3px rgba(0,0,0,0.06);">
                    <table id="suppliersTable" class="data-table" style="width:100%; border-collapse:collapse; font-size:13.5px; text-align:left;">
                            <thead>
                                <tr style="background:#f8fafc; border-bottom:1px solid #e2e8f0; color:#475569;">
                                    <th style="padding:14px 18px;">Supplier Code</th>
                                    <th style="padding:14px 18px;">Store / Business Name</th>
                                    <th style="padding:14px 18px;">Contact & Region</th>
                                    <th style="padding:14px 18px;">Documents</th>
                                    <th style="padding:14px 18px;">Bank Account</th>
                                    <th style="padding:14px 18px;">Comm. Rate</th>
                                    <th style="padding:14px 18px;">Status</th>
                                    <th style="padding:14px 18px; text-align:right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($suppliers)): ?>
                                    <tr>
                                        <td colspan="8" style="text-align:center; padding:40px; color:#94a3b8;">
                                            <i class="fas fa-handshake" style="font-size:36px; margin-bottom:10px;"></i>
                                            <p>No suppliers matching this filter.</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($suppliers as $s): ?>
                                        <?php
                                        $nicDoc = $s['nic_doc_front'] ?? $s['nic_document_path'] ?? '';
                                        $brDoc = $s['br_certificate_path'] ?? $s['br_certificate'] ?? '';
                                        $bankDoc = $s['bank_document_path'] ?? $s['bank_document'] ?? '';
                                        $s['nic_doc_resolved'] = $nicDoc;
                                        $s['br_doc_resolved'] = $brDoc;
                                        $s['bank_doc_resolved'] = $bankDoc;
                                        $jsonSupplier = htmlspecialchars(json_encode($s, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8');
                                        ?>
                                        <tr class="supplier-row" onclick="handleSupplierRowClick(event, <?php echo $jsonSupplier; ?>)" style="border-bottom:1px solid #f1f5f9;">
                                            <td style="padding:14px 18px;">
                                                <strong style="color:var(--admin-btn-color, #B37812); font-family:monospace;"><?php echo htmlspecialchars($s['supplier_code']); ?></strong>
                                                <div style="font-size:11px; color:#64748b;"><?php echo ucfirst($s['type'] ?? 'business'); ?></div>
                                            </td>
                                            <td style="padding:14px 18px;">
                                                <div style="font-weight:600; color:#1E1510;"><?php echo htmlspecialchars($s['business_name'] ?: $s['full_name']); ?></div>
                                                <div style="font-size:12px; color:#64748b;"><?php echo htmlspecialchars($s['full_name']); ?></div>
                                            </td>
                                            <td style="padding:14px 18px;">
                                                <div><?php echo htmlspecialchars($s['email']); ?></div>
                                                <div style="font-size:12px; color:#64748b;"><?php echo htmlspecialchars($s['phone']); ?></div>
                                                <span style="font-size:11px; color:var(--admin-btn-color, #B37812);"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($s['district'] ?? 'Sri Lanka'); ?></span>
                                            </td>
                                            <td style="padding:14px 18px;">
                                                <div style="display:flex; flex-direction:column; gap:4px; font-size:11.5px;">
                                                    <?php if (!empty($nicDoc)): ?>
                                                        <a href="<?php echo BASE_URL . $nicDoc; ?>" target="_blank" onclick="event.stopPropagation();" style="color:var(--admin-btn-color, #B37812); text-decoration:none; font-weight:500;">
                                                            <i class="fas fa-id-card"></i> NIC/Passport
                                                        </a>
                                                    <?php else: ?>
                                                        <span style="color:#94a3b8;"><i class="fas fa-times-circle" style="font-size:10px;"></i> No NIC Doc</span>
                                                    <?php endif; ?>

                                                    <?php if (!empty($brDoc)): ?>
                                                        <a href="<?php echo BASE_URL . $brDoc; ?>" target="_blank" onclick="event.stopPropagation();" style="color:#3b82f6; text-decoration:none; font-weight:500;">
                                                            <i class="fas fa-file-alt"></i> BR Certificate
                                                        </a>
                                                    <?php else: ?>
                                                        <span style="color:#94a3b8; font-size:10.5px;">No BR</span>
                                                    <?php endif; ?>

                                                    <?php if (!empty($bankDoc)): ?>
                                                        <a href="<?php echo BASE_URL . $bankDoc; ?>" target="_blank" onclick="event.stopPropagation();" style="color:#16a34a; text-decoration:none; font-weight:500;">
                                                            <i class="fas fa-university"></i> Bank Document
                                                        </a>
                                                    <?php else: ?>
                                                        <span style="color:#94a3b8; font-size:10.5px;">No Bank Doc</span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td style="padding:14px 18px;">
                                                <div style="font-weight:500;"><?php echo htmlspecialchars($s['bank_name'] ?? 'Not set'); ?></div>
                                                <div style="font-size:11.5px; color:#64748b; font-family:monospace;"><?php echo htmlspecialchars($s['bank_account_number'] ?? ''); ?></div>
                                                <span style="font-size:11px; color:#94a3b8;"><?php echo htmlspecialchars($s['bank_account_holder'] ?? ''); ?></span>
                                            </td>
                                            <td style="padding:14px 18px;">
                                                <strong style="color:var(--admin-btn-color, #B37812);"><?php echo number_format($s['custom_commission_rate'] ?? $s['commission_rate'] ?? 1.00, 2); ?>%</strong>
                                            </td>
                                            <td style="padding:14px 18px;">
                                                <?php
                                                $st = $s['status'];
                                                $badgeCls = match($st) {
                                                    'verified' => 'badge-verified',
                                                    'pending_review' => 'badge-pending',
                                                    'under_review' => 'badge-review',
                                                    'suspended', 'rejected' => 'badge-suspended',
                                                    default => 'badge-pending'
                                                };
                                                ?>
                                                <span class="cl-badge <?php echo $badgeCls; ?>">
                                                    <?php echo ucfirst(str_replace('_', ' ', $st)); ?>
                                                </span>
                                            </td>
                                            <td style="padding:14px 18px; text-align:right;">
                                                <button type="button" onclick="event.stopPropagation(); openSupplierModal(<?php echo $jsonSupplier; ?>)" style="background:var(--admin-btn-color, #B37812); color:#fff; border:none; padding:7px 14px; border-radius:6px; font-size:12px; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:6px;">
                                                    <i class="fas fa-eye"></i> View Details
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                </div>

                <?php include __DIR__ . '/partials/admin-footer.php'; ?>
            </div>
        </main>
    </div>

    <!-- FULL SUPPLIER DETAILS & DOCUMENTS MODAL OVERLAY -->
    <div id="supplierModal" class="sup-modal-overlay">
        <div class="sup-modal-card">
            <div class="sup-modal-header">
                <div>
                    <div style="display:flex; align-items:center; gap:8px; margin-bottom:4px; flex-wrap:wrap;">
                        <span id="modalHeaderCode" style="background:rgba(255,255,255,0.2); padding:3px 8px; border-radius:4px; font-family:monospace; font-weight:700; font-size:12px; letter-spacing:0.5px;"></span>
                        <span id="modalHeaderType" style="background:#B37812; padding:3px 8px; border-radius:4px; font-size:11px; font-weight:600; text-transform:uppercase;"></span>
                        <span id="modalHeaderStatusBadge" class="cl-badge"></span>
                    </div>
                    <h3 style="font-size:20px; font-weight:700; color:#ffffff; margin:0;" id="modalSupplierTitle">Supplier Details</h3>
                </div>
                <button type="button" class="sup-modal-close" onclick="closeSupplierModal()" title="Close">&times;</button>
            </div>

            <div class="sup-modal-body">
                <!-- SECTION 1: BUSINESS & CONTACT INFO -->
                <div class="sup-section-title">
                    <i class="fas fa-store" style="color:var(--admin-btn-color, #B37812);"></i> Store &amp; Contact Details
                </div>
                <div class="sup-info-grid">
                    <div class="sup-info-cell">
                        <span>Store / Brand Name</span>
                        <strong id="modalBusinessName">-</strong>
                    </div>
                    <div class="sup-info-cell">
                        <span>Contact Person Full Name</span>
                        <strong id="modalFullName">-</strong>
                    </div>
                    <div class="sup-info-cell">
                        <span>Registered Email</span>
                        <strong id="modalEmail">-</strong>
                        <span id="modalEmailVerifiedBadge" style="margin-top:4px; text-transform:none;"></span>
                    </div>
                    <div class="sup-info-cell">
                        <span>Phone / Mobile</span>
                        <strong id="modalPhone">-</strong>
                    </div>
                    <div class="sup-info-cell">
                        <span>WhatsApp Number</span>
                        <strong id="modalWhatsapp">-</strong>
                    </div>
                    <div class="sup-info-cell">
                        <span>District &amp; Province</span>
                        <strong id="modalDistrict">-</strong>
                    </div>
                    <div class="sup-info-cell" style="grid-column: 1 / -1;">
                        <span>Business Address</span>
                        <strong id="modalAddress">-</strong>
                    </div>
                    <div class="sup-info-cell" style="grid-column: 1 / -1;">
                        <span>Business Description / Introduction</span>
                        <strong id="modalBusinessDesc" style="font-weight:500; word-break:normal; white-space:pre-wrap;">-</strong>
                    </div>
                </div>

                <!-- SECTION 2: LEGAL & REGISTRATION DATA -->
                <div class="sup-section-title">
                    <i class="fas fa-id-card" style="color:var(--admin-btn-color, #B37812);"></i> Identification &amp; Business Registration
                </div>
                <div class="sup-info-grid">
                    <div class="sup-info-cell">
                        <span>NIC / Passport Number</span>
                        <strong id="modalNicPassport" style="font-family:monospace; font-size:13.5px;">-</strong>
                    </div>
                    <div class="sup-info-cell">
                        <span>Business Reg. Certificate (BR) No.</span>
                        <strong id="modalBusinessRegNo" style="font-family:monospace; font-size:13.5px;">-</strong>
                    </div>
                    <div class="sup-info-cell">
                        <span>TIN Number (Where Applicable)</span>
                        <strong id="modalTinNo" style="font-family:monospace; font-size:13.5px;">-</strong>
                    </div>
                    <div class="sup-info-cell">
                        <span>Submission Date</span>
                        <strong id="modalCreatedAt">-</strong>
                    </div>
                </div>

                <!-- SECTION 3: PAYOUT BANK DETAILS -->
                <div class="sup-section-title">
                    <i class="fas fa-university" style="color:var(--admin-btn-color, #B37812);"></i> Payout Settlement Bank Account
                </div>
                <div class="sup-info-grid">
                    <div class="sup-info-cell">
                        <span>Bank Name</span>
                        <strong id="modalBankName">-</strong>
                    </div>
                    <div class="sup-info-cell">
                        <span>Branch</span>
                        <strong id="modalBankBranch">-</strong>
                    </div>
                    <div class="sup-info-cell">
                        <span>Account Holder Name</span>
                        <strong id="modalBankAccountHolder">-</strong>
                    </div>
                    <div class="sup-info-cell">
                        <span>Account Number</span>
                        <strong id="modalBankAccountNumber" style="font-family:monospace; font-size:14px; color:#B37812;">-</strong>
                    </div>
                </div>

                <!-- SECTION 4: UPLOADED VERIFICATION DOCUMENTS (MANDATORY REQUIREMENT) -->
                <div class="sup-section-title">
                    <i class="fas fa-file-invoice" style="color:var(--admin-btn-color, #B37812);"></i> Uploaded Verification Documents
                </div>
                <div class="sup-doc-grid">
                    <!-- DOC 1: NIC / PASSPORT DOCUMENT -->
                    <div class="sup-doc-card" id="docCardNic">
                        <div class="sup-doc-header">
                            <div class="sup-doc-icon pdf" id="docIconNic"><i class="fas fa-id-card"></i></div>
                            <div>
                                <div style="font-size:12.5px; font-weight:700; color:#1E1510;">NIC / Passport Document</div>
                                <div style="font-size:11px; color:#64748b;" id="docSubNic">Upload NIC / Passport Document (PDF/JPG/PNG) *</div>
                            </div>
                        </div>
                        <div style="font-size:11.5px; margin: 4px 0;" id="docBadgeNic"></div>
                        <div id="docActionNic"></div>
                    </div>

                    <!-- DOC 2: BR CERTIFICATE -->
                    <div class="sup-doc-card" id="docCardBr">
                        <div class="sup-doc-header">
                            <div class="sup-doc-icon pdf" id="docIconBr"><i class="fas fa-file-contract"></i></div>
                            <div>
                                <div style="font-size:12.5px; font-weight:700; color:#1E1510;">Business Reg. Certificate (BR)</div>
                                <div style="font-size:11px; color:#64748b;" id="docSubBr">Upload Business Reg. Certificate (BR)</div>
                            </div>
                        </div>
                        <div style="font-size:11.5px; margin: 4px 0;" id="docBadgeBr"></div>
                        <div id="docActionBr"></div>
                    </div>

                    <!-- DOC 3: BANK DOCUMENT -->
                    <div class="sup-doc-card" id="docCardBank">
                        <div class="sup-doc-header">
                            <div class="sup-doc-icon pdf" id="docIconBank"><i class="fas fa-university"></i></div>
                            <div>
                                <div style="font-size:12.5px; font-weight:700; color:#1E1510;">Bank Account Document</div>
                                <div style="font-size:11px; color:#64748b;">Passbook / Statement Verification</div>
                            </div>
                        </div>
                        <div style="font-size:11.5px; margin: 4px 0;" id="docBadgeBank"></div>
                        <div id="docActionBank"></div>
                    </div>

                    <!-- DOC 4: STORE / BRAND LOGO -->
                    <div class="sup-doc-card" id="docCardLogo">
                        <div class="sup-doc-header">
                            <div class="sup-doc-icon img" id="docIconLogo"><i class="fas fa-image"></i></div>
                            <div>
                                <div style="font-size:12.5px; font-weight:700; color:#1E1510;">Brand / Store Logo</div>
                                <div style="font-size:11px; color:#64748b;">Official Marketplace Logo</div>
                            </div>
                        </div>
                        <div style="font-size:11.5px; margin: 4px 0;" id="docBadgeLogo"></div>
                        <div id="docActionLogo"></div>
                    </div>
                </div>

                <!-- SECTION 5: VERIFICATION & COMMISSION DECISION FORM -->
                <div class="sup-section-title">
                    <i class="fas fa-clipboard-check" style="color:var(--admin-btn-color, #B37812);"></i> Admin Verification &amp; Settings Decision
                </div>

                <form id="supplierDecisionForm" method="POST" action="suppliers.php<?php echo ($statusFilter && $statusFilter !== 'all') ? ('?status=' . urlencode($statusFilter)) : ''; ?>" enctype="multipart/form-data" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:20px;">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="supplier_id" id="modalSupplierId">

                    <!-- Quick Status Action Buttons -->
                    <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:16px;">
                        <span style="font-size:12px; font-weight:600; color:#475569; display:flex; align-items:center; margin-right:4px;">Quick Actions:</span>
                        <button type="button" class="sup-quick-badge-btn" style="background:#dcfce7; color:#15803d; border:1px solid #86efac;" onclick="setModalStatus('verified')">
                            <i class="fas fa-check-circle"></i> Approve &amp; Verify
                        </button>
                        <button type="button" class="sup-quick-badge-btn" style="background:#e0f2fe; color:#0369a1; border:1px solid #7dd3fc;" onclick="setModalStatus('under_review')">
                            <i class="fas fa-search"></i> Mark Under Review
                        </button>
                        <button type="button" class="sup-quick-badge-btn" style="background:#fee2e2; color:#b91c1c; border:1px solid #fca5a5;" onclick="setModalStatus('rejected')">
                            <i class="fas fa-times-circle"></i> Reject Application
                        </button>
                        <button type="button" class="sup-quick-badge-btn" style="background:#f1f5f9; color:#475569; border:1px solid #cbd5e1;" onclick="setModalStatus('suspended')">
                            <i class="fas fa-ban"></i> Suspend Account
                        </button>
                    </div>

                    <div style="display:grid; grid-template-columns: 1fr 1fr; gap:16px; margin-bottom:16px;">
                        <div>
                            <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Verification Status *</label>
                            <select name="status" id="modalStatus" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box; background:#fff; font-size:13px; font-weight:500;">
                                <option value="verified">Verified (Approved for Export Catalog &amp; Sales)</option>
                                <option value="under_review">Under Review (Document check in progress)</option>
                                <option value="pending_review">Pending Review (Newly Registered)</option>
                                <option value="suspended">Suspended (Blocked from Sales &amp; Payouts)</option>
                                <option value="rejected">Rejected (Does not meet export requirements)</option>
                            </select>
                        </div>
                        <div>
                            <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Custom Commission Rate (%)</label>
                            <input type="number" step="any" min="0" max="100" name="commission_rate" id="modalCommission" required style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box; font-size:13px; background:#fff;">
                            <span style="font-size:11px; color:#64748b;">Standard marketplace platform commission is initially 1.00%.</span>
                        </div>
                    </div>

                    <div style="margin-bottom:20px;">
                        <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Compliance Feedback &amp; Verification Notes</label>
                        <textarea name="admin_notes" id="modalNotes" rows="3" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box; font-size:13px; font-family:inherit; background:#fff;" placeholder="If rejected or under review, enter reason (e.g. NIC blurry, missing BR certificate, bank account mismatch). The applicant can view this note upon logging in..."></textarea>
                    </div>

                    <!-- Admin Document Attachment / Override -->
                    <div style="margin-bottom:20px; background:#fff; border:1px dashed #cbd5e1; border-radius:10px; padding:16px;">
                        <span style="font-size:12.5px; font-weight:700; color:#334155; display:block; margin-bottom:6px;">
                            <i class="fas fa-file-upload" style="color:var(--admin-btn-color, #B37812);"></i> Attach / Update Verification Documents (Admin Override)
                        </span>
                        <p style="font-size:11.5px; color:#64748b; margin-bottom:12px;">
                            If the supplier submitted documents via WhatsApp or email, you can upload and attach them directly here:
                        </p>
                        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap:12px;">
                            <div>
                                <label style="display:block; font-size:11.5px; font-weight:600; color:#475569; margin-bottom:4px;">Upload NIC / Passport</label>
                                <input type="file" name="admin_nic_doc" accept=".pdf,.jpg,.jpeg,.png" style="font-size:11.5px; width:100%;">
                            </div>
                            <div>
                                <label style="display:block; font-size:11.5px; font-weight:600; color:#475569; margin-bottom:4px;">Upload BR Certificate</label>
                                <input type="file" name="admin_br_doc" accept=".pdf,.jpg,.jpeg,.png" style="font-size:11.5px; width:100%;">
                            </div>
                            <div>
                                <label style="display:block; font-size:11.5px; font-weight:600; color:#475569; margin-bottom:4px;">Upload Bank Document</label>
                                <input type="file" name="admin_bank_doc" accept=".pdf,.jpg,.jpeg,.png" style="font-size:11.5px; width:100%;">
                            </div>
                        </div>
                    </div>

                    <div style="display:flex; justify-content:flex-end; gap:12px;">
                        <button type="button" onclick="closeSupplierModal()" style="padding:10px 18px; border:1px solid #cbd5e1; background:#fff; border-radius:8px; cursor:pointer; font-weight:500; font-size:13px; color:#475569;">Close</button>
                        <button type="submit" id="saveDecisionBtn" style="background:var(--admin-btn-color, #B37812); color:#fff; border:none; padding:10px 24px; border-radius:8px; font-weight:600; font-size:13px; cursor:pointer; display:inline-flex; align-items:center; gap:6px;">
                            <i class="fas fa-save"></i> Save Verification Decision
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script>
    $(document).ready(function() {
        if ($('#suppliersTable tbody tr').length > 1 || ($('#suppliersTable tbody tr').length === 1 && !$('#suppliersTable tbody tr td').hasClass('text-center') && $('#suppliersTable tbody tr td').attr('colspan') === undefined)) {
            $('#suppliersTable').DataTable({
                pageLength: 10,
                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
                ordering: true,
                scrollX: true,
                columnDefs: [
                    { orderable: false, targets: [3, 4, 7] }
                ],
                language: {
                    search: "Search:",
                    searchPlaceholder: "Search suppliers...",
                    lengthMenu: "Show _MENU_ entries",
                    info: "Showing _START_ to _END_ of _TOTAL_ suppliers",
                    infoEmpty: "Showing 0 to 0 of 0 suppliers",
                    infoFiltered: "(filtered from _MAX_ total suppliers)",
                    paginate: { previous: "‹", next: "›" }
                }
            });
        }
    });

    function handleSupplierRowClick(event, supplier) {
        if (event.target.closest('a') || event.target.closest('button')) {
            return;
        }
        openSupplierModal(supplier);
    }

    function setModalStatus(newStatus) {
        var sel = document.getElementById('modalStatus');
        if (sel) {
            sel.value = newStatus;
        }
    }

    function closeSupplierModal() {
        document.getElementById('supplierModal').style.display = 'none';
        document.body.style.overflow = '';
    }

    // Close when clicking overlay backdrop or pressing Escape
    document.getElementById('supplierModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeSupplierModal();
        }
    });
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && document.getElementById('supplierModal').style.display === 'flex') {
            closeSupplierModal();
        }
    });

    var decisionForm = document.getElementById('supplierDecisionForm');
    if (decisionForm) {
        decisionForm.addEventListener('submit', function() {
            var saveBtn = document.getElementById('saveDecisionBtn');
            if (saveBtn && !saveBtn.disabled) {
                saveBtn.disabled = true;
                saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
                saveBtn.style.opacity = '0.75';
            }
        });
    }

    function openSupplierModal(supplier) {
        var base = '<?php echo BASE_URL; ?>';
        document.getElementById('modalSupplierId').value = supplier.id;
        document.getElementById('modalHeaderCode').innerText = supplier.supplier_code || 'SL-SUP';
        document.getElementById('modalHeaderType').innerText = supplier.type || 'business';

        var sName = supplier.business_name || supplier.full_name || 'Supplier';
        document.getElementById('modalSupplierTitle').innerText = sName;

        // Status badge in header
        var st = supplier.status || 'pending_review';
        var badgeCls = 'badge-pending';
        var badgeText = 'Pending Review';
        if (st === 'verified') { badgeCls = 'badge-verified'; badgeText = 'Verified & Approved'; }
        else if (st === 'under_review') { badgeCls = 'badge-review'; badgeText = 'Under Review'; }
        else if (st === 'rejected') { badgeCls = 'badge-suspended'; badgeText = 'Rejected'; }
        else if (st === 'suspended') { badgeCls = 'badge-suspended'; badgeText = 'Suspended'; }
        var hBadge = document.getElementById('modalHeaderStatusBadge');
        hBadge.className = 'cl-badge ' + badgeCls;
        hBadge.innerText = badgeText;

        // Populate details
        document.getElementById('modalBusinessName').innerText = supplier.business_name || '-';
        document.getElementById('modalFullName').innerText = supplier.full_name || '-';
        document.getElementById('modalEmail').innerText = supplier.email || '-';
        var emailVerEl = document.getElementById('modalEmailVerifiedBadge');
        if (emailVerEl) {
            if (String(supplier.email_verified || '0') === '1') {
                emailVerEl.innerHTML = '<span style="display:inline-flex;align-items:center;gap:4px;color:#15803d;font-weight:600;font-size:11px;"><i class="fas fa-check-circle"></i> Email Verified</span>';
            } else {
                emailVerEl.innerHTML = '<span style="display:inline-flex;align-items:center;gap:4px;color:#94a3b8;font-weight:500;font-size:11px;"><i class="fas fa-clock"></i> Email Not Verified</span>';
            }
        }
        document.getElementById('modalPhone').innerText = supplier.phone || '-';
        document.getElementById('modalWhatsapp').innerText = supplier.whatsapp_number || supplier.phone || '-';
        var distText = supplier.district || '';
        var provText = supplier.province || '';
        var locDisplay = distText ? (provText ? (distText + ' District, ' + provText + ' Province') : (distText + ', Sri Lanka')) : 'Sri Lanka';
        document.getElementById('modalDistrict').innerText = locDisplay;
        document.getElementById('modalAddress').innerText = supplier.address || '-';
        var descEl = document.getElementById('modalBusinessDesc');
        if (descEl) {
            descEl.innerText = supplier.business_description || 'No description provided';
        }

        document.getElementById('modalNicPassport').innerText = supplier.nic_passport || supplier.nic_number || 'Not Provided';
        document.getElementById('modalBusinessRegNo').innerText = supplier.business_reg_no || supplier.br_number || (supplier.type === 'individual' ? 'N/A (Individual)' : 'Not Provided');
        document.getElementById('modalTinNo').innerText = supplier.tin_no || 'Not Provided';
        document.getElementById('modalCreatedAt').innerText = supplier.created_at ? supplier.created_at.substring(0, 10) : '-';

        document.getElementById('modalBankName').innerText = supplier.bank_name || 'Not Set';
        document.getElementById('modalBankBranch').innerText = supplier.bank_branch || '-';
        document.getElementById('modalBankAccountHolder').innerText = supplier.bank_account_holder || '-';
        document.getElementById('modalBankAccountNumber').innerText = supplier.bank_account_number || '-';

        // Documents
        var nicDoc = supplier.nic_doc_resolved || supplier.nic_doc_front || supplier.nic_document_path || '';
        renderDocCard('Nic', nicDoc, 'Upload NIC / Passport Document (PDF/JPG/PNG) *', base);

        var brDoc = supplier.br_doc_resolved || supplier.br_certificate_path || supplier.br_certificate || '';
        renderDocCard('Br', brDoc, 'Upload Business Reg. Certificate (BR)' + (supplier.type === 'individual' ? ' (Optional for Individual)' : ''), base);

        var bankDoc = supplier.bank_doc_resolved || supplier.bank_document_path || supplier.bank_document || '';
        renderDocCard('Bank', bankDoc, 'Bank Account Verification (Statement/Passbook)', base);

        var logoDoc = supplier.logo || '';
        renderLogoCard(logoDoc, base);

        // Form fields
        var statusSelect = document.getElementById('modalStatus');
        statusSelect.value = supplier.status || 'pending_review';
        if (!statusSelect.value) {
            statusSelect.value = 'pending_review';
        }
        var commVal = supplier.custom_commission_rate;
        if (commVal === null || commVal === undefined || commVal === '') {
            commVal = supplier.commission_rate;
        }
        var commParsed = parseFloat(commVal);
        document.getElementById('modalCommission').value = isNaN(commParsed) ? '1.00' : commParsed.toFixed(2);
        document.getElementById('modalNotes').value = supplier.admin_notes || '';

        var saveBtn = document.getElementById('saveDecisionBtn');
        if (saveBtn) {
            saveBtn.disabled = false;
            saveBtn.innerHTML = '<i class="fas fa-save"></i> Save Verification Decision';
            saveBtn.style.opacity = '1';
        }

        document.getElementById('supplierModal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }

    function renderDocCard(key, path, subText, base) {
        var card = document.getElementById('docCard' + key);
        var icon = document.getElementById('docIcon' + key);
        var badge = document.getElementById('docBadge' + key);
        var action = document.getElementById('docAction' + key);
        var sub = document.getElementById('docSub' + key);
        if (sub) sub.innerText = subText;

        if (path) {
            card.className = 'sup-doc-card has-doc';
            var isPdf = path.toLowerCase().endsWith('.pdf');
            var fileUrl = (path.startsWith('http://') || path.startsWith('https://')) ? path : (base + path.replace(/^\/+/, ''));
            icon.className = 'sup-doc-icon ' + (isPdf ? 'pdf' : 'img');
            icon.innerHTML = '<i class="fas ' + (isPdf ? 'fa-file-pdf' : 'fa-file-image') + '"></i>';
            badge.innerHTML = '<span style="color:#15803d; font-weight:600;"><i class="fas fa-check-circle"></i> Document Uploaded (' + (isPdf ? 'PDF File' : 'Image File') + ')</span>';
            action.innerHTML = '<a href="' + fileUrl + '" target="_blank" class="sup-doc-btn"><i class="fas fa-external-link-alt"></i> View &amp; Inspect Document</a>';
        } else {
            card.className = 'sup-doc-card no-doc';
            icon.className = 'sup-doc-icon none';
            icon.innerHTML = '<i class="fas fa-times-circle"></i>';
            badge.innerHTML = '<span style="color:#94a3b8;"><i class="fas fa-ban"></i> No file chosen / Not uploaded</span>';
            action.innerHTML = '<span style="font-size:11px; color:#94a3b8; font-style:italic;">No file submitted</span>';
        }
    }

    function renderLogoCard(path, base) {
        var card = document.getElementById('docCardLogo');
        var icon = document.getElementById('docIconLogo');
        var badge = document.getElementById('docBadgeLogo');
        var action = document.getElementById('docActionLogo');

        if (path) {
            card.className = 'sup-doc-card has-doc';
            icon.className = 'sup-doc-icon img';
            icon.innerHTML = '<i class="fas fa-image"></i>';
            var logoUrl = (path.startsWith('http://') || path.startsWith('https://')) ? path : (base + path.replace(/^\/+/, ''));
            badge.innerHTML = '<span style="color:#15803d; font-weight:600;"><i class="fas fa-check-circle"></i> Logo Uploaded</span>';
            action.innerHTML = '<div style="display:flex; align-items:center; gap:8px;"><img src="' + logoUrl + '" style="height:32px; width:auto; border-radius:4px; border:1px solid #e2e8f0; object-fit:contain;"><a href="' + logoUrl + '" target="_blank" class="sup-doc-btn" style="padding:6px 10px; font-size:11.5px;"><i class="fas fa-external-link-alt"></i> View Logo</a></div>';
        } else {
            card.className = 'sup-doc-card no-doc';
            icon.className = 'sup-doc-icon none';
            icon.innerHTML = '<i class="fas fa-image"></i>';
            badge.innerHTML = '<span style="color:#94a3b8;"><i class="fas fa-ban"></i> No logo uploaded</span>';
            action.innerHTML = '<span style="font-size:11px; color:#94a3b8; font-style:italic;">Default brand icon used</span>';
        }
    }
    </script>
</body>
</html>
