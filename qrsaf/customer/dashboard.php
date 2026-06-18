<?php
session_set_cookie_params(['lifetime'=>86400,'path'=>'/','secure'=>false,'httponly'=>true,'samesite'=>'Lax']);
session_start();
if (($_SESSION['user_role'] ?? '') !== 'customer') { header('Location: ../index.php'); exit; }
require_once __DIR__ . '/../php/db.php';

$cid = $_SESSION['user_id'];
$customer = $pdo->prepare("SELECT *,(credit_limit-used_credit) AS available FROM customers WHERE id=?");
$customer->execute([$cid]); $customer=$customer->fetch();

$recent = $pdo->prepare("SELECT t.*,s.name AS shop_name FROM transactions t JOIN shops s ON s.id=t.shop_id WHERE t.customer_id=? ORDER BY t.created_at DESC LIMIT 5");
$recent->execute([$cid]); $recent=$recent->fetchAll();

$pending_dues = $pdo->prepare("SELECT COALESCE(SUM(total_due),0) as total FROM payments WHERE customer_id=? AND customer_paid=0");
$pending_dues->execute([$cid]); $pending_dues=$pending_dues->fetch()['total'];

$pct = $customer['credit_limit']>0 ? min(100,($customer['used_credit']/$customer['credit_limit'])*100) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>My Dashboard – CreditLink</title>
<link rel="stylesheet" href="../css/style.css">
<style>
/* ═══════════════════════════════════════════════
   CSS VARIABLES
═══════════════════════════════════════════════ */
:root {
  --surface:  #ffffff;
  --surface2: #f4f4f5;
  --text:     #111111;
  --muted:    #6b7280;
  --accent:   #3b82f6;
  --warning:  #f59e0b;
  --success:  #10b981;
  --danger:   #ef4444;

  /* Layout */
  --sidebar-w: 240px;
  --nav-h:     60px;
  --radius:    14px;
  --radius-sm: 8px;
  --gap:       16px;
  --gap-lg:    24px;
}

@media (prefers-color-scheme: dark) {
  :root {
    --surface:  #1c1c1e;
    --surface2: #2c2c2e;
    --text:     #f2f2f7;
    --muted:    #a1a1aa;
  }
}

/* ═══════════════════════════════════════════════
   ANIMATIONS
═══════════════════════════════════════════════ */
@keyframes popIn {
  from { transform: scale(.85); opacity: 0; }
  to   { transform: scale(1);   opacity: 1; }
}
@keyframes pulse {
  0%, 100% { box-shadow: 0 0 0 0   rgba(245,158,11,.4); }
  50%       { box-shadow: 0 0 0 14px rgba(245,158,11,0); }
}
@keyframes slideDown {
  from { opacity: 0; transform: translateY(-8px); }
  to   { opacity: 1; transform: translateY(0); }
}
@keyframes fadeIn {
  from { opacity: 0; }
  to   { opacity: 1; }
}

