<?php
session_set_cookie_params(['lifetime'=>86400,'path'=>'/','secure'=>false,'httponly'=>true,'samesite'=>'Lax']);
session_start();
require_once __DIR__ . '/db.php';
header('Content-Type: application/json');

$role   = $_SESSION['user_role'] ?? '';
$action = $_POST['action'] ?? $_GET['action'] ?? '';

// ── Admin: approve transaction → flat monthly interest × months ──────────────
if ($action === 'approve_transaction' && $role === 'admin') {
    $txn_id = intval($_POST['txn_id'] ?? 0);
    $months = intval($_POST['months'] ?? 3);

    if (!in_array($months, [1,2,3,6,12]))
        exit(json_encode(['success'=>false,'message'=>'Invalid month selection']));

    $stmt = $pdo->prepare("
        SELECT t.*, c.interest_rate
        FROM transactions t
        JOIN customers c ON c.id=t.customer_id
        WHERE t.id=? AND t.status='pending' LIMIT 1
    ");
    $stmt->execute([$txn_id]);
    $txn = $stmt->fetch();
    if (!$txn) exit(json_encode(['success'=>false,'message'=>'Transaction not found']));

    $principal        = floatval($txn['amount']);       // e.g. 10000
    $interest_rate    = floatval($txn['interest_rate']); // e.g. 10 (%)

    // FLAT interest = same amount charged every single month
    // 10000 × 10% = 1000 per month
    // 3 months → 1000 × 3 = 3000 total interest
    // Customer pays 10000 + 3000 = 13000 total
    $monthly_interest  = round($principal * $interest_rate / 100, 2); // 1000
    $total_interest    = round($monthly_interest * $months, 2);        // 3000
    $total_due         = round($principal + $total_interest, 2);       // 13000

    // Split principal equally
    $monthly_principal = round($principal / $months, 2);               // 3333.33

    // Each monthly payment = principal portion + flat interest
    // Month 1: 3333.33 + 1000 = 4333.33
    // Month 2: 3333.33 + 1000 = 4333.33
    // Month 3: 3333.34 + 1000 = 4333.34  (last absorbs rounding)
    $monthly_payment   = round($monthly_principal + $monthly_interest, 2);

    $pay_ref = 'PAY-'.date('Ymd').'-'.str_pad(mt_rand(1,99999),5,'0',STR_PAD_LEFT);

    $pdo->beginTransaction();
    try {
        $pdo->prepare("
            INSERT INTO payments (pay_reference, transaction_id, customer_id, shop_id,
                                  principal, interest_amount, total_due)
            VALUES (?,?,?,?,?,?,?)
        ")->execute([$pay_ref, $txn['id'], $txn['customer_id'], $txn['shop_id'],
                     $principal, $total_interest, $total_due]);
        $payment_id = $pdo->lastInsertId();

        $ins_stmt = $pdo->prepare("
            INSERT INTO instalments (payment_id, customer_id, instalment_no,
                                     principal, interest_amount, total_due, due_date)
            VALUES (?,?,?,?,?,?,?)
        ");

        for ($m = 1; $m <= $months; $m++) {
            $is_last = ($m === $months);

            // Last month absorbs any rounding leftover in principal
            $this_princ = $is_last
                ? round($principal - ($monthly_principal * ($months - 1)), 2)
                : $monthly_principal;

            // Interest is ALWAYS the same flat amount every month
            $this_int   = $monthly_interest;
            $this_total = round($this_princ + $this_int, 2);
            $due        = date('Y-m-d', strtotime("+{$m} month"));

            $ins_stmt->execute([
                $payment_id, $txn['customer_id'],
                $m, $this_princ, $this_int, $this_total, $due
            ]);
        }

        $pdo->prepare("UPDATE transactions SET status='approved' WHERE id=?")->execute([$txn_id]);
        $pdo->commit();

        exit(json_encode([
            'success'          => true,
            'message'          => 'Approved! '.$months.' monthly instalments created.',
            'pay_reference'    => $pay_ref,
            'principal'        => $principal,
            'monthly_interest' => $monthly_interest,
            'total_interest'   => $total_interest,
            'total_due'        => $total_due,
            'monthly_payment'  => $monthly_payment,
            'months'           => $months,
        ]));
    } catch (Exception $e) {
        $pdo->rollBack();
        exit(json_encode(['success'=>false,'message'=>$e->getMessage()]));
    }
}

// ── Admin: pay shop ───────────────────────────────────────────────────────────
if ($action === 'admin_pay_shop' && $role === 'admin') {
    $pay_id = intval($_POST['pay_id'] ?? 0);
    $rows   = $pdo->prepare("UPDATE payments SET admin_paid_shop=1,admin_paid_at=NOW() WHERE id=? AND admin_paid_shop=0");
    $rows->execute([$pay_id]);
    if ($rows->rowCount() === 0) exit(json_encode(['success'=>false,'message'=>'Already settled']));
    exit(json_encode(['success'=>true,'message'=>'Shop payment marked as settled']));
}

// ── Admin: mark one instalment paid ──────────────────────────────────────────
if ($action === 'pay_instalment' && $role === 'admin') {
    $ins_id      = intval($_POST['ins_id']      ?? 0);
    $customer_id = intval($_POST['customer_id'] ?? 0);

    $stmt = $pdo->prepare("SELECT * FROM instalments WHERE id=? AND customer_id=? AND is_paid=0 LIMIT 1");
    $stmt->execute([$ins_id, $customer_id]);
    $ins = $stmt->fetch();
    if (!$ins) exit(json_encode(['success'=>false,'message'=>'Not found or already paid']));

    $pdo->beginTransaction();
    try {
        $pdo->prepare("UPDATE instalments SET is_paid=1, paid_at=NOW() WHERE id=?")->execute([$ins_id]);

        // Reduce used_credit by the principal portion only (interest is the cost, not credit)
        $pdo->prepare("UPDATE customers SET used_credit=GREATEST(0, used_credit-?) WHERE id=?")
            ->execute([$ins['principal'], $customer_id]);

        // Check if all instalments for this payment are done
        $rem = $pdo->prepare("SELECT COUNT(*) FROM instalments WHERE payment_id=? AND is_paid=0");
        $rem->execute([$ins['payment_id']]);
        if ((int)$rem->fetchColumn() === 0) {
            $pdo->prepare("UPDATE payments SET customer_paid=1, customer_paid_at=NOW() WHERE id=?")
                ->execute([$ins['payment_id']]);
        }

        $pdo->commit();
        exit(json_encode(['success'=>true,'message'=>'Instalment marked as paid']));
    } catch (Exception $e) {
        $pdo->rollBack();
        exit(json_encode(['success'=>false,'message'=>$e->getMessage()]));
    }
}

// ── Admin: reject transaction ─────────────────────────────────────────────────
if ($action === 'reject_transaction' && $role === 'admin') {
    $txn_id = intval($_POST['txn_id'] ?? 0);
    $stmt   = $pdo->prepare("SELECT * FROM transactions WHERE id=? AND status='pending' LIMIT 1");
    $stmt->execute([$txn_id]);
    $txn = $stmt->fetch();
    if (!$txn) exit(json_encode(['success'=>false,'message'=>'Not found']));

    $pdo->beginTransaction();
    try {
        $pdo->prepare("UPDATE transactions SET status='rejected' WHERE id=?")->execute([$txn_id]);
        $pdo->prepare("UPDATE customers SET used_credit=GREATEST(0, used_credit-?) WHERE id=?")
            ->execute([$txn['amount'], $txn['customer_id']]);
        $pdo->commit();
        exit(json_encode(['success'=>true,'message'=>'Transaction rejected and credit restored']));
    } catch (Exception $e) {
        $pdo->rollBack();
        exit(json_encode(['success'=>false,'message'=>$e->getMessage()]));
    }
}

exit(json_encode(['success'=>false,'message'=>'Unknown action']));