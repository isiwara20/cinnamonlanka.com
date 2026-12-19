<?php
/**
 * ReportDAL — Data Access Layer for Condition-Wise Reports
 * Powers Admin and Supplier analytical reporting, aggregations, and CSV exports.
 */
require_once __DIR__ . '/../config/database.php';

class ReportDAL
{
    private PDO $db;

    public function __construct()
    {
        $database = new Database();
        $conn = $database->getConnection();
        if (!$conn) {
            throw new RuntimeException("Database connection failed for reports.");
        }
        $this->db = $conn;
    }

    /**
     * Admin: Orders & Sales Report with condition filters
     */
    public function getAdminOrdersReport(array $filters = []): array
    {
        $where = ["1=1"];
        $params = [];

        // Date range
        if (!empty($filters['date_from'])) {
            $where[] = "DATE(o.created_at) >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = "DATE(o.created_at) <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }

        // Order fulfillment status
        if (!empty($filters['order_status']) && $filters['order_status'] !== 'all') {
            $where[] = "(o.order_status = :order_status OR o.status = :order_status2)";
            $params[':order_status'] = $filters['order_status'];
            $params[':order_status2'] = $filters['order_status'];
        }

        // Payment status
        if (!empty($filters['payment_status']) && $filters['payment_status'] !== 'all') {
            $where[] = "o.payment_status = :payment_status";
            $params[':payment_status'] = $filters['payment_status'];
        }

        // Payment method
        if (!empty($filters['payment_method']) && $filters['payment_method'] !== 'all') {
            $where[] = "o.payment_method = :payment_method";
            $params[':payment_method'] = $filters['payment_method'];
        }

        // Supplier filter
        if (!empty($filters['supplier_id']) && $filters['supplier_id'] !== 'all') {
            $where[] = "EXISTS (SELECT 1 FROM order_items oi WHERE oi.order_id = o.id AND oi.supplier_id = :supplier_id)";
            $params[':supplier_id'] = (int)$filters['supplier_id'];
        }

        $whereClause = implode(" AND ", $where);

        $sql = "SELECT o.*,
                COALESCE((SELECT SUM(quantity) FROM order_items WHERE order_id = o.id), 1) as total_items_count,
                COALESCE((SELECT SUM(commission_amount) FROM order_items WHERE order_id = o.id), 0) as total_commission,
                COALESCE((SELECT SUM(payment_fee_amount) FROM order_items WHERE order_id = o.id), 0) as total_gateway_fee,
                COALESCE((SELECT SUM(supplier_net_payable) FROM order_items WHERE order_id = o.id), 0) as total_net_payable
                FROM orders o
                WHERE $whereClause
                ORDER BY o.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Compute summary metrics
        $summary = [
            'total_orders'    => count($rows),
            'gross_revenue'   => 0.0,
            'total_items'     => 0,
            'total_discount'  => 0.0,
            'total_delivery'  => 0.0,
            'total_comm'      => 0.0,
            'total_net'       => 0.0,
            'avg_order_value' => 0.0,
        ];

        foreach ($rows as $r) {
            $summary['gross_revenue'] += (float)($r['total'] ?? 0);
            $summary['total_items'] += (int)($r['total_items_count'] ?? 1);
            $summary['total_discount'] += (float)($r['discount'] ?? 0);
            $summary['total_delivery'] += (float)($r['delivery_fee'] ?? 0);
            $summary['total_comm'] += (float)($r['total_commission'] ?? 0);
            $summary['total_net'] += (float)($r['total_net_payable'] ?? 0);
        }

        if ($summary['total_orders'] > 0) {
            $summary['avg_order_value'] = $summary['gross_revenue'] / $summary['total_orders'];
        }

        return ['rows' => $rows, 'summary' => $summary];
    }