/* ═══════════════════════════════════════════════
   RESET / BASE
═══════════════════════════════════════════════ */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html { -webkit-text-size-adjust: 100%; }
body {
  font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
  background: var(--surface2);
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
  border-right: 1px solid rgba(0,0,0,.08);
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
  border-bottom: 1px solid rgba(0,0,0,.06);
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
.nav-link:hover { background: var(--surface2); color: var(--text); }
.nav-link.active {
  background: rgba(59,130,246,.1);
  color: var(--accent);
  font-weight: 600;
}
.nav-link .ico { font-size: 1rem; flex-shrink: 0; }

.sidebar-footer {
  padding: 14px 12px;
  border-top: 1px solid rgba(0,0,0,.06);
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
  top: 14px;
  left: 14px;
  z-index: 300;
  background: var(--surface);
  border: 1px solid rgba(0,0,0,.1);
  border-radius: var(--radius-sm);
  width: 40px; height: 40px;
  font-size: 1.1rem;
  cursor: pointer;
  box-shadow: 0 2px 8px rgba(0,0,0,.1);
  transition: background .15s;
}
.hamburger:hover { background: var(--surface2); }

/* ═══════════════════════════════════════════════
   MAIN CONTENT AREA
═══════════════════════════════════════════════ */
.main {
  margin-left: var(--sidebar-w);
  min-height: 100vh;
  padding: var(--gap-lg);
  max-width: 1200px;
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
   BUTTONS
═══════════════════════════════════════════════ */
.btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 9px 16px;
  border-radius: var(--radius-sm);
  font-size: .85rem;
  font-weight: 600;
  text-decoration: none;
  cursor: pointer;
  border: none;
  transition: all .15s;
  min-height: 40px;
  white-space: nowrap;
  touch-action: manipulation;
  -webkit-tap-highlight-color: transparent;
}
.btn-ghost {
  background: var(--surface);
  border: 1px solid rgba(0,0,0,.1);
  color: var(--text);
}
.btn-ghost:hover { background: var(--surface2); }
.btn-sm { padding: 6px 12px; font-size: .78rem; min-height: 34px; }

/* ═══════════════════════════════════════════════
   CARDS GRID
═══════════════════════════════════════════════ */
.cards { display: grid; gap: var(--gap); margin-bottom: var(--gap); }
.cards-3 { grid-template-columns: repeat(3, 1fr); }

.card {
  background: var(--surface);
  border-radius: var(--radius);
  padding: clamp(14px, 3.5vw, 20px);
  border: 1px solid rgba(0,0,0,.06);
  box-shadow: 0 1px 4px rgba(0,0,0,.05);
  position: relative;
  overflow: hidden;
  animation: slideDown .35s ease both;
}

/* ── Stat Cards ── */
.stat-card {
  display: flex;
  flex-direction: column;
  gap: 6px;
}
.stat-icon {
  width: 42px; height: 42px;
  border-radius: 10px;
  display: grid; place-items: center;
  font-size: 1.2rem;
  margin-bottom: 4px;
  flex-shrink: 0;
}
.stat-icon.blue   { background: rgba(59,130,246,.12);  }
.stat-icon.green  { background: rgba(16,185,129,.12);  }
.stat-icon.orange { background: rgba(245,158,11,.12);  }
.stat-value {
  font-size: clamp(1.15rem, 3.5vw, 1.55rem);
  font-weight: 700;
  color: var(--text);
  line-height: 1;
}
.stat-label {
  font-size: clamp(.68rem, 2vw, .78rem);
  color: var(--muted);
  font-weight: 500;
}

/* Glow accents */
.glow {
  position: absolute;
  width: 90px; height: 90px;
  border-radius: 50%;
  opacity: .12;
  right: -20px; bottom: -20px;
  pointer-events: none;
}
.glow-blue   { background: var(--accent); }
.glow-green  { background: var(--success); }
.glow-orange { background: var(--warning); }

/* ═══════════════════════════════════════════════
   CREDIT BAR
═══════════════════════════════════════════════ */
.credit-section { margin-bottom: var(--gap); }
.credit-bar-labels {
  display: flex;
  justify-content: space-between;
  font-size: clamp(.68rem, 2vw, .78rem);
  color: var(--muted);
  margin-bottom: 8px;
  gap: 8px;
  flex-wrap: wrap;
}
.credit-bar-bg {
  width: 100%;
  height: 10px;
  background: var(--surface2);
  border-radius: 99px;
  overflow: hidden;
}
.credit-bar-fill {
  height: 100%;
  border-radius: 99px;
  transition: width .6s cubic-bezier(.4,0,.2,1);
}

/* ═══════════════════════════════════════════════
   TABLE
═══════════════════════════════════════════════ */
.table-wrap {
  background: var(--surface);
  border-radius: var(--radius);
  border: 1px solid rgba(0,0,0,.06);
  box-shadow: 0 1px 4px rgba(0,0,0,.05);
  overflow: hidden;
  animation: slideDown .4s ease both;
}
.table-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 14px 18px;
  border-bottom: 1px solid rgba(0,0,0,.06);
  gap: 8px;
  flex-wrap: wrap;
}
.table-top h3 { font-size: .95rem; font-weight: 600; color: var(--text); }
.table-scroll { overflow-x: auto; -webkit-overflow-scrolling: touch; }

table { width: 100%; border-collapse: collapse; min-width: 480px; }
thead tr { background: var(--surface2); }
th {
  text-align: left;
  padding: 10px 16px;
  font-size: .72rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: .05em;
  color: var(--muted);
  white-space: nowrap;
}
td {
  padding: 12px 16px;
  font-size: .85rem;
  color: var(--text);
  border-top: 1px solid rgba(0,0,0,.04);
  vertical-align: middle;
}
tr:hover td { background: rgba(59,130,246,.03); }
.mono { font-family: 'SF Mono', 'Fira Code', monospace; font-size: .78rem; }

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
.badge-pending  { background: rgba(245,158,11,.12); color: var(--warning); }
.badge-rejected, .badge-failed { background: rgba(239,68,68,.12); color: var(--danger); }

