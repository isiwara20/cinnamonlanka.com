<?php
$ownerCompany = function_exists('store_owner_company') ? store_owner_company() : 'Cinnamon Lanka (Pvt) Ltd';
$adminBrand = defined('ADMIN_BRAND') ? ADMIN_BRAND : 'Cinnamon Lanka Admin';
?>
<div class="admin-footer">
    <p>&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($adminBrand); ?>. All rights reserved. Developed by <a href="https://www.facebook.com/chandilagroups/" target="_blank" rel="noopener" style="color:var(--admin-btn-color, #B37812); text-decoration:none; font-weight:600;">Chandila</a>.</p>
    <p>Made with <span class="heart" style="color:#ef4444;">&hearts;</span> by <?php echo htmlspecialchars($ownerCompany); ?></p>
</div>
