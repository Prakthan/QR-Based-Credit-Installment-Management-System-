<?php

session_set_cookie_params([
    'lifetime' => 86400,
    'path'     => '/',
    'secure'   => false,
    'httponly' => true,
    'samesite' => 'Lax',
]);

session_start();
if (($_SESSION['user_role'] ?? '') !== 'admin') { header('Location: ../index.php'); exit; }
require_once __DIR__ . '/../php/db.php';

// Stats
$total_customers  = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$total_shops      = $pdo->query("SELECT COUNT(*) FROM shops")->fetchColumn();
$pending_txns     = $pdo->query("SELECT COUNT(*) FROM transactions WHERE status='pending'")->fetchColumn();
$unpaid_to_shops  = $pdo->query("SELECT COALESCE(SUM(principal),0) FROM payments WHERE admin_paid_shop=0 AND customer_paid=0")->fetchColumn();

// Recent transactions
$recent_txns = $pdo->query("
    SELECT t.*, c.name AS customer_name, s.name AS shop_name
    FROM transactions t
    JOIN customers c ON c.id = t.customer_id
    JOIN shops s ON s.id = t.shop_id
    ORDER BY t.created_at DESC LIMIT 10
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard – CreditLink</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<style>
  :root{--bg:#0a0a0f;--surface:#12121a;--border:#1e1e2e;--accent:#6c63ff;--accent2:#ff6584;--text:#e8e8f0;--muted:#6b6b80;--success:#43e97b;--warning:#ffd166;}
  *{box-sizing:border-box;margin:0;padding:0;}
  body{background:var(--bg);color:var(--text);font-family:'DM Sans',sans-serif;display:flex;min-height:100vh;}
  /* Sidebar */
  .sidebar{width:220px;background:var(--surface);border-right:1px solid var(--border);padding:28px 0;display:flex;flex-direction:column;flex-shrink:0;}
  .sidebar .logo{font-family:'Syne',sans-serif;font-size:20px;font-weight:800;padding:0 24px 28px;color:var(--text);}
  .sidebar .logo span{color:var(--accent);}
  .sidebar a{display:flex;align-items:center;gap:10px;padding:11px 24px;color:var(--muted);text-decoration:none;font-size:14px;font-weight:500;transition:all .15s;}
  .sidebar a:hover,.sidebar a.active{color:var(--text);background:rgba(108,99,255,.12);border-left:3px solid var(--accent);}
  .sidebar .spacer{flex:1;}
  .sidebar .logout{color:var(--accent2);}
  /* Main */
  .main{flex:1;padding:36px;}
  .page-title{font-family:'Syne',sans-serif;font-size:26px;font-weight:800;margin-bottom:28px;}
  .page-title span{color:var(--muted);font-size:14px;font-weight:400;margin-left:10px;}
  /* Stats grid */
  .stats{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:32px;}
  .stat-card{background:var(--surface);border:1px solid var(--border);border-radius:14px;padding:22px;}
  .stat-card .label{font-size:12px;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:10px;}
  .stat-card .value{font-family:'Syne',sans-serif;font-size:28px;font-weight:800;}
  .stat-card.accent .value{color:var(--accent);}
  .stat-card.danger  .value{color:var(--accent2);}
  .stat-card.success .value{color:var(--success);}
  .stat-card.warn    .value{color:var(--warning);}
  /* Table */
  .section-title{font-family:'Syne',sans-serif;font-size:16px;font-weight:700;margin-bottom:14px;}
  .table-wrap{background:var(--surface);border:1px solid var(--border);border-radius:14px;overflow:auto;}
  table{width:100%;border-collapse:collapse;}
  th{text-align:left;padding:14px 18px;font-size:11px;text-transform:uppercase;letter-spacing:.5px;color:var(--muted);border-bottom:1px solid var(--border);}
  td{padding:13px 18px;font-size:14px;border-bottom:1px solid var(--border);}
  tr:last-child td{border-bottom:none;}
  .badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600;}
  .badge.pending {background:rgba(255,209,102,.15);color:var(--warning);}
  .badge.approved{background:rgba(67,233,123,.15);color:var(--success);}
  .badge.rejected{background:rgba(255,101,132,.15);color:var(--accent2);}
  .btn{padding:7px 14px;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;border:none;font-family:'DM Sans',sans-serif;}
  .btn-primary{background:var(--accent);color:#fff;}
  .btn-sm{padding:5px 10px;font-size:11px;}
</style>
</head>
<body>
<nav class="sidebar">
  <div class="logo">Credit<span>Link</span></div>
  <a href="dashboard.php" class="active">⬛ Dashboard</a>
  <a href="customers.php">👤 Customers</a>
  <a href="shops.php">🏪 Shops</a>
  <a href="payments.php">💳 Payments</a>
  <div class="spacer"></div>
  <a href="../logout.php" class="logout">⇐ Logout</a>
</nav>

<main class="main">
  <div class="page-title">Dashboard <span>Welcome, <?= htmlspecialchars($_SESSION['user_name']) ?></span></div>

  <div class="stats">
    <div class="stat-card accent">
      <div class="label">Total Customers</div>
      <div class="value"><?= $total_customers ?></div>
    </div>
    <div class="stat-card success">
      <div class="label">Total Shops</div>
      <div class="value"><?= $total_shops ?></div>
    </div>
    <div class="stat-card warn">
      <div class="label">Pending Transactions</div>
      <div class="value"><?= $pending_txns ?></div>
    </div>
    <div class="stat-card danger">
      <div class="label">Unpaid to Shops (Rs.)</div>
      <div class="value"><?= number_format($unpaid_to_shops, 2) ?></div>
    </div>
  </div>

  <div class="section-title">Recent Transactions</div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Reference</th><th>Customer</th><th>Shop</th><th>Amount</th><th>Status</th><th>Date</th><th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($recent_txns as $txn): ?>
        <tr>
          <td><?= htmlspecialchars($txn['txn_reference']) ?></td>
          <td><?= htmlspecialchars($txn['customer_name']) ?></td>
          <td><?= htmlspecialchars($txn['shop_name']) ?></td>
          <td>Rs. <?= number_format($txn['amount'], 2) ?></td>
          <td><span class="badge <?= $txn['status'] ?>"><?= ucfirst($txn['status']) ?></span></td>
          <td><?= date('d M Y', strtotime($txn['created_at'])) ?></td>
          <td>
            <?php if ($txn['status'] === 'pending'): ?>
              <button class="btn btn-primary btn-sm" onclick="approve(<?= $txn['id'] ?>)">Approve</button>
              <button class="btn btn-sm" style="background:var(--accent2);color:#fff;margin-left:4px" onclick="reject(<?= $txn['id'] ?>)">Reject</button>
            <?php else: ?>—<?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$recent_txns): ?>
        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:30px">No transactions yet</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</main>

<script>
async function approve(id) {
  const due = prompt('Set due date (YYYY-MM-DD):');
  if (due === null) return;
  const fd = new FormData();
  fd.append('action','approve_transaction'); fd.append('txn_id', id); fd.append('due_date', due);
  const res = await fetch('../php/payment.php', {method:'POST',body:fd});
  const d = await res.json();
  alert(d.message); if(d.success) location.reload();
}
async function reject(id) {
  if (!confirm('Reject this transaction?')) return;
  const fd = new FormData();
  fd.append('action','reject_transaction'); fd.append('txn_id', id);
  const res = await fetch('../php/payment.php', {method:'POST',body:fd});
  const d = await res.json();
  alert(d.message); if(d.success) location.reload();
}
</script>
</body>
</html>