/* ═══════════════════════════════════════════════
   FLOATING NOTIFICATION BELL
═══════════════════════════════════════════════ */
.notif-badge {
  position: fixed;
  bottom: max(20px, env(safe-area-inset-bottom, 20px));
  right:  max(20px, env(safe-area-inset-right,  20px));
  z-index: 500;
  background: var(--warning);
  color: #000;
  width: clamp(48px, 14vw, 56px);
  height: clamp(48px, 14vw, 56px);
  border-radius: 50%;
  display: none;
  place-items: center;
  font-size: clamp(1.3rem, 4.5vw, 1.6rem);
  cursor: pointer;
  touch-action: manipulation;
  -webkit-tap-highlight-color: transparent;
  box-shadow: 0 4px 20px rgba(245,158,11,.5);
  animation: pulse 1.5s ease-in-out infinite;
}
.notif-badge.show { display: grid; }

/* ═══════════════════════════════════════════════
   APPROVAL OVERLAY
═══════════════════════════════════════════════ */
.approval-overlay {
  position: fixed; inset: 0;
  background: rgba(0,0,0,.82);
  z-index: 999;
  display: none;
  align-items: center;
  justify-content: center;
  padding: max(16px, env(safe-area-inset-top, 16px))
           max(16px, env(safe-area-inset-right, 16px))
           max(16px, env(safe-area-inset-bottom, 16px))
           max(16px, env(safe-area-inset-left, 16px));
  box-sizing: border-box;
  overflow-y: auto;
  -webkit-overflow-scrolling: touch;
}
.approval-overlay.open { display: flex; }

.approval-box {
  background: var(--surface);
  border: 2px solid var(--warning);
  border-radius: clamp(16px, 5vw, 24px);
  padding: clamp(20px, 6vw, 36px) clamp(16px, 5vw, 28px);
  width: min(420px, 100%);
  max-width: 100%;
  text-align: center;
  animation: popIn .3s cubic-bezier(.34,1.56,.64,1);
  box-sizing: border-box;
  margin: auto;
}

