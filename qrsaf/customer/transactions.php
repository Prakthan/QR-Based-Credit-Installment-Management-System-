<?php
session_set_cookie_params(['lifetime'=>86400,'path'=>'/','secure'=>false,'httponly'=>true,'samesite'=>'Lax']);
session_start();
if (($_SESSION['user_role'] ?? '') !== 'customer') { header('Location: ../index.php'); exit; }
require_once __DIR__ . '/../php/db.php';

$cid = $_SESSION['user_id'];

$txns = $pdo->prepare("
    SELECT t.*, s.name AS shop_name,
           p.id AS pay_id, p.total_due, p.interest_amount, p.admin_paid_shop, p.customer_paid, p.pay_reference
    FROM transactions t
    JOIN shops s ON s.id=t.shop_id
    LEFT JOIN payments p ON p.transaction_id=t.id
    WHERE t.customer_id=?
    ORDER BY t.created_at DESC
");
$txns->execute([$cid]); $txns=$txns->fetchAll();

// Get all instalments for this customer
$ins_raw = $pdo->prepare("SELECT * FROM instalments WHERE customer_id=? ORDER BY payment_id, instalment_no");
$ins_raw->execute([$cid]); $ins_raw=$ins_raw->fetchAll();
$ins_by_pay = [];
foreach($ins_raw as $ins) $ins_by_pay[$ins['payment_id']][] = $ins;

$page = 'transactions';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>My Transactions – CreditLink</title>
<link rel="stylesheet" href="../css/style.css">
<style>
/* ═══════════════════════════════════════════════
   CSS VARIABLES
═══════════════════════════════════════════════ */
:root {
  --bg:       #f9f9f9;
  --surface:  #ffffff;
  --surface2: #f4f4f5;
  --border:   #e4e4e7;
  --text:     #111111;
  --muted:    #6b7280;
  --accent:   #3b82f6;
  --success:  #10b981;
  --warning:  #f59e0b;
  --danger:   #ef4444;

  /* Layout */
  --sidebar-w: 240px;
  --radius:    14px;
  --radius-sm: 8px;
  --gap:       16px;
  --gap-lg:    24px;
}
@media (prefers-color-scheme: dark) {
  :root {
    --bg:       #111111;
    --surface:  #1c1c1e;
    --surface2: #2c2c2e;
    --border:   #3a3a3c;
    --text:     #f2f2f7;
    --muted:    #a1a1aa;
  }
}

/* ═══════════════════════════════════════════════
   ANIMATIONS
═══════════════════════════════════════════════ */
@keyframes fadeIn   { from { opacity: 0; } to { opacity: 1; } }
@keyframes slideDown {
  from { opacity: 0; transform: translateY(-6px); }
  to   { opacity: 1; transform: translateY(0); }
}

/* ═══════════════════════════════════════════════
   RESET / BASE
═══════════════════════════════════════════════ */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html { -webkit-text-size-adjust: 100%; }
body {
  font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
  background: var(--bg);
  color: var(--text);
  min-height: 100vh;
  overflow-x: hidden;
}

/* ═══════════════════════════════════════════════
   SIDEBAR
═══════════════════════════════════════════════ */
.sidebar {
  position: fixed;
  top: 0; left: 0;
  width: var(--sidebar-w);
  height: 100vh;
  background: var(--surface);
  border-right: 1px solid var(--border);
  display: flex;
  flex-direction: column;
  z-index: 200;
  transition: transform .28s cubic-bezier(.4,0,.2,1);
  overflow-y: auto;
  -webkit-overflow-scrolling: touch;
}
.sidebar-logo {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 20px 18px 16px;
  border-bottom: 1px solid var(--border);
  flex-shrink: 0;
}
.sidebar-logo .icon {
  width: 38px; height: 38px;
  background: var(--accent);
  border-radius: 10px;
  display: grid; place-items: center;
  font-size: 1.2rem;
  flex-shrink: 0;
}
.sidebar-logo span { font-weight: 700; font-size: .95rem; display: block; color: var(--text); }
.sidebar-logo small { font-size: .72rem; color: var(--muted); }

.sidebar nav {
  flex: 1;
  padding: 12px 10px;
  display: flex;
  flex-direction: column;
  gap: 2px;
}
.nav-label {
  font-size: .65rem;
  font-weight: 700;
  letter-spacing: .08em;
  text-transform: uppercase;
  color: var(--muted);
  padding: 8px 8px 4px;
}
.nav-link {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 12px;
  border-radius: var(--radius-sm);
  font-size: .875rem;
  font-weight: 500;
  color: var(--muted);
  text-decoration: none;
  transition: background .15s, color .15s;
  min-height: 44px;
}
.nav-link:hover  { background: var(--surface2); color: var(--text); }
.nav-link.active { background: rgba(59,130,246,.1); color: var(--accent); font-weight: 600; }
.nav-link .ico   { font-size: 1rem; flex-shrink: 0; }

.sidebar-footer {
  padding: 14px 12px;
  border-top: 1px solid var(--border);
  flex-shrink: 0;
}
.user-badge {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 10px;
}
.avatar {
  width: 36px; height: 36px;
  border-radius: 50%;
  background: var(--accent);
  color: #fff;
  display: grid; place-items: center;
  font-weight: 700;
  font-size: .9rem;
  flex-shrink: 0;
}
.info strong { display: block; font-size: .82rem; color: var(--text); }
.info small   { font-size: .7rem; color: var(--muted); }
.btn-logout {
  width: 100%;
  padding: 9px;
  border-radius: var(--radius-sm);
  background: rgba(239,68,68,.08);
  border: 1px solid rgba(239,68,68,.2);
  color: var(--danger);
  font-size: .82rem;
  font-weight: 600;
  cursor: pointer;
  transition: background .15s;
  min-height: 40px;
}
.btn-logout:hover { background: var(--danger); color: #fff; }

/* ═══════════════════════════════════════════════
   SIDEBAR OVERLAY (mobile)
═══════════════════════════════════════════════ */
.sidebar-overlay {
  display: none;
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,.45);
  z-index: 190;
  backdrop-filter: blur(2px);
}

/* ═══════════════════════════════════════════════
   HAMBURGER
═══════════════════════════════════════════════ */
.hamburger {
  display: none;
  position: fixed;
  top: 14px; left: 14px;
  z-index: 300;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  width: 40px; height: 40px;
  font-size: 1.1rem;
  cursor: pointer;
  box-shadow: 0 2px 8px rgba(0,0,0,.1);
  transition: background .15s;
}
.hamburger:hover { background: var(--surface2); }

/* ═══════════════════════════════════════════════
   MAIN CONTENT
═══════════════════════════════════════════════ */
.main {
  margin-left: var(--sidebar-w);
  min-height: 100vh;
  padding: var(--gap-lg);
  animation: fadeIn .3s ease;
}

/* ═══════════════════════════════════════════════
   PAGE HEADER
═══════════════════════════════════════════════ */
.page-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: var(--gap);
  margin-bottom: var(--gap-lg);
  flex-wrap: wrap;
}
.page-title {
  font-size: clamp(1.25rem, 4vw, 1.6rem);
  font-weight: 700;
  color: var(--text);
  line-height: 1.2;
}
.page-title small {
  display: block;
  font-size: clamp(.72rem, 2.2vw, .82rem);
  font-weight: 400;
  color: var(--muted);
  margin-top: 3px;
}