    /**
     * Admin: Supplier Settlements & Financial Performance Report
     */
    public function getAdminSuppliersFinancialReport(array $filters = []): array
    {
        $where = ["1=1"];
        $params = [];

        if (!empty($filters['date_from'])) {
            $where[] = "DATE(o.created_at) >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = "DATE(o.created_at) <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }
        if (!empty($filters['supplier_id']) && $filters['supplier_id'] !== 'all') {
            $where[] = "oi.supplier_id = :supplier_id";
            $params[':supplier_id'] = (int)$filters['supplier_id'];
        }
        if (!empty($filters['settlement_status']) && $filters['settlement_status'] !== 'all') {
            $where[] = "oi.settlement_status = :settlement_status";
            $params[':settlement_status'] = $filters['settlement_status'];
        }

        $whereClause = implode(" AND ", $where);

        $sql = "SELECT 
                    s.id as supplier_id,
                    s.supplier_code,
                    s.business_name,
                    s.full_name as contact_person,
                    s.phone as contact_phone,
                    COUNT(DISTINCT oi.order_id) as total_orders,
                    SUM(oi.quantity) as total_units_sold,
                    SUM(oi.total) as total_gross_sales,
                    SUM(oi.commission_amount) as total_commission_fee,
                    SUM(oi.payment_fee_amount) as total_gateway_fee,
                    SUM(oi.supplier_net_payable) as total_net_payable,
                    SUM(CASE WHEN oi.settlement_status = 'settled' THEN oi.supplier_net_payable ELSE 0 END) as settled_amount,
                    SUM(CASE WHEN oi.settlement_status != 'settled' THEN oi.supplier_net_payable ELSE 0 END) as pending_settlement_amount
                FROM order_items oi
                JOIN orders o ON o.id = oi.order_id
                JOIN suppliers s ON s.id = oi.supplier_id
                WHERE $whereClause
                GROUP BY s.id, s.supplier_code, s.business_name, s.full_name, s.phone
                ORDER BY total_gross_sales DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $summary = [
            'suppliers_count'   => count($rows),
            'total_gross'       => 0.0,
            'total_commission'  => 0.0,
            'total_gateway_fee' => 0.0,
            'total_net'         => 0.0,
            'total_settled'     => 0.0,
            'total_pending'     => 0.0,
        ];

        foreach ($rows as $r) {
            $summary['total_gross'] += (float)$r['total_gross_sales'];
            $summary['total_commission'] += (float)$r['total_commission_fee'];
            $summary['total_gateway_fee'] += (float)$r['total_gateway_fee'];
            $summary['total_net'] += (float)$r['total_net_payable'];
            $summary['total_settled'] += (float)$r['settled_amount'];
            $summary['total_pending'] += (float)$r['pending_settlement_amount'];
        }

        return ['rows' => $rows, 'summary' => $summary];
    }

    /**
     * Admin: Product Stock & Inventory Report
     */
    public function getAdminInventoryReport(array $filters = []): array
    {
        $where = ["1=1"];
        $params = [];

        if (!empty($filters['supplier_id']) && $filters['supplier_id'] !== 'all') {
            $where[] = "p.supplier_id = :supplier_id";
            $params[':supplier_id'] = (int)$filters['supplier_id'];
        }
        if (!empty($filters['category_id']) && $filters['category_id'] !== 'all') {
            $where[] = "p.category_id = :category_id";
            $params[':category_id'] = (int)$filters['category_id'];
        }
        if (!empty($filters['approval_status']) && $filters['approval_status'] !== 'all') {
            $where[] = "p.approval_status = :approval_status";
            $params[':approval_status'] = $filters['approval_status'];
        }
        if (!empty($filters['stock_condition'])) {
            if ($filters['stock_condition'] === 'out_of_stock') {
                $where[] = "p.stock <= 0";
            } elseif ($filters['stock_condition'] === 'low_stock') {
                $threshold = (int)($filters['threshold'] ?? 5);
                $where[] = "p.stock > 0 AND p.stock <= :threshold";
                $params[':threshold'] = $threshold;
            } elseif ($filters['stock_condition'] === 'in_stock') {
                $threshold = (int)($filters['threshold'] ?? 5);
                $where[] = "p.stock > :threshold";
                $params[':threshold'] = $threshold;
            }
        }

        $whereClause = implode(" AND ", $where);

        $sql = "SELECT p.*, 
                c.name as category_name,
                s.business_name as supplier_name,
                s.supplier_code,
                COALESCE((SELECT SUM(quantity) FROM order_items WHERE product_id = p.id), 0) as total_units_sold,
                COALESCE((SELECT SUM(total) FROM order_items WHERE product_id = p.id), 0) as lifetime_revenue
                FROM products p
                LEFT JOIN categories c ON c.id = p.category_id
                LEFT JOIN suppliers s ON s.id = p.supplier_id
                WHERE $whereClause
                ORDER BY p.stock ASC, p.name ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $summary = [
            'total_products' => count($rows),
            'total_stock'    => 0,
            'out_of_stock'   => 0,
            'low_stock'      => 0,
            'stock_value'    => 0.0,
        ];

        foreach ($rows as $r) {
            $st = (int)$r['stock'];
            $summary['total_stock'] += $st;
            if ($st <= 0) $summary['out_of_stock']++;
            elseif ($st <= 5) $summary['low_stock']++;
            $summary['stock_value'] += ($st * (float)$r['price']);
        }

        return ['rows' => $rows, 'summary' => $summary];
    }

