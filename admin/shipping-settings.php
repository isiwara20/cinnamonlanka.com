<?php
$currentPage = 'shipping-settings';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/SiteSettingsDAL.php';
require_once __DIR__ . '/../dal/ShippingRatesDAL.php';
require_once __DIR__ . '/../services/CourierApiService.php';

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

$settingsDAL = new SiteSettingsDAL();
$shippingDAL = new ShippingRatesDAL();
$courierService = new CourierApiService();
$adminName = $_SESSION['user_name'] ?? 'Admin';
$flash = admin_flash_consume();
$message = $flash['message'];
$messageType = $flash['type'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $settingsDAL->set('courier_api_enabled', isset($_POST['courier_api_enabled']) ? '1' : '0');
    $provider = strtolower(trim($_POST['courier_api_provider'] ?? 'dhl'));
    if (!isset(CourierApiService::PROVIDERS[$provider])) {
        $provider = 'dhl';
    }
    $settingsDAL->set('courier_api_provider', $provider);
    $settingsDAL->set('courier_api_mode', ($_POST['courier_api_mode'] ?? 'sandbox') === 'production' ? 'production' : 'sandbox');
    $settingsDAL->set('courier_api_key', trim($_POST['courier_api_key'] ?? ''));
    if (isset($_POST['courier_api_secret']) && $_POST['courier_api_secret'] !== '••••••••••••••••') {
        $settingsDAL->set('courier_api_secret', trim($_POST['courier_api_secret']));
    }
    $settingsDAL->set('courier_account_number', trim($_POST['courier_account_number'] ?? ''));
    $settingsDAL->set('courier_origin_country', strtoupper(trim($_POST['courier_origin_country'] ?? 'LK')) ?: 'LK');
    $settingsDAL->set('courier_origin_city', trim($_POST['courier_origin_city'] ?? 'Batapola') ?: 'Batapola');
    $settingsDAL->set('courier_origin_postal', trim($_POST['courier_origin_postal'] ?? '80320') ?: '80320');

    $settingsDAL->set('delivery_fee', (string)max(0, (int)($_POST['delivery_fee'] ?? 250)));
    $settingsDAL->set('free_delivery_threshold', (string)max(0, (int)($_POST['free_delivery_threshold'] ?? 2500)));

    // Hub Dispatch Destination (Requirement #37)
    $settingsDAL->set('hub_dispatch_name', trim((string)($_POST['hub_dispatch_name'] ?? '')));
    $settingsDAL->set('hub_dispatch_address', trim((string)($_POST['hub_dispatch_address'] ?? '')));
    $settingsDAL->set('hub_dispatch_city', trim((string)($_POST['hub_dispatch_city'] ?? '')));
    $settingsDAL->set('hub_dispatch_country', trim((string)($_POST['hub_dispatch_country'] ?? 'Sri Lanka')));
    $settingsDAL->set('hub_dispatch_phone', trim((string)($_POST['hub_dispatch_phone'] ?? '')));
    $settingsDAL->set('hub_dispatch_email', trim((string)($_POST['hub_dispatch_email'] ?? '')));

    // Supplier Courier / Postal Providers (Requirement #40)
    $provNames = $_POST['courier_providers_name'] ?? [];
    $provLabels = $_POST['courier_providers_label'] ?? [];
    $providersClean = [];
    if (is_array($provNames)) {
        foreach ($provNames as $idx => $pName) {
            $n = trim((string)$pName);
            if ($n === '') continue;
            $l = isset($provLabels[$idx]) ? trim((string)$provLabels[$idx]) : $n;
            $providersClean[] = ['name' => $n, 'label' => $l !== '' ? $l : $n];
        }
    }
    if (!empty($providersClean)) {
        $settingsDAL->set('supplier_courier_providers', json_encode($providersClean, JSON_UNESCAPED_UNICODE));
    }

    $existingConfig = $shippingDAL->getConfig();
    $updatedCountries = [];
    foreach ($existingConfig['countries'] as $c) {
        $code = $c['code'];
        $feeVal = isset($_POST['country_fee'][$code]) ? max(0, (int)$_POST['country_fee'][$code]) : (int)$c['fee'];
        $enabledVal = !empty($_POST['country_enabled'][$code]);
        $updatedCountries[] = [
            'code' => $code,
            'name' => $c['name'],
            'flag' => $c['flag'],
            'fee' => $feeVal,
            'enabled' => $enabledVal,
        ];
    }
    $shippingDAL->saveConfig([
        'rest_of_world' => max(0, (int)($_POST['rest_of_world_fee'] ?? ShippingRatesDAL::DEFAULT_REST_OF_WORLD)),
        'countries' => $updatedCountries,
    ]);

    admin_redirect_after_post('admin/shipping-settings.php', 'success', 'Courier API & shipping settings saved successfully!');
}