/* ═══════════════════════════════════════════════
   SUMMARY BAR — 2-col on mobile, free-flow on wider
═══════════════════════════════════════════════ */
.summary-bar {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  margin-bottom: var(--gap-lg);
}
.summary-chip {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  padding: 12px 14px;
  flex: 1 1 calc(50% - 4px);
  min-width: 120px;
  text-align: center;
  box-shadow: 0 1px 3px rgba(0,0,0,.04);
  animation: slideDown .3s ease both;
}
@media (min-width: 480px) {
  .summary-chip { flex: 1 1 140px; }
}
.summary-chip .sc-val {
  font-size: clamp(1rem, 4vw, 1.2rem);
  font-weight: 700;
  color: var(--text);
  margin-bottom: 3px;
  line-height: 1.2;
}
.summary-chip .sc-lbl {
  font-size: clamp(.62rem, 2vw, .72rem);
  color: var(--muted);
  text-transform: uppercase;
  letter-spacing: .5px;
}

/* ═══════════════════════════════════════════════
   TABLE WRAPPER
═══════════════════════════════════════════════ */
.table-wrap {
  background: var(--surface);
  border-radius: var(--radius);
  border: 1px solid var(--border);
  box-shadow: 0 1px 4px rgba(0,0,0,.05);
  overflow: hidden;
  animation: slideDown .35s ease both;
}
.table-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 14px 18px;
  border-bottom: 1px solid var(--border);
  gap: 8px;
  flex-wrap: wrap;
}
.table-top h3 { font-size: .95rem; font-weight: 600; color: var(--text); }

