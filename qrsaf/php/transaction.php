<?php
// php/transaction.php  –  Shop submits a purchase against a customer's credit
session_start();
require_once __DIR__ . '/db.php';

if (($_SESSION['user_role'] ?? '') !== 'shop') {
    http_response_code(403);
    exit(json_encode(['success' => false, 'message' => 'Forbidden']));
}

header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// ── 1. Lookup customer by QR code ────────────────────────
if ($action === 'lookup') {
    $qr_data = trim($_POST['qr_data'] ?? '');
    if (!$qr_data) exit(json_encode(['success' => false, 'message' => 'QR data missing']));

    // QR data format: CUST-XXXX|id  OR just CUST-XXXX
    if (strpos($qr_data, '|') !== false) {
        [$customer_code, $customer_id] = explode('|', $qr_data);
        $stmt = $pdo->prepare("
            SELECT id, customer_code, name, phone, credit_limit, used_credit,
                   (credit_limit - used_credit) AS available_credit
            FROM customers
            WHERE id = ? AND customer_code = ? AND is_active = 1
            LIMIT 1
        ");
        $stmt->execute([$customer_id, $customer_code]);
    } else {
        $stmt = $pdo->prepare("
            SELECT id, customer_code, name, phone, credit_limit, used_credit,
                   (credit_limit - used_credit) AS available_credit
            FROM customers
            WHERE customer_code = ? AND is_active = 1
            LIMIT 1
        ");
        $stmt->execute([$qr_data]);
    }
    $customer = $stmt->fetch();

    if (!$customer) {
        exit(json_encode(['success' => false, 'message' => 'Customer not found or inactive']));
    }

    exit(json_encode(['success' => true, 'customer' => $customer]));
}

// ── 2. Create transaction ─────────────────────────────────
if ($action === 'create') {
    $customer_id = intval($_POST['customer_id'] ?? 0);
    $amount      = floatval($_POST['amount']     ?? 0);
    $description = trim($_POST['description']    ?? '');
    $shop_id     = $_SESSION['user_id'];

    if (!$customer_id || $amount <= 0) {
        exit(json_encode(['success' => false, 'message' => 'Invalid customer or amount']));
    }

    // Re-check available credit
    $stmt = $pdo->prepare("
        SELECT credit_limit, used_credit, (credit_limit - used_credit) AS available_credit
        FROM customers WHERE id = ? AND is_active = 1 LIMIT 1
    ");
    $stmt->execute([$customer_id]);
    $customer = $stmt->fetch();

    if (!$customer) {
        exit(json_encode(['success' => false, 'message' => 'Customer not found']));
    }

    if ($amount > $customer['available_credit']) {
        exit(json_encode([
            'success'         => false,
            'message'         => 'Amount exceeds available credit',
            'available_credit'=> $customer['available_credit'],
        ]));
    }

    // Generate transaction reference
    $ref = 'TXN-' . date('Ymd') . '-' . str_pad(mt_rand(1, 99999), 5, '0', STR_PAD_LEFT);

    $pdo->beginTransaction();
    try {
        // Insert transaction
        $stmt = $pdo->prepare("
            INSERT INTO transactions (txn_reference, customer_id, shop_id, amount, description, status)
            VALUES (?, ?, ?, ?, ?, 'pending')
        ");
        $stmt->execute([$ref, $customer_id, $shop_id, $amount, $description]);
        $txn_id = $pdo->lastInsertId();

        // Update customer used_credit
        $pdo->prepare("UPDATE customers SET used_credit = used_credit + ? WHERE id = ?")
            ->execute([$amount, $customer_id]);

        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        exit(json_encode(['success' => false, 'message' => 'Transaction failed: ' . $e->getMessage()]));
    }

    exit(json_encode([
        'success'       => true,
        'message'       => 'Transaction recorded successfully',
        'txn_reference' => $ref,
        'txn_id'        => $txn_id,
    ]));
}

exit(json_encode(['success' => false, 'message' => 'Unknown action']));