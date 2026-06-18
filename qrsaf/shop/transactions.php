<?php
session_start();
if (($_SESSION['user_role'] ?? '') !== 'shop') { header('Location: ../index.php'); exit; }
require_once __DIR__ . '/../php/db.php';

$sid = $_SESSION['user_id'];
$txns = $pdo->prepare("
    SELECT t.*, c.name AS customer_name, c.customer_code,
           p.total_due, p.admin_paid_shop, p.pay_reference
    FROM transactions t
    JOIN customers c ON c.id = t.customer_id
    LEFT JOIN payments p ON p.transaction_id = t.id
    WHERE t.shop_id = ?
    ORDER BY t.created_at DESC
");
$txns->execute([$sid]);
$txns = $txns->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Transactions – CreditLink Shop</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<style>
  :root {
  --bg:      #0a0a0f;
  --surface: #12121a;
  --border:  #1e1e2e;
  --accent:  #6c63ff;
  --accent2: #ff6584;
  --text:    #e8e8f0;
  --muted:   #6b6b80;
  --success: #43e97b;
  --warning: #ffd166;
}
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

body {
  background: var(--bg);
  color: var(--text);
  font-family: 'DM Sans', system-ui, sans-serif;
  min-height: 100vh;
}

/* ── Nav ── */
nav {
  background: var(--surface);
  border-bottom: 1px solid var(--border);
  padding: 0 max(16px, env(safe-area-inset-left, 16px));
  display: flex;
  align-items: center;
  gap: clamp(14px, 4vw, 28px);
  height: 56px;
  position: sticky;
  top: 0;
  z-index: 100;
}
.logo {
  font-family: 'Syne', system-ui, sans-serif;
  font-size: clamp(16px, 4.5vw, 20px);
  font-weight: 800;
  margin-right: auto;
  white-space: nowrap;
  color: var(--text);
}
.logo span { color: var(--accent); }

.nav-links { display: flex; gap: clamp(12px, 3.5vw, 24px); align-items: center; }
nav a {
  color: var(--muted);
  text-decoration: none;
  font-size: clamp(12px, 3.2vw, 14px);
  font-weight: 500;
  white-space: nowrap;
}
nav a:hover, nav a.active { color: var(--accent); }

@media (max-width: 360px) { .nav-links { display: none; } }

/* ── Container ── */
.container {
  max-width: 1060px;
  margin: 0 auto;
  padding: clamp(20px, 5vw, 36px) clamp(14px, 4vw, 20px);
}

/* ── Page title ── */
.page-title {
  font-family: 'Syne', system-ui, sans-serif;
  font-size: clamp(20px, 5.5vw, 26px);
  font-weight: 800;
  margin-bottom: clamp(18px, 5vw, 28px);
  color: var(--text);
}

/* ── Table wrapper: scrolls horizontally on mobile ── */
.table-wrap {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: clamp(10px, 3vw, 14px);
  overflow-x: auto;
  -webkit-overflow-scrolling: touch;
}

table {
  width: 100%;
  min-width: 560px;        /* prevents column crushing */
  border-collapse: collapse;
}

th {
  text-align: left;
  padding: clamp(10px, 3vw, 13px) clamp(12px, 3.5vw, 18px);
  font-size: clamp(10px, 2.5vw, 11px);
  text-transform: uppercase;
  letter-spacing: .5px;
  color: var(--muted);
  border-bottom: 1px solid var(--border);
  white-space: nowrap;
}

td {
  padding: clamp(10px, 3vw, 12px) clamp(12px, 3.5vw, 18px);
  font-size: clamp(12px, 3.2vw, 13px);
  border-bottom: 1px solid var(--border);
  color: var(--text);
  white-space: nowrap;
}

tr:last-child td { border-bottom: none; }
tr:hover td { background: rgba(255,255,255,.02); }

/* ── Badges ── */
.badge {
  display: inline-block;
  padding: 3px 9px;
  border-radius: 20px;
  font-size: clamp(10px, 2.5vw, 11px);
  font-weight: 600;
}
.badge.pending  { background: rgba(255,209,102,.15); color: var(--warning); }
.badge.approved { background: rgba(67,233,123,.15);  color: var(--success); }
.badge.rejected { background: rgba(255,101,132,.15); color: var(--accent2); }
.badge.yes      { background: rgba(67,233,123,.15);  color: var(--success); }
.badge.no       { background: rgba(255,209,102,.12); color: var(--warning); }
</style>
</head>
<body>
<nav>
  <div class="logo">Credit<span>Link</span></div>
  <a href="dashboard.php">Dashboard</a>
  <a href="scan.php">Scan QR</a>
  <a href="transactions.php" class="active">Transactions</a>
  <a href="../logout.php" style="color:#ff6584;margin-left:auto">Logout</a>
</nav>
<div class="container">
  <div class="page-title">My Transactions</div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>TXN Ref</th><th>Customer</th><th>Amount</th><th>Total (w/interest)</th><th>TXN Status</th><th>Admin Paid Us</th><th>Date</th></tr></thead>
      <tbody>
        <?php foreach ($txns as $t): ?>
        <tr>
          <td style="font-size:11px;color:var(--muted)"><?= htmlspecialchars($t['txn_reference']) ?></td>
          <td><?= htmlspecialchars($t['customer_name']) ?> <span style="font-size:11px;color:var(--muted)">(<?= htmlspecialchars($t['customer_code']) ?>)</span></td>
          <td>Rs. <?= number_format($t['amount'],2) ?></td>
          <td><?= $t['total_due'] !== null ? 'Rs. '.number_format($t['total_due'],2) : '–' ?></td>
          <td><span class="badge <?= $t['status'] ?>"><?= ucfirst($t['status']) ?></span></td>
          <td><span class="badge <?= $t['admin_paid_shop'] ? 'yes' : 'no' ?>"><?= $t['admin_paid_shop'] ? 'Received' : 'Pending' ?></span></td>
          <td><?= date('d M Y, H:i', strtotime($t['created_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$txns): ?><tr><td colspan="7" style="text-align:center;color:var(--muted);padding:24px">No transactions yet</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
</body>
</html>