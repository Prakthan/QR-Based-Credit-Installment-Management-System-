<?php
session_start();
if (($_SESSION['user_role'] ?? '') !== 'shop') { header('Location: ../index.php'); exit; }
require_once __DIR__ . '/../php/db.php';

$sid = $_SESSION['user_id'];
$today_sales = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE shop_id=? AND DATE(created_at)=CURDATE()");
$today_sales->execute([$sid]);
$today_sales = $today_sales->fetchColumn();

$total_txns = $pdo->prepare("SELECT COUNT(*) FROM transactions WHERE shop_id=?");
$total_txns->execute([$sid]);
$total_txns = $total_txns->fetchColumn();

$pending_payment = $pdo->prepare("SELECT COALESCE(SUM(principal),0) FROM payments WHERE shop_id=? AND admin_paid_shop=0");
$pending_payment->execute([$sid]);
$pending_payment = $pending_payment->fetchColumn();

$recent = $pdo->prepare("
    SELECT t.*, c.name AS customer_name, c.customer_code FROM transactions t
    JOIN customers c ON c.id = t.customer_id
    WHERE t.shop_id = ? ORDER BY t.created_at DESC LIMIT 8
");
$recent->execute([$sid]);
$recent = $recent->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Shop Dashboard – CreditLink</title>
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
  max-width: 1000px;
  margin: 0 auto;
  padding: clamp(20px, 5vw, 36px) clamp(14px, 4vw, 20px);
}

/* ── Top bar ── */
.top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: clamp(18px, 5vw, 28px);
  flex-wrap: wrap;          /* title & button wrap on tiny screens */
}
.page-title {
  font-family: 'Syne', system-ui, sans-serif;
  font-size: clamp(20px, 5.5vw, 26px);
  font-weight: 800;
  line-height: 1.2;
}
.btn {
  padding: clamp(9px, 2.5vw, 11px) clamp(16px, 4vw, 22px);
  border-radius: 10px;
  font-size: clamp(13px, 3.2vw, 14px);
  font-weight: 600;
  cursor: pointer;
  border: none;
  font-family: 'DM Sans', system-ui, sans-serif;
  background: var(--accent);
  color: #fff;
  min-height: 44px;                   /* touch target */
  touch-action: manipulation;
  -webkit-tap-highlight-color: transparent;
  white-space: nowrap;
  transition: opacity .2s;
}
.btn:hover { opacity: .85; }

/* ── Stat cards: 1-col on phone → 3-col on desktop ── */
.stats {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
  gap: clamp(10px, 3vw, 16px);
  margin-bottom: clamp(22px, 6vw, 32px);
}
.stat-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: clamp(10px, 3vw, 14px);
  padding: clamp(14px, 4vw, 22px);
}
.stat-card .label {
  font-size: clamp(10px, 2.5vw, 12px);
  color: var(--muted);
  text-transform: uppercase;
  letter-spacing: .5px;
  margin-bottom: 8px;
}
.stat-card .value {
  font-family: 'Syne', system-ui, sans-serif;
  font-size: clamp(20px, 6vw, 26px);
  font-weight: 800;
  color: var(--text);
}

/* ── Section title ── */
.section-title {
  font-family: 'Syne', system-ui, sans-serif;
  font-size: clamp(14px, 4vw, 16px);
  font-weight: 700;
  margin-bottom: clamp(10px, 3vw, 14px);
  color: var(--text);
}

/* ── Table: scrolls horizontally on small screens ── */
.table-wrap {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: clamp(10px, 3vw, 14px);
  overflow-x: auto;
  -webkit-overflow-scrolling: touch;
}
table {
  width: 100%;
  min-width: 520px;          /* prevents column crushing */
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
  font-size: clamp(12px, 3.2vw, 14px);
  border-bottom: 1px solid var(--border);
  color: var(--text);
  white-space: nowrap;
}
tr:last-child td { border-bottom: none; }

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
</style>
</head>
<body>
<nav>
  <div class="logo">Credit<span>Link</span></div>
  <a href="dashboard.php" class="active">Dashboard</a>
  <a href="scan.php">Scan QR</a>
  <a href="transactions.php">Transactions</a>
  <a href="../logout.php" style="color:#ff6584;margin-left:auto">Logout</a>
</nav>

<div class="container">
  <div class="top">
    <div class="page-title">Shop Dashboard<div style="font-size:13px;font-weight:400;color:var(--muted);margin-top:4px"><?= htmlspecialchars($_SESSION['user_name']) ?></div></div>
    <a href="scan.php"><button class="btn">📷 Scan Customer QR</button></a>
  </div>

  <div class="stats">
    <div class="stat-card" style="border-color:rgba(67,233,123,.3)">
      <div class="label">Today's Sales</div>
      <div class="value" style="color:var(--success)">Rs. <?= number_format($today_sales, 0) ?></div>
    </div>
    <div class="stat-card" style="border-color:rgba(108,99,255,.3)">
      <div class="label">Total Transactions</div>
      <div class="value" style="color:var(--accent)"><?= $total_txns ?></div>
    </div>
    <div class="stat-card" style="border-color:rgba(255,101,132,.3)">
      <div class="label">Pending Admin Payment</div>
      <div class="value" style="color:var(--accent2)">Rs. <?= number_format($pending_payment, 0) ?></div>
    </div>
  </div>

  <div class="section-title">Recent Transactions</div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Reference</th><th>Customer</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
      <tbody>
        <?php foreach ($recent as $t): ?>
        <tr>
          <td style="font-size:12px;color:var(--muted)"><?= htmlspecialchars($t['txn_reference']) ?></td>
          <td><?= htmlspecialchars($t['customer_name']) ?> <span style="font-size:11px;color:var(--muted)">(<?= htmlspecialchars($t['customer_code']) ?>)</span></td>
          <td>Rs. <?= number_format($t['amount'],2) ?></td>
          <td><span class="badge <?= $t['status'] ?>"><?= ucfirst($t['status']) ?></span></td>
          <td><?= date('d M Y, H:i', strtotime($t['created_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$recent): ?><tr><td colspan="5" style="text-align:center;color:var(--muted);padding:24px">No transactions yet</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
</body>
</html>