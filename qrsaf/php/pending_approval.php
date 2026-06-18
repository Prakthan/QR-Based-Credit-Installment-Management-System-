<?php
// php/pending_approval.php
// Shop submits a "pending approval" request → customer approves/rejects from their side
session_set_cookie_params(['lifetime'=>86400,'path'=>'/','secure'=>false,'httponly'=>true,'samesite'=>'Lax']);
session_start();
require_once __DIR__ . '/db.php';
header('Content-Type: application/json');

$role   = $_SESSION['user_role'] ?? '';
$action = $_POST['action'] ?? $_GET['action'] ?? '';

// ── SHOP: submit purchase request (waiting for customer approval) ──
if ($action === 'request' && $role === 'shop') {
    $customer_id = intval($_POST['customer_id'] ?? 0);
    $amount      = floatval($_POST['amount']     ?? 0);
    $description = trim($_POST['description']    ?? '');
    $shop_id     = $_SESSION['user_id'];

    if (!$customer_id || $amount <= 0)
        exit(json_encode(['success'=>false,'message'=>'Invalid data']));

    // Check credit
    $stmt = $pdo->prepare("SELECT credit_limit, used_credit, (credit_limit-used_credit) AS avail FROM customers WHERE id=? AND is_active=1");
    $stmt->execute([$customer_id]);
    $cust = $stmt->fetch();
    if (!$cust) exit(json_encode(['success'=>false,'message'=>'Customer not found']));
    if ($amount > $cust['avail']) exit(json_encode(['success'=>false,'message'=>'Exceeds available credit']));

    // Get shop name
    $stmt2 = $pdo->prepare("SELECT name FROM shops WHERE id=?");
    $stmt2->execute([$shop_id]);
    $shop = $stmt2->fetch();

    // Insert into pending_approvals table
    $token = bin2hex(random_bytes(16)); // unique token for this request
    $stmt3 = $pdo->prepare("
        INSERT INTO pending_approvals (token, customer_id, shop_id, shop_name, amount, description, status, created_at)
        VALUES (?, ?, ?, ?, ?, ?, 'waiting', NOW())
    ");
    $stmt3->execute([$token, $customer_id, $shop_id, $shop['name'], $amount, $description]);

    exit(json_encode(['success'=>true,'token'=>$token,'message'=>'Request sent to customer']));
}

// ── SHOP: poll to check if customer approved/rejected ──
if ($action === 'poll_shop' && $role === 'shop') {
    $token = trim($_POST['token'] ?? '');
    $stmt  = $pdo->prepare("SELECT * FROM pending_approvals WHERE token=? LIMIT 1");
    $stmt->execute([$token]);
    $row   = $stmt->fetch();
    if (!$row) exit(json_encode(['success'=>false,'message'=>'Request not found']));
    exit(json_encode(['success'=>true,'status'=>$row['status'],'txn_reference'=>$row['txn_reference']]));
}

// ── CUSTOMER: get their pending approvals ──
if ($action === 'get_pending' && $role === 'customer') {
    $cid  = $_SESSION['user_id'];
    $stmt = $pdo->prepare("SELECT * FROM pending_approvals WHERE customer_id=? AND status='waiting' ORDER BY created_at DESC LIMIT 5");
    $stmt->execute([$cid]);
    $rows = $stmt->fetchAll();
    exit(json_encode(['success'=>true,'pending'=>$rows]));
}

// ── CUSTOMER: approve or reject ──
if (in_array($action, ['approve','reject']) && $role === 'customer') {
    $token = trim($_POST['token'] ?? '');
    $cid   = $_SESSION['user_id'];

    $stmt = $pdo->prepare("SELECT * FROM pending_approvals WHERE token=? AND customer_id=? AND status='waiting' LIMIT 1");
    $stmt->execute([$token, $cid]);
    $req  = $stmt->fetch();
    if (!$req) exit(json_encode(['success'=>false,'message'=>'Request not found or already handled']));

    if ($action === 'reject') {
        $pdo->prepare("UPDATE pending_approvals SET status='rejected' WHERE token=?")->execute([$token]);
        exit(json_encode(['success'=>true,'message'=>'Purchase rejected']));
    }

    // APPROVE → create transaction + deduct credit
    $pdo->beginTransaction();
    try {
        $ref = 'TXN-'.date('Ymd').'-'.str_pad(mt_rand(1,99999),5,'0',STR_PAD_LEFT);

        $pdo->prepare("
            INSERT INTO transactions (txn_reference, customer_id, shop_id, amount, description, status)
            VALUES (?, ?, ?, ?, ?, 'pending')
        ")->execute([$ref, $req['customer_id'], $req['shop_id'], $req['amount'], $req['description']]);

        $pdo->prepare("UPDATE customers SET used_credit=used_credit+? WHERE id=?")
            ->execute([$req['amount'], $req['customer_id']]);

        $pdo->prepare("UPDATE pending_approvals SET status='approved', txn_reference=? WHERE token=?")
            ->execute([$ref, $token]);

        $pdo->commit();
        exit(json_encode(['success'=>true,'message'=>'Purchase approved!','txn_reference'=>$ref]));
    } catch(Exception $e) {
        $pdo->rollBack();
        exit(json_encode(['success'=>false,'message'=>'Error: '.$e->getMessage()]));
    }
}

exit(json_encode(['success'=>false,'message'=>'Unknown action']));
