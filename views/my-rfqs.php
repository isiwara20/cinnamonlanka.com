<?php
$pageTitle = "My Wholesale RFQs - Cinnamon Lanka";
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/RfqDAL.php';

// Redirect if not logged in - BEFORE any output
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in'] || (isset($_SESSION['is_admin']) && $_SESSION['is_admin'])) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$userEmail = trim((string)($_SESSION['user_email'] ?? ''));

$rfqDAL = new RfqDAL();
$rfqs = $rfqDAL->getByUser($userId, $userEmail);

require_once __DIR__ . '/partials/header.php';
?>

<!-- Breadcrumb -->
<div class="breadcrumb-section">
    <div class="container">
        <nav class="breadcrumb">
            <a href="<?php echo BASE_URL; ?>">Home</a>
            <span class="breadcrumb-sep"><i class="fas fa-chevron-right"></i></span>
            <a href="<?php echo BASE_URL; ?>profile.php">My Account</a>
            <span class="breadcrumb-sep"><i class="fas fa-chevron-right"></i></span>
            <span class="breadcrumb-current">My Wholesale RFQs</span>
        </nav>
    </div>
</div>

<section class="myorders-section">
    <div class="container">
        <div class="profile-page-header" style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
            <div>
                <h1>My Wholesale RFQs &amp; Quotations</h1>
                <p>Track your bulk B2B inquiries and view official quotations issued by Cinnamon Lanka</p>
            </div>
            <a href="<?php echo BASE_URL; ?>rfq.php" style="display:inline-flex; align-items:center; gap:8px; padding:10px 18px; background:linear-gradient(135deg, #B37812, #96600A); color:#fff; border-radius:10px; font-size:13px; font-weight:600; text-decoration:none; box-shadow:0 3px 10px rgba(179,120,18,0.25);">
                <i class="fas fa-plus-circle"></i> Request New Wholesale Quote
            </a>
        </div>

        <div class="profile-layout">
            <!-- Left Sidebar -->
            <aside class="profile-sidebar">
                <div class="profile-sidebar-card">
                    <h3 class="profile-sidebar-title">My Account</h3>
                    <nav class="profile-nav">
                        <a href="<?php echo BASE_URL; ?>profile.php" class="profile-nav-item">
                            <i class="fas fa-user"></i> My Profile
                        </a>
                        <a href="<?php echo BASE_URL; ?>my-orders.php" class="profile-nav-item">
                            <i class="fas fa-box"></i> My Orders
                        </a>
                        <a href="<?php echo BASE_URL; ?>my-rfqs.php" class="profile-nav-item active">
                            <i class="fas fa-file-invoice-dollar"></i> My Wholesale RFQs
                        </a>
                        <a href="<?php echo BASE_URL; ?>my-complaints.php" class="profile-nav-item">
                            <i class="fas fa-shield-alt" style="color:#B37812;"></i> Dispute &amp; Complaints
                        </a>
                        <a href="<?php echo BASE_URL; ?>wishlist.php" class="profile-nav-item">
                            <i class="far fa-heart"></i> Wishlist
                        </a>
                        <a href="<?php echo BASE_URL; ?>profile.php?section=address" class="profile-nav-item">
                            <i class="fas fa-map-marker-alt"></i> Address Book
                        </a>
                        <a href="<?php echo BASE_URL; ?>profile.php?section=payment" class="profile-nav-item">
                            <i class="fas fa-credit-card"></i> Payment Methods
                        </a>
                        <a href="<?php echo BASE_URL; ?>profile.php?section=password" class="profile-nav-item">
                            <i class="fas fa-lock"></i> Change Password
                        </a>
                        <a href="<?php echo BASE_URL; ?>profile.php?section=notifications" class="profile-nav-item">
                            <i class="fas fa-bell"></i> Notifications
                        </a>
                        <a href="#" onclick="showLogoutConfirm(event)" class="profile-nav-item">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </nav>
                </div>

                <div class="profile-sidebar-help">
                    <h4>Need Export Assistance?</h4>
                    <p>Our trade specialists are ready to help</p>
                    <a href="<?php echo BASE_URL; ?>contact.php" class="profile-support-btn">
                        <i class="fas fa-headset"></i> Contact Export Desk
                    </a>
                </div>
            </aside>

            <!-- Main Content -->
            <main class="profile-main">
                <?php if (empty($rfqs)): ?>
                    <div class="myorders-empty">
                        <i class="fas fa-file-contract"></i>
                        <h3>No Wholesale RFQs Submitted Yet</h3>
                        <p>Looking for bulk Ceylon Cinnamon, spices, or private-label export containers? Submit an RFQ and get an official quotation from Cinnamon Lanka.</p>
                        <a href="<?php echo BASE_URL; ?>rfq.php" class="btn-shop-now">Submit Wholesale RFQ</a>
                    </div>
                <?php else: ?>
                    <div style="display:flex; flex-direction:column; gap:20px;">
                        <?php foreach ($rfqs as $rfq):
                            $statusRaw = strtolower(trim((string)($rfq['status'] ?? 'submitted')));
                            $statusLabelMap = [
                                'submitted' => ['label' => 'Submitted / Under Review', 'bg' => '#fef3c7', 'color' => '#92400e'],
                                'pending'   => ['label' => 'Pending Review', 'bg' => '#fef3c7', 'color' => '#92400e'],
                                'reviewing' => ['label' => 'Under Review', 'bg' => '#e0f2fe', 'color' => '#0369a1'],
                                'quoted'    => ['label' => 'Quotation Sent', 'bg' => '#dcfce7', 'color' => '#166534'],
                                'accepted'  => ['label' => 'Accepted', 'bg' => '#dcfce7', 'color' => '#15803d'],
                                'declined'  => ['label' => 'Declined', 'bg' => '#fee2e2', 'color' => '#991b1b'],
                            ];
                            $stMeta = $statusLabelMap[$statusRaw] ?? ['label' => ucwords(str_replace('_', ' ', $statusRaw)), 'bg' => '#f1f5f9', 'color' => '#334155'];

                            $rfqNumber = $rfq['rfq_number'] ?? ('RFQ-' . $rfq['id']);
                            $productName = $rfq['product_interest'] ?? $rfq['product_name'] ?? $rfq['catalog_product_name'] ?? 'Custom Ceylon Export Order';
                            $qtyRaw = trim((string)($rfq['estimated_quantity'] ?? $rfq['target_quantity'] ?? ''));
                            $unit = trim((string)($rfq['unit'] ?? 'kg'));
                            $qtyDisplay = trim($qtyRaw . ($qtyRaw !== '' && $unit !== '' && !str_contains(strtolower($qtyRaw), strtolower($unit)) ? ' ' . $unit : ''));

                            $hasQuote = !empty($rfq['quotation_number']) || (!empty($rfq['quoted_price']) && (float)$rfq['quoted_price'] > 0) || $statusRaw === 'quoted' || $statusRaw === 'accepted';
                            $qCurr = $rfq['quoted_currency'] ?: ($rfq['currency'] ?: 'USD');
                            $qUnit = $rfq['quoted_unit'] ?: ($unit ?: 'kg');
                            $qPrice = isset($rfq['quoted_price']) ? (float)$rfq['quoted_price'] : 0.0;
                            $qtyNumeric = is_numeric($qtyRaw) ? (float)$qtyRaw : 0.0;
                            $estTotal = ($qPrice > 0 && $qtyNumeric > 0 && stripos($qUnit, 'total') === false) ? ($qPrice * $qtyNumeric) : $qPrice;
                        ?>
                        <div style="background:#fff; border:1px solid #EADBCE; border-radius:16px; overflow:hidden; box-shadow:0 4px 16px rgba(30,21,16,0.04);">
                            <!-- RFQ Header -->
                            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; padding:16px 22px; background:#FAF6EE; border-bottom:1px solid #EFE4D4;">
                                <div>
                                    <span style="font-size:15px; font-weight:700; color:#1E1510;"><?php echo htmlspecialchars($rfqNumber); ?></span>
                                    <?php if (!empty($rfq['company_name'])): ?>
                                        <span style="font-size:12.5px; color:#6B584C; margin-left:8px;">&bull; <?php echo htmlspecialchars($rfq['company_name']); ?></span>
                                    <?php endif; ?>
                                    <div style="font-size:11.5px; color:#78716c; margin-top:2px;">
                                        Submitted on <?php echo !empty($rfq['created_at']) ? date('M d, Y \a\t h:i A', strtotime($rfq['created_at'])) : '—'; ?>
                                    </div>
                                </div>
                                <span style="display:inline-flex; align-items:center; gap:6px; padding:5px 12px; border-radius:999px; font-size:11.5px; font-weight:700; background:<?php echo $stMeta['bg']; ?>; color:<?php echo $stMeta['color']; ?>;">
                                    <?php echo htmlspecialchars($stMeta['label']); ?>
                                </span>
                            </div>

                            <!-- Body Grid -->
                            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:20px; padding:20px 22px;">
                                <!-- Buyer Request Summary -->
                                <div>
                                    <h4 style="font-size:12px; text-transform:uppercase; letter-spacing:0.6px; color:#96600A; margin:0 0 10px 0;">
                                        <i class="fas fa-clipboard-list"></i> Your Inquiry Details
                                    </h4>
                                    <div style="font-size:13px; color:#334155; line-height:1.7;">
                                        <div><span style="color:#64748b;">Product:</span> <strong><?php echo htmlspecialchars($productName); ?></strong></div>
                                        <div><span style="color:#64748b;">Quantity:</span> <?php echo htmlspecialchars($qtyDisplay !== '' ? $qtyDisplay : '—'); ?></div>
                                        <?php if (!empty($rfq['target_price'])): ?>
                                            <div><span style="color:#64748b;">Target Price:</span> <?php echo htmlspecialchars(($rfq['currency'] ?? 'USD') . ' ' . number_format((float)$rfq['target_price'], 2)); ?></div>
                                        <?php endif; ?>
                                        <div><span style="color:#64748b;">Destination:</span> <?php echo htmlspecialchars($rfq['country'] ?? '—'); ?><?php echo !empty($rfq['destination_port']) ? ' (' . htmlspecialchars($rfq['destination_port']) . ')' : ''; ?></div>
                                        <?php if (!empty($rfq['packaging_requirements'])): ?>
                                            <div><span style="color:#64748b;">Packaging:</span> <?php echo htmlspecialchars($rfq['packaging_requirements']); ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($rfq['specifications'])): ?>
                                            <div style="margin-top:6px; padding:8px 10px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; font-size:12px; color:#475569;">
                                                <strong>Specifications:</strong><br><?php echo nl2br(htmlspecialchars($rfq['specifications'])); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Cinnamon Lanka Official Quotation -->
                                <div style="background:<?php echo $hasQuote ? '#FFFDF8' : '#f8fafc'; ?>; border:1.5px solid <?php echo $hasQuote ? '#E7CFA4' : '#e2e8f0'; ?>; border-radius:12px; padding:16px 18px; display:flex; flex-direction:column; justify-content:space-between;">
                                    <div>
                                        <h4 style="font-size:12px; text-transform:uppercase; letter-spacing:0.6px; color:<?php echo $hasQuote ? '#96600A' : '#64748b'; ?>; margin:0 0 10px 0;">
                                            <i class="fas fa-file-invoice-dollar"></i> Quotation from Cinnamon Lanka
                                        </h4>
                                        <?php if ($hasQuote): ?>
                                            <div style="display:flex; justify-content:space-between; align-items:baseline; flex-wrap:wrap; gap:8px; margin-bottom:10px; padding-bottom:10px; border-bottom:1px dashed #E7CFA4;">
                                                <div>
                                                    <div style="font-size:11px; color:#64748b;">Quotation Number</div>
                                                    <strong style="font-size:14px; color:#1E1510;"><?php echo htmlspecialchars(!empty($rfq['quotation_number']) ? $rfq['quotation_number'] : ('QT-' . date('Y') . '-' . str_pad((string)$rfq['id'], 4, '0', STR_PAD_LEFT))); ?></strong>
                                                </div>
                                                <div style="text-align:right;">
                                                    <div style="font-size:11px; color:#64748b;">Quoted Price</div>
                                                    <strong style="font-size:17px; color:#059669;">
                                                        <?php echo $qPrice > 0 ? htmlspecialchars($qCurr . ' ' . number_format($qPrice, 2) . ' / ' . $qUnit) : 'See Notes'; ?>
                                                    </strong>
                                                </div>
                                            </div>
                                            <div style="font-size:12.5px; color:#334155; line-height:1.7;">
                                                <?php if ($estTotal > 0 && $estTotal !== $qPrice): ?>
                                                    <div><span style="color:#64748b;">Estimated Order Total:</span> <strong><?php echo htmlspecialchars($qCurr . ' ' . number_format($estTotal, 2)); ?></strong></div>
                                                <?php endif; ?>
                                                <?php if (!empty($rfq['delivery_terms'])): ?>
                                                    <div><span style="color:#64748b;">Delivery Terms:</span> <strong><?php echo htmlspecialchars($rfq['delivery_terms']); ?></strong></div>
                                                <?php endif; ?>
                                                <?php if (!empty($rfq['quoted_lead_time'])): ?>
                                                    <div><span style="color:#64748b;">Lead Time:</span> <strong><?php echo htmlspecialchars($rfq['quoted_lead_time']); ?></strong></div>
                                                <?php endif; ?>
                                                <?php if (!empty($rfq['valid_until'])): ?>
                                                    <div><span style="color:#64748b;">Valid Until:</span> <strong><?php echo date('M d, Y', strtotime($rfq['valid_until'])); ?></strong></div>
                                                <?php endif; ?>
                                                <?php if (!empty($rfq['quoted_notes']) || !empty($rfq['admin_notes'])): ?>
                                                    <div style="margin-top:8px; padding:8px 10px; background:#fff; border:1px solid #EFE4D4; border-radius:8px; font-size:12px; color:#475569;">
                                                        <strong>Export Notes &amp; Terms:</strong><br><?php echo nl2br(htmlspecialchars($rfq['quoted_notes'] ?: $rfq['admin_notes'])); ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <p style="font-size:12.5px; color:#64748b; line-height:1.6; margin:0;">
                                                Our B2B export desk is currently reviewing your requested product grade, volume, and destination logistics. Once ready, your official Cinnamon Lanka quotation will appear here and be sent to your email.
                                            </p>
                                        <?php endif; ?>
                                    </div>

                                    <?php if ($hasQuote): ?>
                                        <div style="margin-top:14px; display:flex; gap:8px; flex-wrap:wrap;">
                                            <a href="<?php echo BASE_URL; ?>rfq-quotation.php?id=<?php echo (int)$rfq['id']; ?>" target="_blank" style="display:inline-flex; align-items:center; gap:6px; padding:8px 14px; background:#1E1510; color:#fff; border-radius:8px; font-size:12px; font-weight:600; text-decoration:none;">
                                                <i class="fas fa-print" style="color:#F59E0B;"></i> View / Print Official Quotation
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
