<?php
session_start();
if (($_SESSION['user_role'] ?? '') !== 'customer') { header('Location: ../index.php'); exit; }
require_once __DIR__ . '/../php/db.php';

$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$customer = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My QR Code – CreditLink</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<style>
:root {
  --bg:     #0a0a0f;
  --surface:#12121a;
  --border: #1e1e2e;
  --accent: #6c63ff;
  --text:   #e8e8f0;
  --muted:  #6b6b80;
  --success:#43e97b;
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
  gap: 20px;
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

.nav-links { display: flex; gap: 20px; align-items: center; }
nav a {
  color: var(--muted);
  text-decoration: none;
  font-size: clamp(12px, 3.2vw, 14px);
  font-weight: 500;
  white-space: nowrap;
}
nav a:hover, nav a.active { color: var(--accent); }

@media (max-width: 360px) {
  .nav-links { display: none; }   /* hides links on smallest phones */
}

/* ── Container ── */
.container {
  max-width: 480px;
  margin: clamp(32px, 8vw, 60px) auto;
  padding: 0 clamp(16px, 5vw, 20px);
  text-align: center;
}

h1 {
  font-family: 'Syne', system-ui, sans-serif;
  font-size: clamp(20px, 5.5vw, 26px);
  font-weight: 800;
  margin-bottom: 8px;
}
.subtitle {
  color: var(--muted);
  font-size: clamp(12px, 3.2vw, 14px);
  margin-bottom: clamp(24px, 6vw, 36px);
  line-height: 1.5;
}

/* ── QR Card ── */
.qr-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: clamp(14px, 4vw, 20px);
  padding: clamp(20px, 6vw, 36px);
}

.qr-card img {
  border-radius: 12px;
  border: 3px solid var(--accent);
  width: clamp(160px, 55vw, 250px);   /* scales with screen */
  height: clamp(160px, 55vw, 250px);
  display: block;
  margin: 0 auto;
}
.no-qr {
  width: clamp(160px, 55vw, 250px);
  height: clamp(160px, 55vw, 250px);
  background: var(--border);
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto;
  color: var(--muted);
  font-size: clamp(11px, 3vw, 13px);
}

.code {
  font-family: 'Syne', system-ui, sans-serif;
  font-size: clamp(16px, 5vw, 20px);
  font-weight: 800;
  color: var(--accent);
  margin-top: 18px;
  letter-spacing: 2px;
  word-break: break-all;   /* long codes don't overflow */
}
.name {
  color: var(--muted);
  font-size: clamp(12px, 3.2vw, 14px);
  margin-top: 6px;
}

/* ── Credit info ── */
.credit-info {
  margin-top: 20px;
  background: var(--bg);
  border-radius: 10px;
  padding: clamp(10px, 3vw, 14px);
  font-size: clamp(11px, 3vw, 13px);
}
.credit-info .row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 5px 0;
  gap: 8px;
  flex-wrap: wrap;
  color: var(--muted);
}
.credit-info .row .val {
  font-weight: 600;
  color: var(--text);
  margin-left: auto;
}

/* ── Download button ── */
.download-btn {
  display: inline-flex;
  align-items: center;
  margin-top: 20px;
  padding: clamp(10px, 3vw, 11px) clamp(20px, 6vw, 24px);
  background: var(--accent);
  color: #fff;
  border-radius: 10px;
  text-decoration: none;
  font-weight: 600;
  font-size: clamp(13px, 3.5vw, 14px);
  min-height: 44px;              /* touch target */
  touch-action: manipulation;
  -webkit-tap-highlight-color: transparent;
  transition: opacity .2s;
}
.download-btn:hover { opacity: .85; }

/* ── Tip box ── */
.tip {
  background: rgba(108,99,255,.1);
  border: 1px solid rgba(108,99,255,.2);
  border-radius: 10px;
  padding: clamp(10px, 3.5vw, 14px);
  font-size: clamp(11px, 3vw, 13px);
  color: var(--muted);
  margin-top: 20px;
  line-height: 1.6;
  text-align: left;
}
</style>
</head>
<body>
<nav>
  <div class="logo">Credit<span>Link</span></div>
  <a href="dashboard.php">Dashboard</a>
  <a href="transactions.php">Transactions</a>
  <a href="qr.php" class="active">My QR</a>
  <a href="../logout.php" style="color:#ff6584;margin-left:auto">Logout</a>
</nav>

<div class="container">
  <h1>Your QR Code</h1>
  <p class="subtitle">Show this at the shop counter to use your credit</p>

  <div class="qr-card">
    <?php if ($customer['qr_code_path']): ?>
      <img src="../<?= htmlspecialchars($customer['qr_code_path']) ?>" alt="QR Code" id="qrImg">
    <?php else: ?>
      <div class="no-qr">QR not generated yet.<br>Contact admin.</div>
    <?php endif; ?>

    <div class="code"><?= htmlspecialchars($customer['customer_code']) ?></div>
    <div class="name"><?= htmlspecialchars($customer['name']) ?></div>

    <div class="credit-info">
      <div class="row"><span>Credit Limit</span><span class="val">Rs. <?= number_format($customer['credit_limit'],2) ?></span></div>
      <div class="row"><span>Used</span><span class="val" style="color:#ff6584">Rs. <?= number_format($customer['used_credit'],2) ?></span></div>
      <div class="row"><span>Available</span><span class="val" style="color:var(--success)">Rs. <?= number_format($customer['credit_limit'] - $customer['used_credit'],2) ?></span></div>
    </div>

    <?php if ($customer['qr_code_path']): ?>
    <a href="../<?= htmlspecialchars($customer['qr_code_path']) ?>" download="<?= $customer['customer_code'] ?>-QR.png" class="download-btn">⬇ Download QR</a>
    <?php endif; ?>

    <div class="tip">📱 Show this QR to the shop cashier. They will scan it, see your available credit, and enter the purchase amount.</div>
  </div>
</div>
</body>
</html>