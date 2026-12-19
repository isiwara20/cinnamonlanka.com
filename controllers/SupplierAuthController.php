<?php
/**
 * Cinnamon Lanka Multi-Vendor Marketplace — Supplier Auth Controller
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/SupplierDAL.php';
require_once __DIR__ . '/../helpers/supplier_notifications.php';
require_once __DIR__ . '/../helpers/recaptcha.php';
require_once __DIR__ . '/../services/AsyncMailQueue.php';

if (!function_exists('handleSupplierFileUpload')) {
    function handleSupplierFileUpload(string $field, string $prefix, ?string &$error = null): ?string
    {
        if (!isset($_FILES[$field]) || !is_array($_FILES[$field])) {
            return null;
        }

        $file = $_FILES[$field];
        $errorCode = $file['error'] ?? UPLOAD_ERR_NO_FILE;

        if ($errorCode === UPLOAD_ERR_NO_FILE || empty($file['name'])) {
            return null;
        }

        if ($errorCode !== UPLOAD_ERR_OK) {
            $maxUpload = ini_get('upload_max_filesize') ?: '5M';
            $error = match ($errorCode) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => "File '{$file['name']}' exceeds the server upload limit ({$maxUpload}). Please compress or choose a file under 5MB.",
                UPLOAD_ERR_PARTIAL => "Upload of '{$file['name']}' was interrupted by network connection. Please try again.",
                default => "Upload error ({$errorCode}) for '{$file['name']}'."
            };
            return null;
        }

        if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            $error = "Temporary upload validation failed for '{$file['name']}'.";
            return null;
        }

        $origName = $file['name'] ?? '';
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

        // 1. Check MIME via helper if available
        $mime = '';
        if (function_exists('lumak_detect_mime_type')) {
            $mime = lumak_detect_mime_type($file['tmp_name'], $origName);
        }

        // 2. Direct PDF magic bytes check (works on 100% of servers with zero extensions)
        if (($mime === '' || $mime === 'application/octet-stream') && is_readable($file['tmp_name'])) {
            $h = @fopen($file['tmp_name'], 'rb');
            if ($h) {
                $bytes = fread($h, 4);
                fclose($h);
                if ($bytes === '%PDF') {
                    $mime = 'application/pdf';
                }
            }
        }

        // 3. Image validation via getimagesize if image extension
        if (($mime === '' || $mime === 'application/octet-stream') && function_exists('getimagesize')) {
            $img = @getimagesize($file['tmp_name']);
            if (!empty($img['mime'])) {
                $mime = strtolower($img['mime']);
            }
        }

        // 4. Fallback to client provided type
        if (($mime === '' || $mime === 'application/octet-stream') && !empty($file['type'])) {
            $mime = strtolower(trim($file['type']));
        }

        $allowedExts = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];
        $allowedMimes = [
            'application/pdf', 'application/x-pdf', 'application/acrobat', 'applications/vnd.pdf', 'text/pdf',
            'image/jpeg', 'image/pjpeg', 'image/jpg',
            'image/png', 'image/x-png',
            'image/webp'
        ];

        $isValidExt = in_array($ext, $allowedExts, true);
        $isValidMime = in_array($mime, $allowedMimes, true) || $mime === '' || $mime === 'application/octet-stream';

        if (!$isValidExt && !in_array($mime, $allowedMimes, true)) {
            $error = "Invalid file type ('{$ext}'). Only PDF, JPG, PNG, and WebP documents are accepted.";
            return null;
        }

        // Standardize clean output extension
        $cleanExt = match ($ext) {
            'pdf' => 'pdf',
            'png' => 'png',
            'webp' => 'webp',
            default => ($mime === 'application/pdf' ? 'pdf' : 'jpg')
        };

        $dir = dirname(__DIR__) . '/assets/uploads/suppliers';
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
            @chmod($dir, 0777);
        }

        $filename = $prefix . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $cleanExt;
        $dest = $dir . '/' . $filename;
        if (move_uploaded_file($file['tmp_name'], $dest)) {
            @chmod($dest, 0644);
            return 'assets/uploads/suppliers/' . $filename;
        }

        $error = "Could not save uploaded document to server storage. Please verify folder permissions.";
        return null;
    }
}

class SupplierAuthController
{
    private SupplierDAL $supplierDAL;

    public function __construct()
    {
        $this->supplierDAL = new SupplierDAL();
    }

    private function jsonResponse(array $payload, int $status = 200): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * AJAX: Send 6-digit email verification OTP for supplier registration
     */
    public function sendEmailOtp(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            $this->jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
        }

        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->jsonResponse(['success' => false, 'message' => 'Please enter a valid email address first.'], 400);
        }

        if ($this->supplierDAL->getByEmail($email)) {
            $this->jsonResponse(['success' => false, 'message' => 'A supplier account with this email address already exists. Please log in instead.'], 409);
        }

        $now = time();
        $otpState = $_SESSION['supplier_email_otp'] ?? null;
        if (is_array($otpState) && ($otpState['email'] ?? '') === $email) {
            $lastSent = (int)($otpState['last_sent'] ?? 0);
            if ($now - $lastSent < 30) {
                $wait = 30 - ($now - $lastSent);
                $this->jsonResponse(['success' => false, 'message' => "Please wait {$wait} seconds before requesting another code."], 429);
            }
        }

        $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $sent = ezymart_supplier_send_email_otp($email, $otp);
        if (!$sent) {
            $this->jsonResponse(['success' => false, 'message' => 'Could not send verification email right now. Please check your email address or try again shortly.'], 500);
        }

        $_SESSION['supplier_email_otp'] = [
            'email' => $email,
            'hash' => password_hash($otp, PASSWORD_DEFAULT),
            'expires_at' => $now + 600,
            'last_sent' => $now,
            'attempts' => 0,
        ];
        unset($_SESSION['supplier_verified_email'], $_SESSION['supplier_verified_at']);

        $this->jsonResponse([
            'success' => true,
            'message' => 'A 6-digit verification code has been sent to ' . $email . '.',
        ]);
    }

    /**
     * AJAX: Verify 6-digit email verification OTP for supplier registration
     */
    public function verifyEmailOtp(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            $this->jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
        }

        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $code = preg_replace('/\D+/', '', trim((string)($_POST['code'] ?? '')));

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->jsonResponse(['success' => false, 'message' => 'Invalid email address.'], 400);
        }
        if (strlen($code) !== 6) {
            $this->jsonResponse(['success' => false, 'message' => 'Please enter the 6-digit verification code.'], 400);
        }

        $otpState = $_SESSION['supplier_email_otp'] ?? null;
        if (!is_array($otpState) || ($otpState['email'] ?? '') !== $email) {
            $this->jsonResponse(['success' => false, 'message' => 'Please request a verification code for this email address first.'], 400);
        }

        if (time() > (int)($otpState['expires_at'] ?? 0)) {
            $this->jsonResponse(['success' => false, 'message' => 'Verification code has expired. Please request a new code.'], 400);
        }

        $attempts = (int)($otpState['attempts'] ?? 0);
        if ($attempts >= 5) {
            $this->jsonResponse(['success' => false, 'message' => 'Too many failed attempts. Please request a new verification code.'], 429);
        }

        if (!password_verify($code, (string)($otpState['hash'] ?? ''))) {
            $_SESSION['supplier_email_otp']['attempts'] = $attempts + 1;
            $this->jsonResponse(['success' => false, 'message' => 'Incorrect verification code. Please check your inbox and try again.'], 400);
        }

        $_SESSION['supplier_verified_email'] = $email;
        $_SESSION['supplier_verified_at'] = time();
        unset($_SESSION['supplier_email_otp']);

        $this->jsonResponse([
            'success' => true,
            'message' => 'Email address verified successfully.',
            'email' => $email,
        ]);
    }

    /**
     * AJAX: Pre-check duplicate NIC/Passport or BR number during form entry
     */
    public function checkIdentityDuplicate(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            $this->jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
        }
        $field = trim((string)($_POST['field'] ?? ''));
        $value = trim((string)($_POST['value'] ?? ''));
        if ($value === '') {
            $this->jsonResponse(['success' => true, 'duplicate' => false]);
        }

        if ($field === 'nic' && $this->supplierDAL->findByNicOrPassport($value)) {
            $this->jsonResponse([
                'success' => true,
                'duplicate' => true,
                'message' => 'A supplier with this NIC / Passport Number is already registered in our system.',
            ]);
        }
        if ($field === 'br' && $this->supplierDAL->findByBrNumber($value)) {
            $this->jsonResponse([
                'success' => true,
                'duplicate' => true,
                'message' => 'A supplier with this Business Registration (BR) Number is already registered in our system.',
            ]);
        }

        $this->jsonResponse(['success' => true, 'duplicate' => false]);
    }

    /**
     * Handle supplier registration submission
     */
    public function register(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . 'supplier/register.php');
            exit;
        }

        $type = trim($_POST['supplier_type'] ?? $_POST['type'] ?? 'business');
        $fullName = trim($_POST['contact_person_name'] ?? $_POST['full_name'] ?? '');
        $businessName = trim($_POST['store_name'] ?? $_POST['business_name'] ?? ($type === 'individual' ? $fullName : ''));
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $whatsappNumber = trim($_POST['whatsapp_number'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $address = trim($_POST['business_address'] ?? $_POST['address'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $district = trim($_POST['district'] ?? '');
        $province = trim($_POST['province'] ?? '');
        $businessDescription = trim($_POST['business_description'] ?? $_POST['description'] ?? '');
        $nic = trim($_POST['nic_number'] ?? $_POST['nic_passport'] ?? '');
        $brNumber = trim($_POST['br_number'] ?? $_POST['business_reg_no'] ?? '');

        if ($city !== '' && strpos($address, $city) === false) {
            $address = ($address !== '' ? $address . ', ' : '') . $city;
        }

        // Store submitted values in session to repopulate on error
        $_SESSION['form_data'] = [
            'store_name' => $businessName,
            'supplier_type' => $type,
            'contact_person_name' => $fullName,
            'email' => $email,
            'phone' => $phone,
            'whatsapp_number' => $whatsappNumber,
            'business_address' => $address,
            'city' => $city,
            'district' => $district,
            'province' => $province,
            'business_description' => $businessDescription,
            'nic_number' => $nic,
            'br_number' => $brNumber,
            'bank_name' => trim($_POST['bank_name'] ?? ''),
            'bank_branch' => trim($_POST['bank_branch'] ?? ''),
            'bank_account_name' => trim($_POST['bank_account_name'] ?? $_POST['bank_account_holder'] ?? ''),
            'bank_account_number' => trim($_POST['bank_account_number'] ?? ''),
        ];

        // Google reCAPTCHA check before validating/saving uploads
        $recaptchaErr = ezymart_recaptcha_validate_post();
        if ($recaptchaErr !== null) {
            $_SESSION['error'] = $recaptchaErr;
            header('Location: ' . BASE_URL . 'supplier/register.php');
            exit;
        }

        // Validations
        if (empty($fullName) || empty($email) || empty($phone) || empty($password) || empty($district) || empty($province) || empty($nic)) {
            $_SESSION['error'] = "Please fill in all required business, location, NIC/Passport, and contact fields.";
            header('Location: ' . BASE_URL . 'supplier/register.php');
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['error'] = "Please enter a valid email address.";
            header('Location: ' . BASE_URL . 'supplier/register.php');
            exit;
        }

        // Accept local Sri Lankan numbers (e.g. 0771234567) or international numbers without requiring +94
        $phoneDigits = preg_replace('/\D+/', '', $phone);
        if (strlen($phoneDigits) < 9 || strlen($phoneDigits) > 15) {
            $_SESSION['error'] = "Please enter a valid calling phone number (e.g. 077 123 4567; +94 country code is not required).";
            header('Location: ' . BASE_URL . 'supplier/register.php');
            exit;
        }
        if ($whatsappNumber !== '') {
            $waDigits = preg_replace('/\D+/', '', $whatsappNumber);
            if (strlen($waDigits) < 9 || strlen($waDigits) > 15) {
                $_SESSION['error'] = "Please enter a valid WhatsApp number (e.g. 077 123 4567; +94 country code is not required).";
                header('Location: ' . BASE_URL . 'supplier/register.php');
                exit;
            }
        }

        // Enforce email OTP verification before registration completes
        $verifiedEmail = strtolower(trim((string)($_SESSION['supplier_verified_email'] ?? '')));
        if ($verifiedEmail === '' || strcasecmp($verifiedEmail, $email) !== 0) {
            $_SESSION['error'] = "Please verify your email address using the 6-digit verification code before submitting your application.";
            header('Location: ' . BASE_URL . 'supplier/register.php');
            exit;
        }

        if (strlen($password) < 6) {
            $_SESSION['error'] = "Password must be at least 6 characters long.";
            header('Location: ' . BASE_URL . 'supplier/register.php');
            exit;
        }

        if ($password !== $confirmPassword) {
            $_SESSION['error'] = "Passwords do not match. Please verify your confirm password.";
            header('Location: ' . BASE_URL . 'supplier/register.php');
            exit;
        }

        if ($this->supplierDAL->getByEmail($email)) {
            $_SESSION['error'] = "A supplier account with this email address already exists. Please log in instead.";
            header('Location: ' . BASE_URL . 'supplier/register.php');
            exit;
        }

        if ($this->supplierDAL->findByNicOrPassport($nic)) {
            $_SESSION['error'] = "A supplier account with this NIC / Passport Number already exists in our system.";
            header('Location: ' . BASE_URL . 'supplier/register.php');
            exit;
        }

        if ($brNumber !== '' && $this->supplierDAL->findByBrNumber($brNumber)) {
            $_SESSION['error'] = "A supplier account with this Business Registration (BR) Number already exists in our system.";
            header('Location: ' . BASE_URL . 'supplier/register.php');
            exit;
        }

        // Upload documents
        $nicError = null;
        $nicDoc = handleSupplierFileUpload('nic_document', 'nic', $nicError) ?? handleSupplierFileUpload('nic_doc_front', 'nic_front', $nicError);
        $brError = null;
        $brDoc = handleSupplierFileUpload('br_document', 'br', $brError) ?? handleSupplierFileUpload('br_certificate', 'br_cert', $brError);
        $bankError = null;
        $bankDoc = handleSupplierFileUpload('bank_document', 'bank', $bankError);
        $logo = handleSupplierFileUpload('logo', 'logo');

        if (empty($nicDoc)) {
            $_SESSION['error'] = !empty($nicError)
                ? "NIC / Passport upload failed: " . $nicError
                : "Please upload a valid NIC / Passport verification document (PDF, JPG, or PNG).";
            header('Location: ' . BASE_URL . 'supplier/register.php');
            exit;
        }

        if (empty($bankDoc)) {
            $_SESSION['error'] = !empty($bankError)
                ? "Bank Document upload failed: " . $bankError
                : "Please upload your bank account verification document (Passbook / Statement) to complete registration.";
            header('Location: ' . BASE_URL . 'supplier/register.php');
            exit;
        }

        $data = [
            'type' => $type,
            'full_name' => $fullName,
            'business_name' => $businessName,
            'email' => $email,
            'email_verified' => 1,
            'email_verified_at' => date('Y-m-d H:i:s', (int)($_SESSION['supplier_verified_at'] ?? time())),
            'phone' => $phone,
            'whatsapp_number' => $whatsappNumber !== '' ? $whatsappNumber : $phone,
            'password' => $password,
            'nic_passport' => $nic,
            'business_reg_no' => $brNumber,
            'tin_no' => trim($_POST['tin_no'] ?? ''),
            'address' => $address,
            'district' => $district,
            'province' => $province,
            'business_description' => $businessDescription,
            'logo' => $logo,
            'bank_name' => trim($_POST['bank_name'] ?? ''),
            'bank_branch' => trim($_POST['bank_branch'] ?? ''),
            'bank_account_holder' => trim($_POST['bank_account_name'] ?? $_POST['bank_account_holder'] ?? ''),
            'bank_account_number' => trim($_POST['bank_account_number'] ?? ''),
            'bank_document_path' => $bankDoc,
            'nic_doc_front' => $nicDoc,
            'nic_doc_back' => null,
            'br_certificate_path' => $brDoc,
            'export_license_path' => null,
        ];

        try {
            $supplierId = $this->supplierDAL->register($data);
            unset($_SESSION['form_data'], $_SESSION['supplier_verified_email'], $_SESSION['supplier_verified_at'], $_SESSION['supplier_email_otp']);

            // Fetch created supplier info for confirmation overlay
            $created = $this->supplierDAL->getById($supplierId);
            $_SESSION['application_submitted'] = [
                'id' => $supplierId,
                'code' => $created['supplier_code'] ?? 'SL-SUP-' . str_pad((string)$supplierId, 4, '0', STR_PAD_LEFT),
                'name' => $created['store_name'] ?? $created['business_name'] ?? $created['contact_person_name'] ?? $data['full_name'],
                'email' => $data['email'],
                'type' => $data['type'] ?? 'business',
                'created_at' => date('Y-m-d H:i:s'),
                'status' => 'pending_review'
            ];

            // Queue automated welcome email to supplier + alert to admin
            if ($created) {
                $supplierCopy = $created;
                AsyncMailQueue::add(function () use ($supplierCopy) {
                    ezymart_supplier_notify_registration($supplierCopy);
                    ezymart_supplier_notify_admin_new($supplierCopy);
                });
            }

            header('Location: ' . BASE_URL . 'supplier/register.php?submitted=1');
            AsyncMailQueue::flushAfterRedirect();
            exit;
        } catch (\Throwable $e) {
            $_SESSION['error'] = "Registration failed: " . $e->getMessage();
            header('Location: ' . BASE_URL . 'supplier/register.php');
            exit;
        }
    }

    /**
     * Handle supplier login
     */
    public function login(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . 'supplier/login.php');
            exit;
        }

        $emailOrCode = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($emailOrCode) || empty($password)) {
            $_SESSION['error'] = "Please provide your email/supplier code and password.";
            $_SESSION['login_email'] = $emailOrCode;
            header('Location: ' . BASE_URL . 'supplier/login.php');
            exit;
        }

        $supplier = null;
        if (str_contains($emailOrCode, '@')) {
            $supplier = $this->supplierDAL->getByEmail($emailOrCode);
        } else {
            $supplier = $this->supplierDAL->getByCode($emailOrCode);
        }

        if (!$supplier || !password_verify($password, $supplier['password'])) {
            $_SESSION['error'] = "Invalid email/code or password.";
            $_SESSION['login_email'] = $emailOrCode;
            header('Location: ' . BASE_URL . 'supplier/login.php');
            exit;
        }

        // Check if Admin has approved the supplier
        if ($supplier['status'] !== 'verified') {
            $_SESSION['supplier_status_modal'] = [
                'id' => (int)$supplier['id'],
                'code' => $supplier['supplier_code'] ?? 'SL-SUP-' . $supplier['id'],
                'name' => $supplier['store_name'] ?? $supplier['business_name'] ?? $supplier['contact_person_name'] ?? $supplier['full_name'],
                'email' => $supplier['email'],
                'type' => $supplier['supplier_type'] ?? $supplier['type'] ?? 'business',
                'status' => $supplier['status'] ?? 'pending_review',
                'admin_notes' => $supplier['admin_notes'] ?? '',
                'created_at' => $supplier['created_at'] ?? date('Y-m-d H:i:s'),
                'verified_at' => $supplier['verified_at'] ?? null,
            ];
            header('Location: ' . BASE_URL . 'supplier/login.php?status_check=1');
            exit;
        }

        // Approved supplier: log in completely
        $_SESSION['supplier_logged_in'] = true;
        $_SESSION['supplier_id'] = (int)$supplier['id'];
        $_SESSION['supplier_name'] = $supplier['store_name'] ?? $supplier['business_name'] ?? $supplier['full_name'];
        $_SESSION['supplier_code'] = $supplier['supplier_code'];
        $_SESSION['supplier_status'] = $supplier['status'];

        header('Location: ' . BASE_URL . 'supplier/index.php');
        exit;
    }

    /**
     * Handle supplier logout
     */
    public function logout(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        unset($_SESSION['supplier_logged_in'], $_SESSION['supplier_id'], $_SESSION['supplier_name'], $_SESSION['supplier_code'], $_SESSION['supplier_status']);
        header('Location: ' . BASE_URL . 'supplier/login.php');
        exit;
    }

    /**
     * Handle supplier profile update
     */
    public function updateProfile(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['supplier_logged_in']) || empty($_SESSION['supplier_id'])) {
            header('Location: ' . BASE_URL . 'supplier/login.php');
            exit;
        }

        $sid = (int)$_SESSION['supplier_id'];
        $updateData = [
            'full_name' => trim($_POST['full_name'] ?? ''),
            'business_name' => trim($_POST['business_name'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
            'whatsapp_number' => trim($_POST['whatsapp_number'] ?? ''),
            'address' => trim($_POST['address'] ?? ''),
            'district' => trim($_POST['district'] ?? ''),
            'province' => trim($_POST['province'] ?? ''),
            'business_description' => trim($_POST['business_description'] ?? $_POST['description'] ?? ''),
            'bank_name' => trim($_POST['bank_name'] ?? ''),
            'bank_branch' => trim($_POST['bank_branch'] ?? ''),
            'bank_account_holder' => trim($_POST['bank_account_holder'] ?? ''),
            'bank_account_number' => trim($_POST['bank_account_number'] ?? ''),
        ];

        if (!empty($_POST['remove_logo'])) {
            $updateData['logo'] = null;
        } else {
            $logo = handleSupplierFileUpload('logo', 'logo');
            if ($logo) {
                $updateData['logo'] = $logo;
            }
        }

        $nicDoc = handleSupplierFileUpload('nic_document', 'nic') ?? handleSupplierFileUpload('nic_doc_front', 'nic_front');
        if ($nicDoc) {
            $updateData['nic_doc_front'] = $nicDoc;
        }
        $brDoc = handleSupplierFileUpload('br_document', 'br') ?? handleSupplierFileUpload('br_certificate', 'br_cert');
        if ($brDoc) {
            $updateData['br_certificate_path'] = $brDoc;
        }
        $bankDoc = handleSupplierFileUpload('bank_document', 'bank');
        if ($bankDoc) {
            $updateData['bank_document_path'] = $bankDoc;
        }

        $this->supplierDAL->updateProfile($sid, $updateData);
        $_SESSION['supplier_flash'] = ['type' => 'success', 'message' => 'Profile updated successfully!'];
        header('Location: ' . BASE_URL . 'supplier/profile.php');
        exit;
    }

    /**
     * Handle supplier forgot password request
     */
    public function forgotPassword(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . 'supplier/forgot-password.php');
            exit;
        }

        $emailOrCode = trim($_POST['email'] ?? '');
        if (empty($emailOrCode)) {
            $_SESSION['fp_error'] = 'Please enter your registered email address or supplier code.';
            header('Location: ' . BASE_URL . 'supplier/forgot-password.php');
            exit;
        }

        $supplier = null;
        if (str_contains($emailOrCode, '@')) {
            $supplier = $this->supplierDAL->getByEmail($emailOrCode);
        } else {
            $supplier = $this->supplierDAL->getByCode($emailOrCode);
        }

        if (!$supplier) {
            $_SESSION['fp_error'] = 'No supplier account found with this email address or supplier code.';
            $_SESSION['fp_email'] = $emailOrCode;
            header('Location: ' . BASE_URL . 'supplier/forgot-password.php');
            exit;
        }

        // CRITICAL BUSINESS RULE: Password reset works ONLY for reviewed & verified suppliers!
        if (($supplier['status'] ?? '') !== 'verified') {
            $statusLabel = match ($supplier['status'] ?? 'pending_review') {
        // Verified / approved suppliers can reset password (accept verified status cleanly)
        $supStatus = strtolower(trim((string)($supplier['status'] ?? 'pending_review')));
        if (!in_array($supStatus, ['verified', 'approved', 'active'], true)) {
            $statusLabel = match ($supStatus) {
                'under_review' => 'Under Active Review',
                'rejected' => 'Application Rejected',
                'suspended' => 'Account Suspended',
                default => 'Pending Admin Review',
            };
            $_SESSION['fp_error'] = "Password reset is restricted to verified suppliers approved by Admin. Your application status is currently: {$statusLabel}. Unapproved accounts cannot reset passwords. You can sign in with your registration credentials on the Supplier Login page to view your live verification status, or contact Cinnamon Lanka support.";
            $_SESSION['fp_error'] = "Password reset is available once your supplier account is approved by Admin. Your application status is currently: {$statusLabel}.";
            $_SESSION['fp_email'] = $emailOrCode;
            header('Location: ' . BASE_URL . 'supplier/forgot-password.php');
            exit;
        }

        // Verified supplier: create token and send email
        // Send password reset email directly so SMTP failures are surfaced accurately
        require_once __DIR__ . '/../dal/PasswordResetDAL.php';
        require_once __DIR__ . '/../services/MailService.php';
        require_once __DIR__ . '/../services/AsyncMailQueue.php';

        $email = $supplier['email'];
        $email = trim((string)($supplier['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['fp_error'] = 'No valid email address is associated with this supplier account.';
            $_SESSION['fp_email'] = $emailOrCode;
            header('Location: ' . BASE_URL . 'supplier/forgot-password.php');
            exit;
        }

        $name = $supplier['store_name'] ?? $supplier['business_name'] ?? $supplier['contact_person_name'] ?? $supplier['full_name'] ?? 'Supplier';
        $token = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));

        $resetDAL = new PasswordResetDAL();
        $resetDAL->createToken($email, $token, $expiresAt);
        $resetDAL->createToken($email, $token, null);

        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');
        $protocol = $isHttps ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'cinnamonlanka.com';
        $resetLink = $protocol . '://' . $host . rtrim(BASE_URL, '/') . '/supplier/reset-password.php?token=' . $token;
        $resetLink = $protocol . '://' . $host . rtrim(BASE_URL, '/') . '/supplier/reset-password.php?token=' . urlencode($token);

        $emailCopy = $email;
        $nameCopy = $name;
        $linkCopy = $resetLink;
        $mailService = new MailService();
        $result = $mailService->sendPasswordResetEmail($email, $name, $resetLink);
        if (empty($result['success'])) {
            error_log("Supplier password reset email failed for {$email}: " . ($result['message'] ?? 'Unknown error'));
            $_SESSION['fp_error'] = 'We could not deliver the password reset email right now. Please check email/SMTP configuration or contact Cinnamon Lanka support.';
            $_SESSION['fp_email'] = $emailOrCode;
            header('Location: ' . BASE_URL . 'supplier/forgot-password.php');
            exit;
        }

        AsyncMailQueue::add(function() use ($emailCopy, $nameCopy, $linkCopy) {
            $mailService = new MailService();
            $result = $mailService->sendPasswordResetEmail($emailCopy, $nameCopy, $linkCopy);
            if (!$result['success']) {
                error_log("Supplier password reset email failed for $emailCopy: " . $result['message']);
            }
        });

        $_SESSION['fp_success'] = 'A password reset link has been dispatched to your verified email address (' . htmlspecialchars($email) . '). Please check your inbox (link expires in 1 hour).';
        $_SESSION['fp_success'] = 'A password reset link has been sent to your registered email address (' . $email . '). Please check your inbox (expires in 1 hour).';
        header('Location: ' . BASE_URL . 'supplier/forgot-password.php');
        AsyncMailQueue::flushAfterRedirect();
        exit;
    }

    /**
     * Handle supplier password reset form submission
     */
    public function resetPassword(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . 'supplier/login.php');
            exit;
        }

        $token = trim($_POST['token'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (empty($token)) {
            $_SESSION['reset_error'] = 'Invalid or missing password reset token.';
            header('Location: ' . BASE_URL . 'supplier/reset-password.php?token=' . urlencode($token));
            exit;
        }

        if (strlen($password) < 6) {
            $_SESSION['reset_error'] = 'Password must be at least 6 characters long.';
            header('Location: ' . BASE_URL . 'supplier/reset-password.php?token=' . urlencode($token));
            exit;
        }

        if ($password !== $confirmPassword) {
            $_SESSION['reset_error'] = 'Passwords do not match. Please verify your confirm password.';
            header('Location: ' . BASE_URL . 'supplier/reset-password.php?token=' . urlencode($token));
            exit;
        }

        require_once __DIR__ . '/../dal/PasswordResetDAL.php';
        $resetDAL = new PasswordResetDAL();
        $resetRecord = $resetDAL->findValidToken($token);

        if (!$resetRecord) {
            $_SESSION['reset_error'] = 'This password reset link has expired or is invalid. Please request a new one.';
            header('Location: ' . BASE_URL . 'supplier/reset-password.php?token=' . urlencode($token));
            exit;
        }

        $email = $resetRecord['email'];
        $supplier = $this->supplierDAL->getByEmail($email);

        if (!$supplier) {
            $_SESSION['reset_error'] = 'Associated supplier account could not be found.';
            header('Location: ' . BASE_URL . 'supplier/reset-password.php?token=' . urlencode($token));
            exit;
        }

        // CRITICAL BUSINESS RULE: Password reset allowed ONLY for verified suppliers!
        if (($supplier['status'] ?? '') !== 'verified') {
            $_SESSION['reset_error'] = 'Password reset is only permitted for verified suppliers approved by Admin.';
        // Verify supplier is approved/verified before updating password
        if (!in_array(strtolower(trim((string)($supplier['status'] ?? ''))), ['verified', 'approved', 'active'], true)) {
            $_SESSION['reset_error'] = 'Password reset is only allowed for verified suppliers approved by Admin.';
            header('Location: ' . BASE_URL . 'supplier/reset-password.php?token=' . urlencode($token));
            exit;
        }

        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $this->supplierDAL->updatePasswordByEmail($email, $hashedPassword);
        $resetDAL->markAsUsed($token);

        $_SESSION['success'] = 'Your supplier password has been reset successfully! You can now sign in with your new password.';
        $_SESSION['login_email'] = $email;
        header('Location: ' . BASE_URL . 'supplier/login.php');
        exit;
    }
}

// Handle direct access to controllers/SupplierAuthController.php?action=...
$isDirectSupplierAuthRequest = !empty($_SERVER['SCRIPT_FILENAME'])
    && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__);
if ($isDirectSupplierAuthRequest) {
    $action = $_GET['action'] ?? $_POST['action'] ?? '';
    if (!empty($action)) {
        $controller = new SupplierAuthController();
        match ($action) {
            'register' => $controller->register(),
            'login' => $controller->login(),
            'logout' => $controller->logout(),
            'update_profile' => $controller->updateProfile(),
            'forgot_password' => $controller->forgotPassword(),
            'reset_password' => $controller->resetPassword(),
            'send_email_otp' => $controller->sendEmailOtp(),
            'verify_email_otp' => $controller->verifyEmailOtp(),
            'check_identity' => $controller->checkIdentityDuplicate(),
            default => (function() {
                header('Location: ' . BASE_URL . 'supplier/login.php');
                exit;
            })()
        };
    }
}
