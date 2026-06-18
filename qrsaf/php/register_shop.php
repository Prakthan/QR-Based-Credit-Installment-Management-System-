<?php
// php/register_shop.php  –  Admin registers a new shop
session_start();
require_once __DIR__ . '/db.php';

if (($_SESSION['user_role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit(json_encode(['success' => false, 'message' => 'Forbidden']));
}

header('Content-Type: application/json');

$name       = trim($_POST['name']       ?? '');
$owner_name = trim($_POST['owner_name'] ?? '');
$phone      = trim($_POST['phone']      ?? '');
$email      = trim($_POST['email']      ?? '');
$address    = trim($_POST['address']    ?? '');
$password   = trim($_POST['password']   ?? '');

if (!$name || !$owner_name || !$phone || !$email || !$password) {
    exit(json_encode(['success' => false, 'message' => 'All fields required']));
}

$stmt  = $pdo->query("SELECT COUNT(*) as cnt FROM shops");
$count = (int)$stmt->fetch()['cnt'] + 1;
$shop_code = 'SHOP-' . str_pad($count, 4, '0', STR_PAD_LEFT);

try {
    $stmt = $pdo->prepare("
        INSERT INTO shops (shop_code, name, owner_name, phone, email, address, password, created_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $shop_code, $name, $owner_name, $phone,
        $email, $address ?: null, $password, $_SESSION['user_id']
    ]);
    $shop_id = $pdo->lastInsertId();
} catch (PDOException $e) {
    if ($e->getCode() == 23000) {
        exit(json_encode(['success' => false, 'message' => 'Phone or email already registered']));
    }
    exit(json_encode(['success' => false, 'message' => 'Registration failed: ' . $e->getMessage()]));
}

exit(json_encode([
    'success'   => true,
    'message'   => 'Shop registered successfully',
    'shop_code' => $shop_code,
    'shop_id'   => $shop_id,
]));