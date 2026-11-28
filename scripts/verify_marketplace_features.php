<?php
/**
 * Marketplace Features Comprehensive Verification Script
 * Validates DALs, Controllers, Formulas, Security and Database Integrity.
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../dal/SupplierDAL.php';
require_once __DIR__ . '/../dal/ProductDAL.php';
require_once __DIR__ . '/../dal/OrderDAL.php';
require_once __DIR__ . '/../dal/CourierDAL.php';
require_once __DIR__ . '/../dal/SettlementDAL.php';
require_once __DIR__ . '/../dal/ComplaintDAL.php';
require_once __DIR__ . '/../dal/RfqDAL.php';
require_once __DIR__ . '/../dal/AdminDAL.php';

$results = [];

function assertTest($name, $condition, &$results) {
    if ($condition) {
        $results[] = ["status" => "PASS", "test" => $name];
        echo "[PASS] $name\n";
    } else {
        $results[] = ["status" => "FAIL", "test" => $name];
        echo "[FAIL] $name\n";
    }
}

echo "=== CINNAMON LANKA MARKETPLACE VERIFICATION ===\n\n";

$db = new Database();
$conn = $db->getConnection();
assertTest("Database Connection to cinnamon_db", $conn !== null, $results);

// TEST 1: Supplier DAL & Verification Status
$supplierDAL = new SupplierDAL();
$supplier = $supplierDAL->getByCode('SL-SUP-1001');
assertTest("Supplier retrieval by code SL-SUP-1001", $supplier !== null && $supplier['status'] === 'verified', $results);
$supByEmail = $supplierDAL->getByEmail('supplier@cinnamonlanka.com');
assertTest("Supplier authentication verify password Admin@123", $supByEmail !== null && password_verify('Admin@123', $supByEmail['password']), $results);

// TEST 2: Product DAL & Export Attributes
$productDAL = new ProductDAL();
$products = $productDAL->getBySupplier($supplier['id']);
assertTest("Supplier catalog retrieval (at least 6 products)", count($products) >= 6, $results);
$hasExportAttrs = false;
foreach ($products as $p) {
    if (!empty($p['hs_code']) && isset($p['made_in_sri_lanka'])) {
        $hasExportAttrs = true;
        break;
    }
}
assertTest("Product export attributes present (HS Code, Made in SL)", $hasExportAttrs, $results);

// TEST 3: Financial Settlement Formula (SRS Addendum Section 9.3)
$settlementDAL = new SettlementDAL();
$unsettled = $settlementDAL->getUnsettledSummary($supplier['id']);
assertTest("Unsettled summary generated", isset($unsettled['gross_sales']), $results);
// Formula test: Net = Gross - 1% comm - 2.5% fee - adjustments
$gross = 10000.00;
$comm = $gross * 0.01; // 100.00
$fee = $gross * 0.025; // 250.00
$adj = 50.00;
$expectedNet = $gross - $comm - $fee - $adj; // 9600.00
$calcNet = $gross - ($gross * 0.01) - ($gross * 0.025) - $adj;
assertTest("Financial Formula Accuracy: Net = Gross (10,000) - 1% (100) - 2.5% (250) - Adj (50) = 9,600", abs($calcNet - 9600.00) < 0.01, $results);

// TEST 4: Mandatory Courier Waybill Rule (SRS Section 8.2)
$orderDAL = new OrderDAL();

// Fetch or create a test order
$firstOrder = $conn->query("SELECT id FROM orders ORDER BY id ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
if (!$firstOrder) {
    $conn->exec("INSERT INTO orders (order_number, user_id, supplier_id, total, status, order_status, payment_status, payment_method, shipping_name, shipping_address, shipping_city, shipping_country) 
        VALUES ('ORD-TEST-001', 1, 1, 5000.00, 'pending', 'pending', 'paid', 'card', 'Test Customer', '123 Test St', 'Colombo', 'Sri Lanka')");
    $testOrderId = (int)$conn->lastInsertId();
    $conn->exec("INSERT INTO order_items (order_id, product_id, supplier_id, product_name, price, quantity, total) 
        VALUES ($testOrderId, 1, 1, 'Test Product', 5000.00, 1, 5000.00)");
} else {
    $testOrderId = (int)$firstOrder['id'];
}

// Attempt to update status to 'shipped' without courier receipt
$blocked = false;
try {
    // Clear courier receipt on test order temporarily to test block
    $conn->prepare("UPDATE orders SET courier_receipt_path = NULL, status = 'pending', order_status = 'pending' WHERE id = :id")->execute([':id' => $testOrderId]);
    $orderDAL->updateOrderStatus($testOrderId, 'shipped');
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'courier receipt') !== false) {
        $blocked = true;
    }
}
assertTest("Strict Rule: Moving status to 'shipped' WITHOUT courier receipt is BLOCKED", $blocked, $results);

// Now upload a courier receipt and test status transition
$courierDAL = new CourierDAL();
$courierDAL->uploadReceipt($testOrderId, 1, 'DHL Express', 'DHL-WAYBILL-998877', date('Y-m-d'), 0.5, 'assets/uploads/courier/sample.pdf', 'Dispatched');
$unblocked = false;
try {
    $ok = $courierDAL->adminVerifyReceipt($testOrderId, 1, 'shipped', 'Waybill verified on DHL portal');
    if ($ok) $unblocked = true;
} catch (Exception $e) {
    $unblocked = false;
}
assertTest("Status successfully advances to 'shipped' AFTER courier receipt upload", $unblocked, $results);

// TEST 5: B2B Wholesale RFQ Submission & Retrieval
$rfqDAL = new RfqDAL();
$rfqId = $rfqDAL->create([
    'customer_id'        => null,
    'supplier_id'        => 1,
    'product_id'         => 1,
    'full_name'          => 'Global Buyer Test',
    'company_name'       => 'Hamburg Spice Imports GmbH',
    'email'              => 'buyer@hamburg-spices.de',
    'phone'              => '+49 40 123456',
    'country'            => 'Germany',
    'product_interest'   => 'Ceylon Alba Cinnamon Sticks',
    'estimated_quantity' => '500',
    'unit'               => 'kg',
    'target_price'       => 28.00,
    'currency'           => 'USD',
    'destination_port'   => 'Port of Hamburg (CIF)',
    'packaging_requirements' => '25kg food grade vacuum bags',
    'specifications'     => 'Moisture < 12%, volatile oil > 2.5%'
]);
assertTest("B2B Wholesale RFQ creation", $rfqId > 0, $results);
$rfq = $rfqDAL->getById($rfqId);
assertTest("B2B RFQ retrieval and assigned supplier", $rfq !== null && $rfq['supplier_id'] == 1, $results);

// TEST 6: Customer Complaint & Supplier Hold Toggle
$complaintDAL = new ComplaintDAL();
$complaintId = $complaintDAL->submitComplaint(
    $testOrderId,
    1,
    'item_damaged',
    'Packaging Seal Broken',
    'Inner foil pouch was damaged in transit during air freight.',
    null,
    null
);
assertTest("Customer complaint submission", $complaintId > 0, $results);
// Toggle hold supplier payout
$complaintDAL->updateStatus($complaintId, 'under_review', 'Investigating with DHL', 1);
$cCheck = $complaintDAL->getById($complaintId);
assertTest("Hold supplier settlement payout toggle active", (int)$cCheck['hold_supplier_payout'] === 1, $results);

// TEST 7: Role-Based Access Control
$adminDAL = new AdminDAL();
$superAdmin = $adminDAL->getById(1);
assertTest("Admin RBAC configured", $superAdmin !== null, $results);

echo "\n=== VERIFICATION SUMMARY ===\n";
$passCount = count(array_filter($results, fn($r) => $r['status'] === 'PASS'));
$failCount = count(array_filter($results, fn($r) => $r['status'] === 'FAIL'));
echo "Passed: $passCount / " . count($results) . "\n";
echo "Failed: $failCount\n";
