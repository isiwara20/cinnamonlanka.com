<?php
/**
 * Cinnamon Lanka Multi-Vendor Marketplace — Supplier Product Controller
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/ProductDAL.php';
require_once __DIR__ . '/../dal/SupplierDAL.php';

if (empty($_SESSION['supplier_logged_in']) || empty($_SESSION['supplier_id'])) {
    header('Location: ' . BASE_URL . 'supplier/login.php');
    exit;
}

$supplierId = (int)$_SESSION['supplier_id'];
$supplierDAL = new SupplierDAL();
$supplier = $supplierDAL->getById($supplierId);

// Check if verified: unverified suppliers cannot submit products to live catalog
if (!$supplier || $supplier['status'] !== 'verified') {
    $_SESSION['supplier_flash'] = [
        'type' => 'error',
        'message' => 'Your supplier account is pending verification. You can add and publish products once your documents and bank details are approved by Admin.'
    ];
    header('Location: ' . BASE_URL . 'supplier/products.php');
    exit;
}

$productDAL = new ProductDAL();
$action = $_GET['action'] ?? $_POST['action'] ?? '';

function handleProductUpload(string $field): ?string
{
    if (empty($_FILES[$field]['tmp_name']) || !is_uploaded_file($_FILES[$field]['tmp_name'])) {
        return null;
    }
    $file = $_FILES[$field];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }

    $allowed = ['image/jpeg', 'image/png', 'image/webp'];
    $mime = function_exists('lumak_detect_mime_type')
        ? lumak_detect_mime_type($file['tmp_name'], $file['name'] ?? null)
        : '';
    if ($mime === '') {
        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            $mime = $finfo ? (string)@finfo_file($finfo, $file['tmp_name']) : '';
            if ($finfo) @finfo_close($finfo);
        } elseif (function_exists('mime_content_type')) {
            $mime = (string)@mime_content_type($file['tmp_name']);
        }
    }

    if (!in_array($mime, $allowed, true)) {
        return null;
    }

    $ext = match ($mime) {
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        default => 'jpg'
    };

    $dir = dirname(__DIR__) . '/assets/uploads/products';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    $filename = 'prod_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest = $dir . '/' . $filename;
    if (move_uploaded_file($file['tmp_name'], $dest)) {
        require_once __DIR__ . '/../services/ImageOptimizer.php';
        $normalizedPath = ImageOptimizer::optimizeProductSquare($dest, 800, 82);
        if (is_string($normalizedPath) && file_exists($normalizedPath)) {
            $filename = basename($normalizedPath);
        }
        return 'assets/uploads/products/' . $filename;
    }
    return null;
}

switch ($action) {
    case 'save':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . 'supplier/products.php');
            exit;
        }

        $productId = !empty($_POST['product_id']) ? (int)$_POST['product_id'] : null;
        $name = trim($_POST['name'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        if (empty($slug)) {
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
        }

        $categoryId = (int)($_POST['category_id'] ?? 0);
        $subcategoryId = !empty($_POST['subcategory_id']) ? (int)$_POST['subcategory_id'] : null;
        $price = (float)($_POST['price'] ?? 0);
        $originalPrice = !empty($_POST['original_price']) ? (float)$_POST['original_price'] : null;
        $stock = (int)($_POST['stock'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $details = trim($_POST['details'] ?? '');

        // Main Image
        $uploadedMain = handleProductUpload('image');
        $existingImage = $_POST['existing_image'] ?? '';
        $mainImage = $uploadedMain ?: $existingImage;

        if (empty($name) || empty($categoryId) || $price <= 0) {
            $_SESSION['supplier_flash'] = ['type' => 'error', 'message' => 'Please provide a valid product name, category, and selling price.'];
            header('Location: ' . BASE_URL . 'supplier/add-product.php' . ($productId ? "?id=$productId" : ''));
            exit;
        }

        $productData = [
            'supplier_id' => $supplierId,
            'category_id' => $categoryId,
            'subcategory_id' => $subcategoryId,
            'name' => $name,
            'slug' => $slug,
            'description' => $description,
            'details' => $details,
            'price' => $price,
            'original_price' => $originalPrice,
            'stock' => $stock,
            'image' => $mainImage,
            'images' => '',
            'author' => $supplier['business_name'] ?: 'Cinnamon Lanka Supplier',
            'made_in_sri_lanka' => !empty($_POST['made_in_sri_lanka']) ? 1 : 0,
            'verified_supplier_badge' => 1,
            'export_ready' => !empty($_POST['export_ready']) ? 1 : 0,
            'quality_verified' => !empty($_POST['quality_verified']) ? 1 : 0,
            'hs_code' => trim($_POST['hs_code'] ?? ''),
            'weight_kg' => !empty($_POST['weight_kg']) ? (float)$_POST['weight_kg'] : null,
            'package_dimensions' => trim($_POST['package_dimensions'] ?? ''),
            'origin_district' => trim($_POST['origin_district'] ?? $supplier['district'] ?? 'Galle'),
            'ingredients' => trim($_POST['ingredients'] ?? ''),
            'certifications' => trim($_POST['certifications'] ?? ''),
            'min_order_qty' => !empty($_POST['min_order_qty']) ? (int)$_POST['min_order_qty'] : 1,
            'wholesale_price' => !empty($_POST['wholesale_price']) ? (float)$_POST['wholesale_price'] : null,
            'wholesale_moq' => !empty($_POST['wholesale_moq']) ? (int)$_POST['wholesale_moq'] : null,
        ];

        try {
            $savedId = $productDAL->saveSupplierProduct($productData, $productId);
            if ($savedId) {
                $_SESSION['supplier_flash'] = [
                    'type' => 'success',
                    'message' => $productId ? 'Product updated and submitted for Admin approval!' : 'Product added and submitted for Admin approval!'
                ];
            } else {
                $_SESSION['supplier_flash'] = ['type' => 'error', 'message' => 'Failed to save product. Please check your inputs.'];
            }
        } catch (\Throwable $e) {
            $_SESSION['supplier_flash'] = ['type' => 'error', 'message' => 'Error: ' . $e->getMessage()];
        }

        header('Location: ' . BASE_URL . 'supplier/products.php');
        exit;
        break;

    case 'delete':
        $id = (int)($_GET['id'] ?? 0);
        $prod = $productDAL->getById($id);
        if ($prod && (int)$prod['supplier_id'] === $supplierId) {
            $productDAL->delete($id);
            $_SESSION['supplier_flash'] = ['type' => 'success', 'message' => 'Product deleted successfully.'];
        } else {
            $_SESSION['supplier_flash'] = ['type' => 'error', 'message' => 'Unauthorized product delete.'];
        }
        header('Location: ' . BASE_URL . 'supplier/products.php');
        exit;
        break;

    default:
        header('Location: ' . BASE_URL . 'supplier/products.php');
        exit;
}