/* Horizontal scroll container */
.table-scroll {
  width: 100%;
  overflow-x: auto;
  -webkit-overflow-scrolling: touch;
}

/* ═══════════════════════════════════════════════
   MAIN TABLE
═══════════════════════════════════════════════ */
table {
  width: 100%;
  border-collapse: collapse;
  min-width: 680px;
}
thead tr { background: var(--surface2); }
th {
  text-align: left;
  padding: 10px 14px;
  font-size: .7rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: .05em;
  color: var(--muted);
  white-space: nowrap;
}
td {
  padding: 12px 14px;
  font-size: .85rem;
  color: var(--text);
  border-top: 1px solid var(--border);
  vertical-align: middle;
}
tr:hover > td { background: rgba(59,130,246,.02); }
.mono { font-family: 'SF Mono','Fira Code',monospace; font-size: .76rem; color: var(--muted); }

/* Badges */
.badge {
  display: inline-block;
  padding: 3px 9px;
  border-radius: 99px;
  font-size: .7rem;
  font-weight: 600;
  white-space: nowrap;
}
.badge-approved, .badge-success { background: rgba(16,185,129,.12); color: var(--success); }
.badge-pending                  { background: rgba(245,158,11,.12);  color: var(--warning); }
.badge-rejected, .badge-failed  { background: rgba(239,68,68,.12);   color: var(--danger);  }

/* ═══════════════════════════════════════════════
   EXPAND BUTTON
═══════════════════════════════════════════════ */
.expand-btn {
  background: none;
  border: none;
  color: var(--accent);
  cursor: pointer;
  font-size: .8rem;
  font-family: inherit;
  padding: 6px 8px;
  border-radius: 6px;
  min-height: 36px;
  min-width: 36px;
  touch-action: manipulation;
  -webkit-tap-highlight-color: transparent;
  transition: background .15s;
  display: inline-grid;
  place-items: center;
}
.expand-btn:hover { background: rgba(59,130,246,.1); }

/* ═══════════════════════════════════════════════
   INSTALMENT SUB-TABLE
═══════════════════════════════════════════════ */
.ins-wrap {
  padding: 0 14px 14px 42px;
  overflow-x: auto;
  -webkit-overflow-scrolling: touch;
}
.ins-table {
  width: 100%;
  min-width: 480px;
  border-collapse: collapse;
  border-radius: var(--radius-sm);
  overflow: hidden;
  border: 1px solid var(--border);
}
.ins-table th {
  font-size: clamp(.62rem, 2vw, .7rem);
  padding: 8px 10px;
  background: var(--bg);
  color: var(--muted);
  text-transform: uppercase;
  letter-spacing: .5px;
  text-align: left;
  white-space: nowrap;
}
.ins-table td {
  font-size: clamp(.75rem, 2.5vw, .82rem);
  padding: 9px 10px;
  border-top: 1px solid var(--border);
  color: var(--text);
  white-space: nowrap;
}
.ins-row { background: var(--surface2); }

/* Month badge dots */
.month-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: clamp(24px, 6vw, 28px);
  height: clamp(24px, 6vw, 28px);
  border-radius: 50%;
  font-size: clamp(.65rem, 2vw, .75rem);
  font-weight: 700;
}
.month-badge.paid    { background: rgba(16,185,129,.2); color: var(--success); }
.month-badge.due     { background: rgba(245,158,11,.2);  color: var(--warning); }
.month-badge.overdue { background: rgba(239,68,68,.2);   color: var(--danger);  }

.overdue-text { color: var(--danger); font-weight: 600; }

/* ═══════════════════════════════════════════════
   RESPONSIVE — TABLET  ≤ 1024px
═══════════════════════════════════════════════ */
@media (max-width: 1024px) {
  :root { --sidebar-w: 220px; }
  .main { padding: 20px 18px; }
}

/* ═══════════════════════════════════════════════
   RESPONSIVE — MOBILE  ≤ 768px
   Sidebar becomes off-canvas drawer
═══════════════════════════════════════════════ */
@media (max-width: 768px) {
  .hamburger { display: grid; }

  .sidebar {
    transform: translateX(-100%);
    box-shadow: 4px 0 24px rgba(0,0,0,.18);
  }
  .sidebar.open { transform: translateX(0); }
  .sidebar-overlay.open { display: block; }

  .main {
    margin-left: 0;
    padding: 72px 14px 24px;
  }

  .page-header { margin-bottom: 16px; }
  .ins-wrap { padding: 0 8px 12px 8px; }
}

