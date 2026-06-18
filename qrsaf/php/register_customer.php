<?php
// php/register_customer.php  –  Admin registers a new customer + generates QR
session_start();
require_once __DIR__ . '/db.php';

// Only admins may call this
if (($_SESSION['user_role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit(json_encode(['success' => false, 'message' => 'Forbidden']));
}

header('Content-Type: application/json');

$name         = trim($_POST['name']         ?? '');
$phone        = trim($_POST['phone']        ?? '');
$email        = trim($_POST['email']        ?? '');
$address      = trim($_POST['address']      ?? '');
$password     = trim($_POST['password']     ?? '');
$credit_limit = floatval($_POST['credit_limit'] ?? 0);
$interest     = floatval($_POST['interest_rate'] ?? 2.00);

if (!$name || !$phone || !$password) {
    exit(json_encode(['success' => false, 'message' => 'Name, phone and password are required']));
}

// Generate unique customer code  CUST-XXXX
$stmt = $pdo->query("SELECT COUNT(*) as cnt FROM customers");
$count = (int)$stmt->fetch()['cnt'] + 1;
$customer_code = 'CUST-' . str_pad($count, 4, '0', STR_PAD_LEFT);

try {
    $stmt = $pdo->prepare("
        INSERT INTO customers (customer_code, name, phone, email, address, password, credit_limit, interest_rate, created_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $customer_code, $name, $phone,
        $email ?: null, $address ?: null,
        $password, $credit_limit, $interest,
        $_SESSION['user_id']
    ]);
    $customer_id = $pdo->lastInsertId();
} catch (PDOException $e) {
    if ($e->getCode() == 23000) {
        exit(json_encode(['success' => false, 'message' => 'Phone or email already registered']));
    }
    exit(json_encode(['success' => false, 'message' => 'Registration failed: ' . $e->getMessage()]));
}

// ── Generate QR code ──────────────────────────────────────
// QR data: customer_code|id  (shop app decodes this)
$qr_data    = $customer_code . '|' . $customer_id;
$qr_dir     = __DIR__ . '/../qrcodes/';
$qr_file    = $qr_dir . $customer_code . '.png';
$qr_url     = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' . urlencode($qr_data);

if (!is_dir($qr_dir)) mkdir($qr_dir, 0755, true);

// Download QR image from free API
$qr_image = @file_get_contents($qr_url);
if ($qr_image !== false) {
    file_put_contents($qr_file, $qr_image);
    $qr_path = 'qrcodes/' . $customer_code . '.png';
} else {
    $qr_path = null;  // QR generation failed (network issue); can retry later
}

// Save QR path
$pdo->prepare("UPDATE customers SET qr_code_path = ? WHERE id = ?")
    ->execute([$qr_path, $customer_id]);

exit(json_encode([
    'success'       => true,
    'message'       => 'Customer registered successfully',
    'customer_code' => $customer_code,
    'customer_id'   => $customer_id,
    'qr_path'       => $qr_path,
]));