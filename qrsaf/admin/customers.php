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

$customers = $pdo->query("
    SELECT *, (credit_limit - used_credit) AS available_credit FROM customers ORDER BY created_at DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Customers – CreditLink Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<style>
  :root{--bg:#0a0a0f;--surface:#12121a;--border:#1e1e2e;--accent:#6c63ff;--accent2:#ff6584;--text:#e8e8f0;--muted:#6b6b80;--success:#43e97b;--warning:#ffd166;}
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
  .btn-sm{padding:5px 10px;font-size:11px;border-radius:6px;}
  .table-wrap{background:var(--surface);border:1px solid var(--border);border-radius:14px;overflow:auto;}
  table{width:100%;border-collapse:collapse;}
  th{text-align:left;padding:14px 18px;font-size:11px;text-transform:uppercase;letter-spacing:.5px;color:var(--muted);border-bottom:1px solid var(--border);}
  td{padding:13px 18px;font-size:14px;border-bottom:1px solid var(--border);}
  tr:last-child td{border-bottom:none;}
  .badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600;}
  .badge.active{background:rgba(67,233,123,.15);color:var(--success);}
  .badge.inactive{background:rgba(255,101,132,.15);color:var(--accent2);}
  /* Modal */
  .modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.7);display:none;align-items:center;justify-content:center;z-index:100;}
  .modal-overlay.open{display:flex;}
  .modal{background:var(--surface);border:1px solid var(--border);border-radius:18px;padding:36px;width:480px;max-height:90vh;overflow-y:auto;}
  .modal h2{font-family:'Syne',sans-serif;font-size:20px;font-weight:800;margin-bottom:24px;}
  .form-group{margin-bottom:16px;}
  label{display:block;font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:7px;}
  input,select{width:100%;background:var(--bg);border:1px solid var(--border);border-radius:9px;padding:11px 14px;color:var(--text);font-family:'DM Sans',sans-serif;font-size:14px;outline:none;}
  input:focus{border-color:var(--accent);}
  .form-row{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
  .modal-actions{display:flex;gap:10px;margin-top:20px;}
  .btn-cancel{background:var(--border);color:var(--muted);}
  .qr-img{display:block;margin:20px auto 0;border-radius:10px;border:1px solid var(--border);}
  .success-box{background:rgba(67,233,123,.1);border:1px solid rgba(67,233,123,.3);color:var(--success);border-radius:10px;padding:14px;margin-top:16px;display:none;}
</style>
</head>
<body>
<nav class="sidebar">
  <div class="logo">Credit<span>Link</span></div>
  <a href="dashboard.php">⬛ Dashboard</a>
  <a href="customers.php" class="active">👤 Customers</a>
  <a href="shops.php">🏪 Shops</a>
  <a href="payments.php">💳 Payments</a>
  <div class="spacer"></div>
  <a href="../logout.php" class="logout">⇐ Logout</a>
</nav>

<main class="main">
  <div class="top-bar">
    <div class="page-title">Customers</div>
    <button class="btn btn-primary" onclick="document.getElementById('addModal').classList.add('open')">+ Add Customer</button>
  </div>

  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Code</th><th>Name</th><th>Phone</th><th>Credit Limit</th><th>Used</th><th>Available</th><th>Interest</th><th>Status</th><th>QR</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($customers as $c): ?>
        <tr>
          <td style="font-family:'Syne',sans-serif;font-weight:700;color:var(--accent)"><?= htmlspecialchars($c['customer_code']) ?></td>
          <td><?= htmlspecialchars($c['name']) ?></td>
          <td><?= htmlspecialchars($c['phone']) ?></td>
          <td>Rs. <?= number_format($c['credit_limit'], 2) ?></td>
          <td>Rs. <?= number_format($c['used_credit'], 2) ?></td>
          <td style="color:var(--success)">Rs. <?= number_format($c['available_credit'], 2) ?></td>
          <td><?= $c['interest_rate'] ?>%</td>
          <td><span class="badge <?= $c['is_active'] ? 'active' : 'inactive' ?>"><?= $c['is_active'] ? 'Active' : 'Inactive' ?></span></td>
          <td>
            <?php if ($c['qr_code_path']): ?>
              <button class="btn btn-primary btn-sm" onclick="showQR('<?= htmlspecialchars('../'.$c['qr_code_path']) ?>', '<?= htmlspecialchars($c['name']) ?>')">View QR</button>
            <?php else: ?><span style="color:var(--muted)">N/A</span><?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$customers): ?>
        <tr><td colspan="9" style="text-align:center;color:var(--muted);padding:30px">No customers registered yet</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</main>

<!-- Add Customer Modal -->
<div class="modal-overlay" id="addModal">
  <div class="modal">
    <h2>Register Customer</h2>
    <div class="form-group"><label>Full Name</label><input type="text" id="f_name" placeholder="John Perera"></div>
    <div class="form-row">
      <div class="form-group"><label>Phone</label><input type="tel" id="f_phone" placeholder="07X XXX XXXX"></div>
      <div class="form-group"><label>Email (optional)</label><input type="email" id="f_email" placeholder="john@example.com"></div>
    </div>
    <div class="form-group"><label>Address</label><input type="text" id="f_address" placeholder="No 12, Main St, Kandy"></div>
    <div class="form-row">
      <div class="form-group"><label>Credit Limit (Rs.)</label><input type="number" id="f_limit" placeholder="25000"></div>
      <div class="form-group"><label>Interest Rate (%)</label><input type="number" id="f_interest" value="2" step="0.1"></div>
    </div>
    <div class="form-group"><label>Initial Password</label><input type="password" id="f_pass" placeholder="Give them a password"></div>
    <div class="success-box" id="successBox"></div>
    <div class="modal-actions">
      <button class="btn btn-primary" onclick="registerCustomer()">Register & Generate QR</button>
      <button class="btn btn-cancel" onclick="document.getElementById('addModal').classList.remove('open')">Cancel</button>
    </div>
  </div>
</div>

<!-- QR Viewer Modal -->
<div class="modal-overlay" id="qrModal">
  <div class="modal" style="text-align:center;width:320px">
    <h2 id="qrName">QR Code</h2>
    <img id="qrImage" class="qr-img" width="250" height="250" src="" alt="QR Code">
    <div class="modal-actions" style="justify-content:center;margin-top:20px">
      <button class="btn btn-cancel" onclick="document.getElementById('qrModal').classList.remove('open')">Close</button>
    </div>
  </div>
</div>

<script>
function showQR(path, name) {
  document.getElementById('qrName').textContent = name + ' – QR Code';
  document.getElementById('qrImage').src = path;
  document.getElementById('qrModal').classList.add('open');
}

async function registerCustomer() {
  const fd = new FormData();
  fd.append('name',          document.getElementById('f_name').value);
  fd.append('phone',         document.getElementById('f_phone').value);
  fd.append('email',         document.getElementById('f_email').value);
  fd.append('address',       document.getElementById('f_address').value);
  fd.append('credit_limit',  document.getElementById('f_limit').value);
  fd.append('interest_rate', document.getElementById('f_interest').value);
  fd.append('password',      document.getElementById('f_pass').value);

  const res  = await fetch('../php/register_customer.php', {method:'POST',body:fd});
  const data = await res.json();

  if (data.success) {
    const box = document.getElementById('successBox');
    box.textContent = `✓ ${data.message} — Code: ${data.customer_code}`;
    box.style.display = 'block';
    setTimeout(() => location.reload(), 2000);
  } else {
    alert(data.message);
  }
}
</script>
</body>
</html>