    /**
     * Supplier: Scoped Sales & Orders Report
     */
    public function getSupplierOrdersReport(int $supplierId, array $filters = []): array
    {
        $where = [
            "oi.supplier_id = :sid",
            "(o.shipping_country IS NULL OR TRIM(o.shipping_country) = '' OR UPPER(TRIM(o.shipping_country)) IN ('LK', 'SRI LANKA'))",
        ];
        $params = [':sid' => $supplierId];

        if (!empty($filters['date_from'])) {
            $where[] = "DATE(o.created_at) >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = "DATE(o.created_at) <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }
        if (!empty($filters['order_status']) && $filters['order_status'] !== 'all') {
            $where[] = "(o.order_status = :order_status OR o.status = :order_status2)";
            $params[':order_status'] = $filters['order_status'];
            $params[':order_status2'] = $filters['order_status'];
        }
        if (!empty($filters['payment_status']) && $filters['payment_status'] !== 'all') {
            $where[] = "o.payment_status = :payment_status";
            $params[':payment_status'] = $filters['payment_status'];
        }
        if (!empty($filters['settlement_status']) && $filters['settlement_status'] !== 'all') {
            $where[] = "oi.settlement_status = :settlement_status";
            $params[':settlement_status'] = $filters['settlement_status'];
        }

        $whereClause = implode(" AND ", $where);

        $sql = "SELECT 
                    oi.*,
                    o.order_number,
                    o.created_at as order_date,
                    o.full_name as customer_name,
                    o.city as shipping_city,
                    o.shipping_country,
                    o.order_status,
                    o.status as legacy_status,
                    o.payment_status,
                    o.payment_method,
                    o.courier_company,
                    o.tracking_id
                FROM order_items oi
                JOIN orders o ON o.id = oi.order_id
                WHERE $whereClause
                ORDER BY o.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $summary = [
            'total_items_sold'  => 0,
            'total_orders'      => count(array_unique(array_column($rows, 'order_id'))),
            'gross_sales'       => 0.0,
            'marketplace_fee'   => 0.0,
            'gateway_fee'       => 0.0,
            'net_payable'       => 0.0,
            'settled_amount'    => 0.0,
            'pending_settlement'=> 0.0,
        ];

        foreach ($rows as $r) {
            $summary['total_items_sold'] += (int)$r['quantity'];
            $summary['gross_sales'] += (float)$r['total'];
            $summary['marketplace_fee'] += (float)$r['commission_amount'];
            $summary['gateway_fee'] += (float)$r['payment_fee_amount'];
            $summary['net_payable'] += (float)$r['supplier_net_payable'];
            if (($r['settlement_status'] ?? '') === 'settled') {
                $summary['settled_amount'] += (float)$r['supplier_net_payable'];
            } else {
                $summary['pending_settlement'] += (float)$r['supplier_net_payable'];
            }
        }

        return ['rows' => $rows, 'summary' => $summary];
    }

    /**
     * Supplier: Scoped Product Inventory Report
     */
    public function getSupplierInventoryReport(int $supplierId, array $filters = []): array
    {
        $where = ["p.supplier_id = :sid"];
        $params = [':sid' => $supplierId];

        if (!empty($filters['category_id']) && $filters['category_id'] !== 'all') {
            $where[] = "p.category_id = :category_id";
            $params[':category_id'] = (int)$filters['category_id'];
        }
        if (!empty($filters['approval_status']) && $filters['approval_status'] !== 'all') {
            $where[] = "p.approval_status = :approval_status";
            $params[':approval_status'] = $filters['approval_status'];
        }
        if (!empty($filters['stock_condition'])) {
            if ($filters['stock_condition'] === 'out_of_stock') {
                $where[] = "p.stock <= 0";
            } elseif ($filters['stock_condition'] === 'low_stock') {
                $where[] = "p.stock > 0 AND p.stock <= 5";
            } elseif ($filters['stock_condition'] === 'in_stock') {
                $where[] = "p.stock > 5";
            }
        }

        $whereClause = implode(" AND ", $where);

        $sql = "SELECT p.*, c.name as category_name,
                COALESCE((SELECT SUM(quantity) FROM order_items WHERE product_id = p.id AND supplier_id = :sid2), 0) as total_units_sold,
                COALESCE((SELECT SUM(supplier_net_payable) FROM order_items WHERE product_id = p.id AND supplier_id = :sid3), 0) as lifetime_net_earnings
                FROM products p
                LEFT JOIN categories c ON c.id = p.category_id
                WHERE $whereClause
                ORDER BY p.stock ASC, p.name ASC";

        $params[':sid2'] = $supplierId;
        $params[':sid3'] = $supplierId;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $summary = [
            'total_products' => count($rows),
            'total_stock'    => 0,
            'out_of_stock'   => 0,
            'low_stock'      => 0,
            'stock_value'    => 0.0,
        ];

        foreach ($rows as $r) {
            $st = (int)$r['stock'];
            $summary['total_stock'] += $st;
            if ($st <= 0) $summary['out_of_stock']++;
            elseif ($st <= 5) $summary['low_stock']++;
            $summary['stock_value'] += ($st * (float)$r['price']);
        }

        return ['rows' => $rows, 'summary' => $summary];
    }

    /**
     * Helper to output CSV download directly to browser
     */
    public static function outputCsv(string $filename, array $headers, array $data): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');
        // Add BOM for Excel UTF-8 support
        fputs($out, "\xEF\xBB\xBF");
        fputcsv($out, $headers);

        foreach ($data as $row) {
            fputcsv($out, $row);
        }

        fclose($out);
        exit;
    }
}
