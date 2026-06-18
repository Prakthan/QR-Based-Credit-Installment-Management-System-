<?php
// php/login.php
session_start();
require_once __DIR__ . '/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['success' => false, 'message' => 'Method not allowed']));
}

$role     = trim($_POST['role']     ?? '');
$email    = trim($_POST['email']    ?? '');
$phone    = trim($_POST['phone']    ?? '');
$password = trim($_POST['password'] ?? '');

if (!in_array($role, ['admin', 'customer', 'shop'])) {
    exit(json_encode(['success' => false, 'message' => 'Invalid role']));
}

// ── Admin login (by email) ─────────────────────────────────
if ($role === 'admin') {
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && $password === $user['password']) {
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_role'] = 'admin';
        $_SESSION['user_name'] = $user['name'];
        exit(json_encode(['success' => true, 'redirect' => 'admin/dashboard.php']));
    }
    exit(json_encode(['success' => false, 'message' => 'Invalid credentials']));
}

// ── Customer login (by phone) ──────────────────────────────
if ($role === 'customer') {
    $stmt = $pdo->prepare("SELECT * FROM customers WHERE phone = ? AND is_active = 1 LIMIT 1");
    $stmt->execute([$phone]);
    $user = $stmt->fetch();

    if ($user && $password === $user['password']) {
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_role'] = 'customer';
        $_SESSION['user_name'] = $user['name'];
        exit(json_encode(['success' => true, 'redirect' => 'customer/dashboard.php']));
    }
    exit(json_encode(['success' => false, 'message' => 'Invalid credentials or account inactive']));
}

// ── Shop login (by email) ──────────────────────────────────
if ($role === 'shop') {
    $stmt = $pdo->prepare("SELECT * FROM shops WHERE email = ? AND is_active = 1 LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && $password === $user['password']) {
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_role'] = 'shop';
        $_SESSION['user_name'] = $user['name'];
        exit(json_encode(['success' => true, 'redirect' => 'shop/dashboard.php']));
    }
    exit(json_encode(['success' => false, 'message' => 'Invalid credentials or shop inactive']));
}