/* ═══════════════════════════════════════════════
   RESPONSIVE — SMALL MOBILE  ≤ 480px
═══════════════════════════════════════════════ */
@media (max-width: 480px) {
  .main { padding: 68px 12px 20px; }
  .table-top { padding: 11px 12px; }
  th, td { padding: 9px 10px; }
  .page-title { font-size: 1.15rem; }
  .summary-chip { padding: 10px 10px; }
}

/* ═══════════════════════════════════════════════
   RESPONSIVE — EXTRA SMALL  ≤ 360px
═══════════════════════════════════════════════ */
@media (max-width: 360px) {
  .main { padding: 64px 10px 16px; }
  .summary-bar { gap: 6px; }
  .summary-chip { flex: 1 1 calc(50% - 3px); padding: 8px; }
}
</style>
</head>
<body>
<?php
$name=$_SESSION['user_name']??'Customer'; $initial=strtoupper(substr($name,0,1));
?>
<button class="hamburger" onclick="toggleSidebar()">☰</button>
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo"><div class="icon">💳</div><div><span>CreditLink</span><small>Customer</small></div></div>
  <nav>
    <div class="nav-label">My Account</div>
    <a href="dashboard.php" class="nav-link"><span class="ico">⬛</span><span>Dashboard</span></a>
    <a href="transactions.php" class="nav-link active"><span class="ico">📋</span><span>Transactions</span></a>
    <a href="qr.php" class="nav-link"><span class="ico">🔲</span><span>My QR Code</span></a>
  </nav>
  <div class="sidebar-footer">
    <div class="user-badge"><div class="avatar"><?= $initial ?></div><div class="info"><strong><?= htmlspecialchars($name) ?></strong><small>Customer</small></div></div>
    <button class="btn-logout" onclick="window.location='../logout.php'">⇐ Logout</button>
  </div>
</aside>

