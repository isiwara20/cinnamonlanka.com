        <!-- Early Dark Theme Initialization (Prevents White Flash) -->
        <script>
        (function() {
            try {
                if (localStorage.getItem('admin_dark_theme') === '1') {
                    document.documentElement.classList.add('dark-theme');
                    if (document.body) document.body.classList.add('dark-theme');
                }
            } catch(e) {}
        })();
        </script>
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <a href="<?php echo BASE_URL; ?>admin/index.php" class="sidebar-brand" title="<?php echo ADMIN_BRAND; ?>">
                    <img src="<?php echo asset_image_url('assets/images/logobottom.png'); ?>" alt="<?php echo ADMIN_BRAND; ?>" class="sidebar-logo sidebar-logo-full" style="width:auto; height:64px; border-radius:0;">
                </a>
                <span class="sidebar-logo-mini">ET</span>
                <button type="button" class="sidebar-close-btn" id="sidebarCloseBtn" onclick="closeAdminSidebar(event)" aria-label="Close Sidebar">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <nav class="sidebar-nav">
                <?php if (function_exists('admin_has_permission') ? admin_has_permission('dashboard_view') : true): ?>
                <div class="nav-section">
                    <a href="<?php echo BASE_URL; ?>admin/index.php" class="nav-item <?php echo ($currentPage ?? '') === 'dashboard' ? 'active' : ''; ?>">
                        <i class="fas fa-th-large"></i><span>Dashboard</span>
                    </a>
                </div>
                <?php endif; ?>

                <?php
                $hasRfq = function_exists('is_feature_rfq_enabled') ? is_feature_rfq_enabled() : true;
                $hasBecomeSupplier = function_exists('is_feature_become_supplier_enabled') ? is_feature_become_supplier_enabled() : true;
                $hasSupplierPortal = function_exists('is_feature_supplier_portal_enabled') ? is_feature_supplier_portal_enabled() : true;
                $hasSupplierMarketplace = $hasBecomeSupplier || $hasSupplierPortal;
                $hasAnyExportMarketplace = $hasSupplierMarketplace || $hasRfq;

                $canSuppliers = function_exists('admin_has_permission') ? admin_has_permission('suppliers_manage') : true;
                $canProducts = function_exists('admin_has_permission') ? admin_has_permission('products_manage') : true;
                $canOrders = function_exists('admin_has_permission') ? admin_has_permission('orders_manage') : true;
                $canFinance = function_exists('admin_has_permission') ? admin_has_permission('finance_manage') : true;
                $canComplaints = function_exists('admin_has_permission') ? admin_has_permission('complaints_manage') : true;
                $canRfq = function_exists('admin_has_permission') ? admin_has_permission('rfq_manage') : true;
                $canCustomers = function_exists('admin_has_permission') ? admin_has_permission('customers_manage') : true;
                $canSupport = function_exists('admin_has_permission') ? admin_has_permission('support_manage') : true;
                $canMarketing = function_exists('admin_has_permission') ? admin_has_permission('marketing_manage') : true;
                $canSettings = function_exists('admin_has_permission') ? admin_has_permission('settings_manage') : true;
                $canAdmins = function_exists('admin_has_permission') ? admin_has_permission('admins_manage') : true;

                $showExportSection = $hasAnyExportMarketplace && ($canSuppliers || $canProducts || $canOrders || $canFinance || $canComplaints || $canRfq);
                ?>

                <?php if ($showExportSection): ?>
                <div class="nav-section">
                    <p class="nav-section-title">EXPORT MARKETPLACE</p>
                    <?php if ($hasSupplierMarketplace && $canSuppliers): ?>
                    <a href="<?php echo BASE_URL; ?>admin/suppliers.php" class="nav-item <?php echo ($currentPage ?? '') === 'suppliers' ? 'active' : ''; ?>">
                        <i class="fas fa-handshake"></i><span>Suppliers</span>
                    </a>
                    <?php endif; ?>
                    <?php if ($hasSupplierMarketplace && $canProducts): ?>
                    <a href="<?php echo BASE_URL; ?>admin/product-approvals.php" class="nav-item <?php echo ($currentPage ?? '') === 'product-approvals' ? 'active' : ''; ?>">
                        <i class="fas fa-check-double"></i><span>Product Approvals</span>
                    </a>
                    <?php endif; ?>
                    <?php if ($hasSupplierMarketplace && $canOrders): ?>
                    <a href="<?php echo BASE_URL; ?>admin/courier-receipts.php" class="nav-item <?php echo ($currentPage ?? '') === 'courier-receipts' ? 'active' : ''; ?>">
                        <i class="fas fa-shipping-fast"></i><span>Courier Receipts</span>
                    </a>
                    <?php endif; ?>
                    <?php if ($hasSupplierMarketplace && $canFinance): ?>
                    <a href="<?php echo BASE_URL; ?>admin/settlements.php" class="nav-item <?php echo ($currentPage ?? '') === 'settlements' ? 'active' : ''; ?>">
                        <i class="fas fa-file-invoice-dollar"></i><span>Settlements & Payouts</span>
                    </a>
                    <?php endif; ?>
                    <?php if ($hasSupplierMarketplace && $canComplaints): ?>
                    <a href="<?php echo BASE_URL; ?>admin/complaints.php" class="nav-item <?php echo ($currentPage ?? '') === 'complaints' ? 'active' : ''; ?>">
                        <i class="fas fa-exclamation-triangle"></i><span>Complaints & Holds</span>
                    </a>
                    <?php endif; ?>
                    <?php if ($hasRfq && $canRfq): ?>
                    <a href="<?php echo BASE_URL; ?>admin/rfq.php" class="nav-item <?php echo ($currentPage ?? '') === 'rfq' ? 'active' : ''; ?>">
                        <i class="fas fa-file-contract"></i><span>Wholesale RFQs</span>
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <?php if ($canProducts || $canOrders || $canFinance || $canCustomers || $canSupport || $canMarketing): ?>
                <div class="nav-section">
                    <p class="nav-section-title">MANAGE</p>
                    <?php if ($canProducts): ?>
                    <a href="<?php echo BASE_URL; ?>admin/categories.php" class="nav-item <?php echo ($currentPage ?? '') === 'categories' ? 'active' : ''; ?>">
                        <i class="fas fa-layer-group"></i><span>Categories</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>admin/subcategories.php" class="nav-item <?php echo ($currentPage ?? '') === 'subcategories' ? 'active' : ''; ?>">
                        <i class="fas fa-sitemap"></i><span>Subcategories</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>admin/products.php" class="nav-item <?php echo ($currentPage ?? '') === 'products' ? 'active' : ''; ?>">
                        <i class="fas fa-box"></i><span>Products</span>
                    </a>
                    <?php endif; ?>
                    <?php if ($canOrders): ?>
                    <a href="<?php echo BASE_URL; ?>admin/orders.php" class="nav-item <?php echo ($currentPage ?? '') === 'orders' ? 'active' : ''; ?>">
                        <i class="fas fa-shopping-bag"></i><span>Orders</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>admin/whatsapp-orders.php" class="nav-item <?php echo ($currentPage ?? '') === 'whatsapp-orders' ? 'active' : ''; ?>">
                        <i class="fab fa-whatsapp"></i><span>WhatsApp Orders</span>
                    </a>
                    <?php endif; ?>
                    <?php if ($canFinance): ?>
                    <a href="<?php echo BASE_URL; ?>admin/reports.php" class="nav-item <?php echo ($currentPage ?? '') === 'reports' ? 'active' : ''; ?>">
                        <i class="fas fa-chart-line"></i><span>Reports & Analytics</span>
                    </a>
                    <?php endif; ?>
                    <?php if ($canCustomers): ?>
                    <a href="<?php echo BASE_URL; ?>admin/customers.php" class="nav-item <?php echo ($currentPage ?? '') === 'customers' ? 'active' : ''; ?>">
                        <i class="fas fa-users"></i><span>Customers</span>
                    </a>
                    <?php endif; ?>
                    <?php if ($canSupport): ?>
                    <a href="<?php echo BASE_URL; ?>admin/reviews.php" class="nav-item <?php echo ($currentPage ?? '') === 'reviews' ? 'active' : ''; ?>">
                        <i class="fas fa-star"></i><span>Reviews</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>admin/chats.php" class="nav-item <?php echo ($currentPage ?? '') === 'chats' ? 'active' : ''; ?>">
                        <i class="fas fa-headset"></i><span>Chat Support</span>
                    </a>
                    <?php endif; ?>
                    <?php if ($canMarketing): ?>
                    <a href="<?php echo BASE_URL; ?>admin/coupons.php" class="nav-item <?php echo ($currentPage ?? '') === 'coupons' ? 'active' : ''; ?>">
                        <i class="fas fa-ticket-alt"></i><span>Coupons</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>admin/mega-deals.php" class="nav-item <?php echo ($currentPage ?? '') === 'mega-deals' ? 'active' : ''; ?>">
                        <i class="fas fa-fire" style="color:#ef4444;"></i><span>Mega Deals</span>
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <?php if ($canMarketing || $canSupport): ?>
                <div class="nav-section">
                    <p class="nav-section-title">CONTENT</p>
                    <?php if ($canMarketing): ?>
                    <a href="<?php echo BASE_URL; ?>admin/banners.php" class="nav-item <?php echo ($currentPage ?? '') === 'banners' ? 'active' : ''; ?>">
                        <i class="fas fa-images"></i><span>Banners</span>
                    </a>
                    <?php endif; ?>
                    <?php if ($canSupport): ?>
                    <a href="<?php echo BASE_URL; ?>admin/testimonials.php" class="nav-item <?php echo ($currentPage ?? '') === 'testimonials' ? 'active' : ''; ?>">
                        <i class="fas fa-quote-left"></i><span>Testimonials</span>
                    </a>
                    <?php endif; ?>
                    <?php if ($canMarketing): ?>
                    <a href="<?php echo BASE_URL; ?>admin/subscribers.php" class="nav-item <?php echo ($currentPage ?? '') === 'subscribers' ? 'active' : ''; ?>">
                        <i class="fas fa-envelope-open-text"></i><span>Subscribers</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>admin/sms-campaign.php" class="nav-item <?php echo ($currentPage ?? '') === 'sms-campaign' ? 'active' : ''; ?>">
                        <i class="fas fa-sms"></i><span>SMS Campaign</span>
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <?php if ($canSettings || $canAdmins): ?>
                <div class="nav-section">
                    <p class="nav-section-title">SETTINGS</p>
                    <?php if ($canSettings): ?>
                    <a href="<?php echo BASE_URL; ?>admin/site-settings.php" class="nav-item <?php echo ($currentPage ?? '') === 'site-settings' ? 'active' : ''; ?>">
                        <i class="fas fa-cog"></i><span>Site Settings</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>admin/payment-methods.php" class="nav-item <?php echo ($currentPage ?? '') === 'payment-methods' ? 'active' : ''; ?>">
                        <i class="fas fa-credit-card"></i><span>Payment Methods</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>admin/shipping-settings.php" class="nav-item <?php echo ($currentPage ?? '') === 'shipping-settings' ? 'active' : ''; ?>">
                        <i class="fas fa-plane"></i><span>Shipping &amp; Courier API</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>admin/courier-providers.php" class="nav-item <?php echo ($currentPage ?? '') === 'courier-providers' ? 'active' : ''; ?>">
                        <i class="fas fa-truck"></i><span>Courier / Postal Providers</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>admin/ordering-process.php" class="nav-item <?php echo ($currentPage ?? '') === 'ordering-process' ? 'active' : ''; ?>">
                        <i class="fas fa-clipboard-list"></i><span>Ordering Process</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>admin/invoice-template.php" class="nav-item <?php echo ($currentPage ?? '') === 'invoice-template' ? 'active' : ''; ?>">
                        <i class="fas fa-file-invoice"></i><span>Invoice Template</span>
                    </a>
                    <?php endif; ?>
                    <?php if ($canAdmins): ?>
                    <a href="<?php echo BASE_URL; ?>admin/admins.php" class="nav-item <?php echo ($currentPage ?? '') === 'admins' ? 'active' : ''; ?>">
                        <i class="fas fa-user-shield"></i><span>Manage Admins</span>
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </nav>

            <div class="sidebar-footer">
                <a href="#" onclick="showAdminLogoutConfirm(event)" class="nav-item logout-item sidebar-logout-btn" title="Sign out of Admin Dashboard">
                    <i class="fas fa-sign-out-alt"></i><span>Logout</span>
                </a>
            </div>
        </aside>

        <script>
        // Persist sidebar scroll position across page loads
        (function() {
            var sidebar = document.getElementById('sidebar');
            if (sidebar) {
                var storedPos = sessionStorage.getItem('admin_sidebar_scroll');
                if (storedPos !== null) {
                    sidebar.scrollTop = parseInt(storedPos, 10);
                }
                sidebar.addEventListener('scroll', function() {
                    sessionStorage.setItem('admin_sidebar_scroll', sidebar.scrollTop);
                });
            }
        })();
        </script>