$courierCfg = $courierService->getConfig();
$shippingCfg = $shippingDAL->getConfig();
$hubAddress = $courierService->getHubDispatchAddress();
$supplierCourierProviders = $courierService->getSupplierCourierProviders();
$domesticFee = $settingsDAL->get('delivery_fee', '250');
$freeThreshold = $settingsDAL->get('free_delivery_threshold', '2500');
$inputStyle = 'width:100%; padding:11px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:Poppins,sans-serif; font-size:13px;';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" sizes="64x64" href="<?php echo BASE_URL; ?>assets/images/favicon.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shipping & Courier API - Admin</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .ship-panel { background:#fff; border:1px solid #eee; border-radius:14px; padding:24px; margin-bottom:20px; }
        .ship-panel h3 { font-size:15px; font-weight:700; color:#0d1137; margin:0 0 8px; display:flex; align-items:center; gap:8px; }
        .ship-panel p.desc { font-size:12px; color:#6b7099; margin:0 0 18px; line-height:1.5; }
        .ship-grid { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
        .ship-grid .full { grid-column:1 / -1; }
        .ship-grid label { display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px; }
        .country-rate-table { width:100%; border-collapse:collapse; font-size:13px; }
        .country-rate-table th, .country-rate-table td { padding:10px 12px; border-bottom:1px solid #f1f5f9; text-align:left; }
        .country-rate-table th { background:#f8fafc; font-size:11px; text-transform:uppercase; color:#64748b; }
        @media (max-width:768px) { .ship-grid { grid-template-columns:1fr; } }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php include __DIR__ . '/partials/sidebar.php'; ?>
        <main class="main-content">
            <?php include __DIR__ . '/partials/topbar.php'; ?>

            <div class="dashboard-content">
                <div class="page-header">
                    <div>
                        <h1 class="page-title">Shipping &amp; Courier API Integration</h1>
                        <p class="page-subtitle">Configure live Courier Rating &amp; Real-Time Tracking APIs (DHL Express, FedEx, UPS, Aramex) and country shipping rates</p>
                    </div>
                </div>

                <?php if ($message): ?>
                    <div style="background:<?php echo $messageType === 'error' ? '#fee2e2' : '#dcfce7'; ?>; color:<?php echo $messageType === 'error' ? '#991b1b' : '#166534'; ?>; padding:12px 16px; border-radius:10px; margin-bottom:18px; font-size:13px;">
                        <i class="fas fa-<?php echo $messageType === 'error' ? 'exclamation-circle' : 'check-circle'; ?>"></i> <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="ship-panel">
                        <h3><i class="fas fa-shipping-fast" style="color:#B37812;"></i> Carrier API Configuration (Rates &amp; Real-Time Tracking)</h3>
                        <p class="desc">Connect your carrier API credentials to compute real-time checkout shipping quotes and stream live shipment tracking status across the Admin Portal and customer Order Tracking pages. When live keys are empty or unreachable, Cinnamon Lanka's configured carrier rate matrix applies automatically.</p>

                        <div style="margin-bottom:16px;">
                            <label style="display:flex; align-items:center; gap:10px; cursor:pointer; font-size:13px; font-weight:600;">
                                <input type="checkbox" name="courier_api_enabled" value="1" <?php echo !empty($courierCfg['enabled']) ? 'checked' : ''; ?>>
                                Enable Courier API Checkout Calculation &amp; Real-Time Tracking
                            </label>
                        </div>

                        <div class="ship-grid">
                            <div>
                                <label>Active Carrier API Provider</label>
                                <select name="courier_api_provider" style="<?php echo $inputStyle; ?>">
                                    <?php foreach (CourierApiService::PROVIDERS as $k => $lbl): ?>
                                        <option value="<?php echo $k; ?>" <?php echo $courierCfg['provider'] === $k ? 'selected' : ''; ?>><?php echo htmlspecialchars($lbl); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label>API Environment</label>
                                <select name="courier_api_mode" style="<?php echo $inputStyle; ?>">
                                    <option value="sandbox" <?php echo $courierCfg['mode'] === 'sandbox' ? 'selected' : ''; ?>>Sandbox / Test</option>
                                    <option value="production" <?php echo $courierCfg['mode'] === 'production' ? 'selected' : ''; ?>>Production (Live)</option>
                                </select>
                            </div>
                            <div>
                                <label>API Key / Client ID</label>
                                <input type="text" name="courier_api_key" value="<?php echo htmlspecialchars($courierCfg['api_key']); ?>" placeholder="Carrier API Key or OAuth Client ID" style="<?php echo $inputStyle; ?>">
                            </div>
                            <div>
                                <label>API Secret / Client Secret</label>
                                <input type="password" name="courier_api_secret" value="<?php echo $courierCfg['api_secret'] !== '' ? '••••••••••••••••' : ''; ?>" placeholder="Carrier API Secret" style="<?php echo $inputStyle; ?>">
                            </div>
                            <div>
                                <label>Shipper Account Number</label>
                                <input type="text" name="courier_account_number" value="<?php echo htmlspecialchars($courierCfg['account_number']); ?>" placeholder="e.g. 123456789" style="<?php echo $inputStyle; ?>">
                            </div>
                            <div>
                                <label>Hub Origin City &amp; Country</label>
                                <div style="display:grid; grid-template-columns:2fr 1fr 1fr; gap:8px;">
                                    <input type="text" name="courier_origin_city" value="<?php echo htmlspecialchars($courierCfg['origin_city']); ?>" placeholder="City" style="<?php echo $inputStyle; ?>">
                                    <input type="text" name="courier_origin_postal" value="<?php echo htmlspecialchars($courierCfg['origin_postal']); ?>" placeholder="Postal" style="<?php echo $inputStyle; ?>">
                                    <input type="text" name="courier_origin_country" value="<?php echo htmlspecialchars($courierCfg['origin_country']); ?>" placeholder="LK" maxlength="2" style="<?php echo $inputStyle; ?>">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="ship-panel">
                        <h3><i class="fas fa-truck" style="color:#B37812;"></i> Economy Shipping — Domestic Sri Lanka &amp; Fallback Zone Rates (LKR)</h3>
                        <p class="desc">Configured rates apply immediately to Sri Lanka domestic orders and serve as fallback zone tariffs displayed as <strong>Economy Shipping</strong> at checkout.</p>
                        <div class="ship-grid" style="margin-bottom:20px;">
                            <div>
                                <label>Sri Lanka Standard Delivery Fee (LKR)</label>
                                <input type="number" min="0" name="delivery_fee" value="<?php echo htmlspecialchars((string)$domesticFee); ?>" style="<?php echo $inputStyle; ?>">
                            </div>
                            <div>
                                <label>Sri Lanka Free Delivery Threshold (LKR)</label>
                                <input type="number" min="0" name="free_delivery_threshold" value="<?php echo htmlspecialchars((string)$freeThreshold); ?>" style="<?php echo $inputStyle; ?>">
                            </div>
                            <div>
                                <label>Rest of World Base Shipping Rate (LKR)</label>
                                <input type="number" min="0" name="rest_of_world_fee" value="<?php echo htmlspecialchars((string)($shippingCfg['rest_of_world'] ?? ShippingRatesDAL::DEFAULT_REST_OF_WORLD)); ?>" style="<?php echo $inputStyle; ?>">
                            </div>
                        </div>

                        <div style="overflow-x:auto;">
                            <table class="country-rate-table">
                                <thead>
                                    <tr>
                                        <th>Country</th>
                                        <th>Code</th>
                                        <th>Base Shipping Fee (LKR)</th>
                                        <th>Enabled at Checkout</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($shippingCfg['countries'] as $c): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars(trim(($c['flag'] ?? '') . ' ' . $c['name'])); ?></td>
                                        <td><code><?php echo htmlspecialchars($c['code']); ?></code></td>
                                        <td>
                                            <input type="number" min="0" name="country_fee[<?php echo htmlspecialchars($c['code']); ?>]" value="<?php echo (int)$c['fee']; ?>" style="width:140px; padding:7px 10px; border:1px solid #cbd5e1; border-radius:8px;">
                                        </td>
                                        <td>
                                            <input type="checkbox" name="country_enabled[<?php echo htmlspecialchars($c['code']); ?>]" value="1" <?php echo !empty($c['enabled']) ? 'checked' : ''; ?>>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="ship-panel">
                        <h3><i class="fas fa-warehouse" style="color:#B37812;"></i> Dispatch Destination (Cinnamon Lanka Hub Address)</h3>
                        <p class="desc">Customize the Cinnamon Lanka Hub receiving and dispatch address shown to suppliers on Order Details and printed on Admin Packing Slips &amp; Shipping Labels.</p>
                        <div class="ship-grid">
                            <div>
                                <label>Hub Desk / Facility Name</label>
                                <input type="text" name="hub_dispatch_name" value="<?php echo htmlspecialchars($hubAddress['name']); ?>" placeholder="Cinnamon Lanka — Receiving &amp; QC Desk" style="<?php echo $inputStyle; ?>">
                            </div>
                            <div>
                                <label>City</label>
                                <input type="text" name="hub_dispatch_city" value="<?php echo htmlspecialchars($hubAddress['city']); ?>" placeholder="Batapola" style="<?php echo $inputStyle; ?>">
                            </div>
                            <div class="full">
                                <label>Street / Facility Address</label>
                                <input type="text" name="hub_dispatch_address" value="<?php echo htmlspecialchars($hubAddress['address']); ?>" placeholder="No. 197/1, Pollawwa, Batapola" style="<?php echo $inputStyle; ?>">
                            </div>
                            <div>
                                <label>Country</label>
                                <input type="text" name="hub_dispatch_country" value="<?php echo htmlspecialchars($hubAddress['country']); ?>" placeholder="Sri Lanka" style="<?php echo $inputStyle; ?>">
                            </div>
                            <div>
                                <label>Hub Contact Phone</label>
                                <input type="text" name="hub_dispatch_phone" value="<?php echo htmlspecialchars($hubAddress['phone']); ?>" placeholder="+94 77 777 6492" style="<?php echo $inputStyle; ?>">
                            </div>
                            <div class="full">
                                <label>Hub Contact Email</label>
                                <input type="email" name="hub_dispatch_email" value="<?php echo htmlspecialchars($hubAddress['email']); ?>" placeholder="info@cinnamonlanka.com" style="<?php echo $inputStyle; ?>">
                            </div>
                        </div>
                    </div>

                    <div class="ship-panel">
                        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:8px;">
                            <h3 style="margin:0;"><i class="fas fa-boxes" style="color:#B37812;"></i> Supplier Courier / Postal Providers</h3>
                            <button type="button" onclick="addSupplierCourierRow()" style="padding:7px 14px; background:#FAF6EE; color:#96600A; border:1px solid #ead7b7; border-radius:8px; font-size:12px; font-weight:600; cursor:pointer;">
                                <i class="fas fa-plus"></i> Add Courier Provider
                            </button>
                        </div>
                        <p class="desc">Manage the list of Courier / Postal Providers available to suppliers when uploading waybill slips to send orders to Cinnamon Lanka Hub.</p>
                        <div id="supplierCourierList" style="display:flex; flex-direction:column; gap:10px;">
                            <?php foreach ($supplierCourierProviders as $prov): ?>
                            <div class="courier-prov-row" style="display:grid; grid-template-columns:1fr 1.2fr auto; gap:10px; align-items:center;">
                                <input type="text" name="courier_providers_name[]" value="<?php echo htmlspecialchars($prov['name']); ?>" placeholder="Provider Value (e.g. Domex)" required style="<?php echo $inputStyle; ?>">
                                <input type="text" name="courier_providers_label[]" value="<?php echo htmlspecialchars($prov['label']); ?>" placeholder="Display Label (e.g. Domex Domestic Express)" required style="<?php echo $inputStyle; ?>">
                                <button type="button" onclick="removeSupplierCourierRow(this)" title="Remove provider" style="padding:10px 12px; background:#fef2f2; color:#dc2626; border:1px solid #fecaca; border-radius:8px; cursor:pointer;">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <button type="submit" style="padding:13px 28px; background:linear-gradient(135deg,#0d1137,#1a1f4e); color:#fff; border:none; border-radius:10px; font-family:Poppins,sans-serif; font-size:14px; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:8px;">
                        <i class="fas fa-save"></i> Save Shipping &amp; Courier API Settings
                    </button>
                </form>

                <?php include __DIR__ . '/partials/admin-footer.php'; ?>
            </div>
        </main>
    </div>
    <script>
    function addSupplierCourierRow() {
        var list = document.getElementById('supplierCourierList');
        if (!list) return;
        var row = document.createElement('div');
        row.className = 'courier-prov-row';
        row.style.cssText = 'display:grid; grid-template-columns:1fr 1.2fr auto; gap:10px; align-items:center;';
        row.innerHTML = '<input type="text" name="courier_providers_name[]" placeholder="Provider Value (e.g. Koombiyo)" required style="<?php echo htmlspecialchars($inputStyle, ENT_QUOTES); ?>">' +
            '<input type="text" name="courier_providers_label[]" placeholder="Display Label (e.g. Koombiyo Express)" required style="<?php echo htmlspecialchars($inputStyle, ENT_QUOTES); ?>">' +
            '<button type="button" onclick="removeSupplierCourierRow(this)" title="Remove provider" style="padding:10px 12px; background:#fef2f2; color:#dc2626; border:1px solid #fecaca; border-radius:8px; cursor:pointer;"><i class="fas fa-trash"></i></button>';
        list.appendChild(row);
    }
    function removeSupplierCourierRow(btn) {
        var list = document.getElementById('supplierCourierList');
        if (!list || list.querySelectorAll('.courier-prov-row').length <= 1) {
            alert('At least one supplier courier provider is required.');
            return;
        }
        btn.closest('.courier-prov-row').remove();
    }
    </script>
</body>
</html>