<main class="main">
  <div class="page-header">
    <div class="page-title">My Transactions<small>3-month instalment plan</small></div>
  </div>

  <!-- Summary chips -->
  <?php
  $total_due_all   = array_sum(array_column($ins_raw, 'total_due'));
  $total_paid_all  = array_sum(array_filter(array_column($ins_raw,'total_due'), fn($v,$k)=>$ins_raw[$k]['is_paid'], ARRAY_FILTER_USE_BOTH));
  $overdue_count   = count(array_filter($ins_raw, fn($i)=>!$i['is_paid'] && strtotime($i['due_date'])<time()));
  $next_due        = null;
  foreach($ins_raw as $i) { if(!$i['is_paid']){ $next_due=$i; break; } }
  ?>
  <div class="summary-bar">
    <div class="summary-chip">
      <div class="sc-val">Rs. <?= number_format($total_due_all,0) ?></div>
      <div class="sc-lbl">Total to Repay</div>
    </div>
    <div class="summary-chip">
      <div class="sc-val" style="color:var(--success)">Rs. <?= number_format($total_paid_all,0) ?></div>
      <div class="sc-lbl">Total Paid</div>
    </div>
    <div class="summary-chip">
      <div class="sc-val" style="color:var(--danger)"><?= $overdue_count ?></div>
      <div class="sc-lbl">Overdue Instalments</div>
    </div>
    <?php if ($next_due): ?>
    <div class="summary-chip">
      <div class="sc-val" style="color:var(--warning)">Rs. <?= number_format($next_due['total_due'],0) ?></div>
      <div class="sc-lbl">Next Due · <?= date('d M Y',strtotime($next_due['due_date'])) ?></div>
    </div>
    <?php endif; ?>
  </div>

  <!-- Transactions with instalments -->
  <div class="table-wrap">
    <div class="table-top"><h3>All Transactions</h3></div>
    <div class="table-scroll">
    <table>
      <thead>
        <tr>
          <th></th>
          <th>Reference</th>
          <th>Shop</th>
          <th>Purchase</th>
          <th>Total + Interest</th>
          <th>Status</th>
          <th>Instalments</th>
          <th>Date</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($txns as $t):
          $ins_list   = isset($t['pay_id']) ? ($ins_by_pay[$t['pay_id']] ?? []) : [];
          $paid_count = count(array_filter($ins_list, fn($i)=>$i['is_paid']));
        ?>
        <tr>
          <td>
            <?php if ($ins_list): ?>
            <button class="expand-btn" onclick="toggleIns('<?= $t['id'] ?>')" id="expbtn-<?= $t['id'] ?>">▶</button>
            <?php endif; ?>
          </td>
          <td class="mono"><?= htmlspecialchars($t['txn_reference']) ?></td>
          <td><?= htmlspecialchars($t['shop_name']) ?></td>
          <td>Rs. <?= number_format($t['amount'],2) ?></td>
          <td>
            <?php if ($t['total_due']): ?>
              <strong>Rs. <?= number_format($t['total_due'],2) ?></strong>
              <div style="font-size:.7rem;color:var(--muted)">incl. interest</div>
            <?php else: ?>—<?php endif; ?>
          </td>
          <td><span class="badge badge-<?= $t['status'] ?>"><?= ucfirst($t['status']) ?></span></td>
          <td>
            <?php if ($ins_list): ?>
              <div style="display:flex;gap:4px;align-items:center">
                <?php foreach($ins_list as $ins):
                  $cls = $ins['is_paid'] ? 'paid' : (strtotime($ins['due_date'])<time()?'overdue':'due');
                ?>
                <div style="width:12px;height:12px;border-radius:50%;background:<?= $cls==='paid'?'var(--success)':($cls==='overdue'?'var(--danger)':'var(--warning)') ?>" title="Month <?= $ins['instalment_no'] ?>: <?= $cls ?>"></div>
                <?php endforeach; ?>
                <span style="font-size:.75rem;color:var(--muted);margin-left:4px"><?= $paid_count ?>/3</span>
              </div>
            <?php else: ?>—<?php endif; ?>
          </td>
          <td style="font-size:.8rem"><?= date('d M Y',strtotime($t['created_at'])) ?></td>
        </tr>

        <!-- Instalment detail rows -->
        <?php if ($ins_list): ?>
        <tr id="ins-<?= $t['id'] ?>" style="display:none">
          <td colspan="8" style="padding:0">
            <div class="ins-wrap">
              <table class="ins-table">
                <thead>
                  <tr>
                    <th>Month</th>
                    <th>Principal</th>
                    <th>Interest</th>
                    <th>Total</th>
                    <th>Due Date</th>
                    <th>Status</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach($ins_list as $ins):
                    $is_overdue = !$ins['is_paid'] && strtotime($ins['due_date']) < time();
                    $cls = $ins['is_paid'] ? 'paid' : ($is_overdue ? 'overdue' : 'due');
                  ?>
                  <tr class="ins-row">
                    <td>
                      <div class="month-badge <?= $cls ?>">
                        <?= $ins['is_paid'] ? '✓' : $ins['instalment_no'] ?>
                      </div>
                    </td>
                    <td>Rs. <?= number_format($ins['principal'],2) ?></td>
                    <td style="color:var(--warning)">Rs. <?= number_format($ins['interest_amount'],2) ?></td>
                    <td><strong>Rs. <?= number_format($ins['total_due'],2) ?></strong></td>
                    <td class="<?= $is_overdue?'overdue-text':'' ?>">
                      <?= date('d M Y',strtotime($ins['due_date'])) ?>
                      <?= $is_overdue ? ' ⚠' : '' ?>
                    </td>
                    <td>
                      <?php if($ins['is_paid']): ?>
                        <span class="badge badge-approved">✓ Paid <?= date('d M Y',strtotime($ins['paid_at'])) ?></span>
                      <?php elseif($is_overdue): ?>
                        <span class="badge badge-rejected">Overdue</span>
                      <?php else: ?>
                        <span class="badge badge-pending">Pending</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </td>
        </tr>
        <?php endif; ?>

        <?php endforeach; ?>
        <?php if (!$txns): ?><tr><td colspan="8" style="text-align:center;color:var(--muted);padding:28px">No transactions yet</td></tr><?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
</main>
<script>
function toggleIns(id){
  const row=document.getElementById('ins-'+id);
  const btn=document.getElementById('expbtn-'+id);
  const hidden=row.style.display==='none';
  row.style.display=hidden?'table-row':'none';
  btn.textContent=hidden?'▼':'▶';
}
function toggleSidebar(){ document.getElementById('sidebar').classList.toggle('open'); document.getElementById('sidebarOverlay').classList.toggle('open'); }
</script>
</body>
</html>