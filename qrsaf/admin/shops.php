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

$shops = $pdo->query("SELECT * FROM shops ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Shops – CreditLink Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<style>
  :root{--bg:#0a0a0f;--surface:#12121a;--border:#1e1e2e;--accent:#6c63ff;--accent2:#ff6584;--text:#e8e8f0;--muted:#6b6b80;--success:#43e97b;}
  *{box-sizing:border-box;margin:0;padding:0;}
  body{background:var(--bg);color:var(--text);font-family:'DM Sans',sans-serif;display:flex;min-height:100vh;}
  .sidebar{width:220px;background:var(--surface);border-right:1px solid var(--border);padding:28px 0;display:flex;flex-direction:column;flex-shrink:0;}
  .sidebar .logo{font-family:'Syne',sans-serif;font-size:20px;font-weight:800;padding:0 24px 28px;} .sidebar .logo span{color:var(--accent);}
  .sidebar a{display:flex;align-items:center;gap:10px;padding:11px 24px;color:var(--muted);text-decoration:none;font-size:14px;font-weight:500;transition:all .15s;}
  .sidebar a:hover,.sidebar a.active{color:var(--text);background:rgba(108,99,255,.12);border-left:3px solid var(--accent);}
  .sidebar .spacer{flex:1;} .sidebar .logout{color:var(--accent2);}
  .main{flex:1;padding:36px;}
  .top-bar{display:flex;align-items:center;justify-content:space-between;margin-bottom:28px;}
  .page-title{font-family:'Syne',sans-serif;font-size:26px;font-weight:800;}
  .btn{padding:10px 20px;border-radius:10px;font-size:14px;font-weight:600;cursor:pointer;border:none;font-family:'DM Sans',sans-serif;}
  .btn-primary{background:var(--accent);color:#fff;}
  .table-wrap{background:var(--surface);border:1px solid var(--border);border-radius:14px;overflow:auto;}
  table{width:100%;border-collapse:collapse;}
  th{text-align:left;padding:14px 18px;font-size:11px;text-transform:uppercase;letter-spacing:.5px;color:var(--muted);border-bottom:1px solid var(--border);}
  td{padding:13px 18px;font-size:14px;border-bottom:1px solid var(--border);}
  tr:last-child td{border-bottom:none;}
  .badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600;}
  .badge.active{background:rgba(67,233,123,.15);color:var(--success);} .badge.inactive{background:rgba(255,101,132,.15);color:var(--accent2);}
  .modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.7);display:none;align-items:center;justify-content:center;z-index:100;}
  .modal-overlay.open{display:flex;}
  .modal{background:var(--surface);border:1px solid var(--border);border-radius:18px;padding:36px;width:480px;}
  .modal h2{font-family:'Syne',sans-serif;font-size:20px;font-weight:800;margin-bottom:24px;}
  .form-group{margin-bottom:16px;}
  label{display:block;font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:7px;}
  input{width:100%;background:var(--bg);border:1px solid var(--border);border-radius:9px;padding:11px 14px;color:var(--text);font-family:'DM Sans',sans-serif;font-size:14px;outline:none;}
  input:focus{border-color:var(--accent);}
  .form-row{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
  .modal-actions{display:flex;gap:10px;margin-top:20px;}
  .btn-cancel{background:var(--border);color:var(--muted);}
</style>
</head>
<body>
<nav class="sidebar">
  <div class="logo">Credit<span>Link</span></div>
  <a href="dashboard.php">⬛ Dashboard</a>
  <a href="customers.php">👤 Customers</a>
  <a href="shops.php" class="active">🏪 Shops</a>
  <a href="payments.php">💳 Payments</a>
  <div class="spacer"></div>
  <a href="../logout.php" class="logout">⇐ Logout</a>
</nav>

<main class="main">
  <div class="top-bar">
    <div class="page-title">Shops</div>
    <button class="btn btn-primary" onclick="document.getElementById('addModal').classList.add('open')">+ Add Shop</button>
  </div>

  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>Code</th><th>Shop Name</th><th>Owner</th><th>Phone</th><th>Email</th><th>Status</th><th>Registered</th></tr>
      </thead>
      <tbody>
        <?php foreach ($shops as $s): ?>
        <tr>
          <td style="font-family:'Syne',sans-serif;font-weight:700;color:var(--accent)"><?= htmlspecialchars($s['shop_code']) ?></td>
          <td><?= htmlspecialchars($s['name']) ?></td>
          <td><?= htmlspecialchars($s['owner_name']) ?></td>
          <td><?= htmlspecialchars($s['phone']) ?></td>
          <td><?= htmlspecialchars($s['email']) ?></td>
          <td><span class="badge <?= $s['is_active'] ? 'active' : 'inactive' ?>"><?= $s['is_active'] ? 'Active' : 'Inactive' ?></span></td>
          <td><?= date('d M Y', strtotime($s['created_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$shops): ?>
        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:30px">No shops registered yet</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</main>

<div class="modal-overlay" id="addModal">
  <div class="modal">
    <h2>Register Shop</h2>
    <div class="form-group"><label>Shop Name</label><input type="text" id="f_name" placeholder="Perera Supermarket"></div>
    <div class="form-group"><label>Owner Name</label><input type="text" id="f_owner" placeholder="Kamal Perera"></div>
    <div class="form-row">
      <div class="form-group"><label>Phone</label><input type="tel" id="f_phone" placeholder="07X XXX XXXX"></div>
      <div class="form-group"><label>Email</label><input type="email" id="f_email" placeholder="shop@example.com"></div>
    </div>
    <div class="form-group"><label>Address</label><input type="text" id="f_address" placeholder="Shop address"></div>
    <div class="form-group"><label>Initial Password</label><input type="password" id="f_pass" placeholder="Shop login password"></div>
    <div class="modal-actions">
      <button class="btn btn-primary" onclick="registerShop()">Register Shop</button>
      <button class="btn btn-cancel" onclick="document.getElementById('addModal').classList.remove('open')">Cancel</button>
    </div>
  </div>
</div>

<script>
async function registerShop() {
  const fd = new FormData();
  fd.append('name',       document.getElementById('f_name').value);
  fd.append('owner_name', document.getElementById('f_owner').value);
  fd.append('phone',      document.getElementById('f_phone').value);
  fd.append('email',      document.getElementById('f_email').value);
  fd.append('address',    document.getElementById('f_address').value);
  fd.append('password',   document.getElementById('f_pass').value);

  const res  = await fetch('../php/register_shop.php', {method:'POST', body:fd});
  const data = await res.json();
  alert(data.message);
  if (data.success) location.reload();
}
</script>
</body>
</html>