.appr-pulse {
  width: clamp(60px, 18vw, 80px);
  height: clamp(60px, 18vw, 80px);
  background: rgba(245,158,11,.15);
  border: 3px solid var(--warning);
  border-radius: 50%;
  display: grid; place-items: center;
  font-size: clamp(1.5rem, 5vw, 2.2rem);
  margin: 0 auto 16px;
  animation: pulse 1.5s ease-in-out infinite;
}
.appr-tag {
  display: inline-block;
  background: rgba(59,130,246,.12);
  border: 1px solid rgba(59,130,246,.3);
  color: var(--accent);
  border-radius: 20px;
  padding: 4px 14px;
  font-size: clamp(.72rem, 2.5vw, .8rem);
  font-weight: 600;
  margin-bottom: 12px;
}
.appr-label {
  font-size: clamp(.8rem, 2.8vw, .9rem);
  color: var(--muted);
  margin-bottom: 4px;
}
.appr-amount {
  font-size: clamp(2rem, 9vw, 3rem);
  font-weight: 800;
  letter-spacing: clamp(-1px, -0.4vw, -2px);
  color: var(--text);
  margin-bottom: 4px;
  line-height: 1;
}
.appr-desc {
  font-size: clamp(.78rem, 2.5vw, .85rem);
  color: var(--muted);
  margin-bottom: 14px;
  min-height: 16px;
}
.appr-info {
  background: var(--surface2);
  border-radius: 12px;
  padding: clamp(10px, 3vw, 14px);
  margin-bottom: 16px;
  font-size: clamp(.78rem, 2.5vw, .85rem);
}
.appr-info .row {
  display: flex;
  justify-content: space-between;
  padding: 3px 0;
  gap: 8px;
  flex-wrap: wrap;
}
.appr-info .row span:last-child { font-weight: 600; margin-left: auto; }
.appr-info .avail { color: var(--success); }
.appr-info .after  { color: var(--warning); }
.appr-warning {
  background: rgba(239,68,68,.1);
  border: 1px solid rgba(239,68,68,.25);
  color: var(--danger);
  border-radius: 8px;
  padding: 10px clamp(10px, 3vw, 14px);
  font-size: clamp(.72rem, 2.3vw, .78rem);
  margin-bottom: 18px;
  text-align: left;
  line-height: 1.5;
}
.appr-actions {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: clamp(8px, 2.5vw, 12px);
}
@media (max-width: 320px) {
  .appr-actions { grid-template-columns: 1fr; }
}
.btn-reject, .btn-approve {
  padding: clamp(12px, 3.5vw, 14px) 8px;
  border-radius: 12px;
  font-family: inherit;
  font-size: clamp(.9rem, 3vw, 1rem);
  font-weight: 700;
  cursor: pointer;
  transition: all .2s;
  min-height: 48px;
  touch-action: manipulation;
  -webkit-tap-highlight-color: transparent;
  width: 100%;
  box-sizing: border-box;
}
.btn-reject {
  background: var(--surface2);
  color: var(--danger);
  border: 2px solid var(--danger);
}
.btn-reject:hover, .btn-reject:active { background: var(--danger); color: #fff; }
.btn-approve {
  background: var(--success);
  color: #fff;
  border: none;
}
.btn-approve:hover, .btn-approve:active { background: #059669; }
.appr-timer {
  font-size: clamp(.68rem, 2.2vw, .75rem);
  color: var(--muted);
  margin-top: 12px;
}

/* ═══════════════════════════════════════════════
   ALERT TOASTS
═══════════════════════════════════════════════ */
@keyframes slideUp {
  from { opacity: 0; transform: translateY(10px); }
  to   { opacity: 1; transform: translateY(0); }
}
.alert {
  padding: 12px 18px;
  border-radius: var(--radius-sm);
  font-size: .875rem;
  font-weight: 500;
}
.alert-success {
  background: rgba(16,185,129,.12);
  border: 1px solid rgba(16,185,129,.3);
  color: var(--success);
}
.alert-error {
  background: rgba(239,68,68,.1);
  border: 1px solid rgba(239,68,68,.25);
  color: var(--danger);
}

/* ═══════════════════════════════════════════════
   RESPONSIVE — TABLET  ≤ 1024px
═══════════════════════════════════════════════ */
@media (max-width: 1024px) {
  :root { --sidebar-w: 220px; }
  .main { padding: 20px 18px; }
}

/* ═══════════════════════════════════════════════
   RESPONSIVE — MOBILE  ≤ 768px
   Sidebar becomes an off-canvas drawer.
═══════════════════════════════════════════════ */
@media (max-width: 768px) {
  /* Show hamburger */
  .hamburger { display: grid; }

  /* Sidebar off-screen by default */
  .sidebar {
    transform: translateX(-100%);
    box-shadow: 4px 0 24px rgba(0,0,0,.18);
  }
  .sidebar.open { transform: translateX(0); }

  /* Overlay visible when sidebar open */
  .sidebar-overlay.open { display: block; }

  /* Main fills full width */
  .main {
    margin-left: 0;
    padding: 72px 14px 24px; /* top clearance for hamburger */
  }

  /* 3-col → 1-col on small screens, 2-col on medium */
  .cards-3 { grid-template-columns: repeat(2, 1fr); }

  /* Table min-width handled by scroll */
  table { min-width: 480px; }

  /* Smaller page title gap */
  .page-header { margin-bottom: 16px; }
}

/* ═══════════════════════════════════════════════
   RESPONSIVE — SMALL MOBILE  ≤ 480px
═══════════════════════════════════════════════ */
@media (max-width: 480px) {
  .cards-3 { grid-template-columns: 1fr; }
  .main { padding: 68px 12px 20px; }
  .stat-value { font-size: 1.25rem; }
  .page-title { font-size: 1.15rem; }
  .table-top { padding: 12px 14px; }
  th, td { padding: 10px 12px; }
}

/* ═══════════════════════════════════════════════
   RESPONSIVE — EXTRA SMALL  ≤ 360px
═══════════════════════════════════════════════ */
@media (max-width: 360px) {
  .main { padding: 64px 10px 16px; }
  .card { padding: 12px; }
  .cards { gap: 10px; }
  .stat-value { font-size: 1.1rem; }
}
</style>
</head>
<body>
<?php
$page='dashboard'; $name=$_SESSION['user_name']??'Customer'; $initial=strtoupper(substr($name,0,1));
?>
<button class="hamburger" onclick="toggleSidebar()">☰</button>
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo"><div class="icon">💳</div><div><span>CreditLink</span><small>Customer</small></div></div>
  <nav>
    <div class="nav-label">My Account</div>
    <a href="dashboard.php"    class="nav-link active"><span class="ico">⬛</span><span>Dashboard</span></a>
    <a href="transactions.php" class="nav-link"><span class="ico">📋</span><span>Transactions</span></a>
    <a href="qr.php"           class="nav-link"><span class="ico">🔲</span><span>My QR Code</span></a>
  </nav>
  <div class="sidebar-footer">
    <div class="user-badge"><div class="avatar"><?= $initial ?></div><div class="info"><strong><?= htmlspecialchars($name) ?></strong><small>Customer</small></div></div>
    <button class="btn-logout" onclick="window.location='../logout.php'">⇐ Logout</button>
  </div>
</aside>

<main class="main">
  <div class="page-header">
    <div class="page-title">Dashboard <small>Welcome, <?= htmlspecialchars($customer['name']) ?> · <?= htmlspecialchars($customer['customer_code']) ?></small></div>
    <a href="qr.php" class="btn btn-ghost">🔲 My QR</a>
  </div>

  <div class="cards cards-3">
    <div class="card stat-card">
      <div class="stat-icon blue">💳</div>
      <div class="stat-value">Rs.<?= number_format($customer['credit_limit'],0) ?></div>
      <div class="stat-label">Credit Limit</div>
      <div class="glow glow-blue"></div>
    </div>
    <div class="card stat-card">
      <div class="stat-icon green">✅</div>
      <div class="stat-value">Rs.<?= number_format($customer['available'],0) ?></div>
      <div class="stat-label">Available Credit</div>
      <div class="glow glow-green"></div>
    </div>
    <div class="card stat-card">
      <div class="stat-icon orange">⚠</div>
      <div class="stat-value">Rs.<?= number_format($pending_dues,0) ?></div>
      <div class="stat-label">Amount Due</div>
      <div class="glow glow-orange"></div>
    </div>
  </div>

  <!-- Credit Bar -->
  <div class="card credit-section">
    <div class="credit-bar-labels">
      <span>Used: Rs. <?= number_format($customer['used_credit'],2) ?></span>
      <span><?= round($pct,1) ?>% of limit</span>
      <span>Limit: Rs. <?= number_format($customer['credit_limit'],2) ?></span>
    </div>
    <div class="credit-bar-bg">
      <div class="credit-bar-fill" style="width:<?= $pct ?>%;background:<?= $pct>80?'var(--danger)':($pct>50?'var(--warning)':'var(--success)') ?>"></div>
    </div>
    <div style="font-size:.75rem;color:var(--muted);margin-top:8px">Interest rate: <?= $customer['interest_rate'] ?>% per cycle</div>
  </div>

  <!-- Recent Transactions -->
  <div class="table-wrap">
    <div class="table-top"><h3>Recent Transactions</h3><a href="transactions.php" class="btn btn-ghost btn-sm">View All</a></div>
    <div class="table-scroll">
    <table>
      <thead><tr><th>Reference</th><th>Shop</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
      <tbody>
        <?php foreach($recent as $t): ?>
        <tr>
          <td class="mono"><?= htmlspecialchars($t['txn_reference']) ?></td>
          <td><?= htmlspecialchars($t['shop_name']) ?></td>
          <td>Rs. <?= number_format($t['amount'],2) ?></td>
          <td><span class="badge badge-<?= $t['status'] ?>"><?= ucfirst($t['status']) ?></span></td>
          <td><?= date('d M Y, H:i',strtotime($t['created_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if(!$recent): ?><tr><td colspan="5" style="text-align:center;color:var(--muted);padding:24px">No transactions yet</td></tr><?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
</main>

<!-- Floating notification bell -->
<div class="notif-badge" id="notifBell" onclick="openApproval()" title="Purchase request waiting!">🔔</div>

<!-- ═══ APPROVAL POPUP ═══ -->
<div class="approval-overlay" id="approvalOverlay">
  <div class="approval-box">
    <div class="appr-pulse">🔔</div>
    <div class="appr-tag" id="appr-shop">🏪 Shop Name</div>
    <div class="appr-label">Wants to charge you</div>
    <div class="appr-amount" id="appr-amount">Rs. 0</div>
    <div class="appr-desc" id="appr-desc"></div>

    <div class="appr-info">
      <div class="row"><span>Your Available Credit</span><span class="avail">Rs. <?= number_format($customer['available'],2) ?></span></div>
      <div class="row"><span>Purchase Amount</span><span id="appr-info-amt">Rs. 0</span></div>
      <div class="row"><span>Remaining After</span><span class="after" id="appr-after">Rs. 0</span></div>
    </div>

    <div class="appr-warning">
      ⚠ <strong>Important:</strong> Approving this will deduct from your credit limit. You will need to repay this amount plus <?= $customer['interest_rate'] ?>% interest to the admin.
    </div>

    <div class="appr-actions">
      <button class="btn-reject" onclick="respond('reject')">✕ Reject</button>
      <button class="btn-approve" onclick="respond('approve')">✓ Approve</button>
    </div>
    <div class="appr-timer" id="apprTimer"></div>
  </div>
</div>

<script>
let pendingRequests = [];
let currentRequest  = null;
const base = window.location.pathname.split('/customer/')[0];
const availableCredit = <?= floatval($customer['available']) ?>;

function toggleSidebar(){ document.getElementById('sidebar').classList.toggle('open'); document.getElementById('sidebarOverlay').classList.toggle('open'); }

/* ── POLL FOR PENDING APPROVALS every 3 seconds ── */
async function checkPending(){
  try{
    const fd=new FormData(); fd.append('action','get_pending');
    const data=await(await fetch(base+'/php/pending_approval.php',{method:'POST',body:fd})).json();
    if(!data.success) return;
    pendingRequests=data.pending;
    if(pendingRequests.length>0){
      document.getElementById('notifBell').classList.add('show');
      // Auto-open if not already open
      if(!document.getElementById('approvalOverlay').classList.contains('open')){
        openApproval();
      }
    } else {
      document.getElementById('notifBell').classList.remove('show');
    }
  } catch(e){}
}

function openApproval(){
  if(pendingRequests.length===0) return;
  currentRequest=pendingRequests[0];
  const amt=parseFloat(currentRequest.amount);
  const after=availableCredit-amt;

  document.getElementById('appr-shop').textContent    = '🏪 '+currentRequest.shop_name;
  document.getElementById('appr-amount').textContent  = 'Rs. '+fmt(amt);
  document.getElementById('appr-desc').textContent    = currentRequest.description || '';
  document.getElementById('appr-info-amt').textContent= 'Rs. '+fmt(amt);
  document.getElementById('appr-after').textContent   = 'Rs. '+fmt(after);
  document.getElementById('approvalOverlay').classList.add('open');

  // Show how old the request is
  const age=Math.floor((Date.now()-new Date(currentRequest.created_at+'Z').getTime())/1000);
  document.getElementById('apprTimer').textContent='Request received '+age+'s ago';
}

async function respond(action){
  if(!currentRequest) return;
  const fd=new FormData();
  fd.append('action',action);
  fd.append('token',currentRequest.token);
  try{
    const data=await(await fetch(base+'/php/pending_approval.php',{method:'POST',body:fd})).json();
    document.getElementById('approvalOverlay').classList.remove('open');
    if(data.success){
      if(action==='approve'){
        showToast('✅ Purchase approved! Rs.'+fmt(currentRequest.amount)+' charged.','success');
      } else {
        showToast('❌ Purchase rejected.','error');
      }
      setTimeout(()=>location.reload(),1500);
    } else {
      showToast(data.message,'error');
    }
  } catch(e){ showToast('Error: '+e.message,'error'); }
  currentRequest=null;
}

function showToast(msg,type){
  const t=document.createElement('div');
  t.className='alert alert-'+(type==='success'?'success':'error');
  t.style.cssText='position:fixed;top:20px;right:20px;z-index:9999;min-width:280px;animation:slideUp .3s ease';
  t.textContent=msg;
  document.body.appendChild(t);
  setTimeout(()=>t.remove(),3000);
}

function fmt(n){ return parseFloat(n).toLocaleString('en-LK',{minimumFractionDigits:2,maximumFractionDigits:2}); }

// Start polling immediately and every 3 seconds
checkPending();
setInterval(checkPending,3000);
</script>
</body>
</html>