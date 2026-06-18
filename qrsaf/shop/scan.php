<?php
session_set_cookie_params(['lifetime'=>86400,'path'=>'/','secure'=>false,'httponly'=>true,'samesite'=>'Lax']);
session_start();
if (($_SESSION['user_role'] ?? '') !== 'shop') { header('Location: ../index.php'); exit; }
require_once __DIR__ . '/../php/db.php';
$stmt = $pdo->prepare("SELECT name FROM shops WHERE id=?");
$stmt->execute([$_SESSION['user_id']]);
$shop_name = $stmt->fetch()['name'] ?? 'Shop';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Scan QR – CreditLink</title>
<link rel="stylesheet" href="../css/style.css">
<!-- html5-qrcode: most reliable QR scanner library -->
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<style>
.steps{display:flex;align-items:center;margin-bottom:24px;}
.step{display:flex;align-items:center;gap:6px;font-size:.75rem;color:var(--muted);font-weight:500;}
.step.active{color:var(--accent);}
.step.done{color:var(--success);}
.step-num{width:24px;height:24px;border-radius:50%;background:var(--surface2);border:2px solid var(--border);display:grid;place-items:center;font-size:.7rem;font-weight:700;flex-shrink:0;}
.step.active .step-num{background:var(--accent);border-color:var(--accent);color:#fff;}
.step.done .step-num{background:var(--success);border-color:var(--success);color:#fff;}
.step-line{flex:1;height:2px;background:var(--border);margin:0 4px;}
.step-line.done{background:var(--success);}

/* QR scanner container */
#qr-reader{
  border-radius:16px;
  overflow:hidden;
  background:#000;
  margin-bottom:12px;
}
/* Style the html5-qrcode default UI */
#qr-reader video { border-radius:16px; }
#qr-reader img   { display:none; }   /* hide logo */
#qr-reader__scan_region { border-radius:16px; }
#qr-reader__dashboard_section_csr button {
  background: var(--accent) !important;
  color: #fff !important;
  border: none !important;
  border-radius: 8px !important;
  padding: 10px 20px !important;
  font-family: inherit !important;
  font-size: .9rem !important;
  font-weight: 600 !important;
  cursor: pointer !important;
  width: 100% !important;
  margin-top: 8px !important;
}
#qr-reader__dashboard_section_csr span { display:none !important; } /* hide "Or" */
#qr-reader__camera_selection {
  background: var(--surface2) !important;
  border: 1px solid var(--border) !important;
  border-radius: 8px !important;
  color: var(--text) !important;
  padding: 8px 12px !important;
  width: 100% !important;
  margin-bottom: 8px !important;
  font-family: inherit !important;
}
#qr-reader__status_span {
  color: var(--muted) !important;
  font-size: .8rem !important;
  font-family: inherit !important;
}
#qr-reader__dashboard { padding: 12px 0 0 !important; }
#qr-reader__filescan_input { display:none !important; }
#qr-reader__dashboard_section_fsr { display:none !important; }

.status-bar{background:var(--surface2);border:1px solid var(--border);border-radius:8px;padding:10px 14px;font-size:.82rem;color:var(--muted);margin-bottom:12px;text-align:center;}
.status-bar.ok{border-color:var(--success);color:var(--success);background:rgba(16,185,129,.08);}
.status-bar.err{border-color:var(--danger);color:var(--danger);background:rgba(239,68,68,.08);}

.customer-found{background:var(--surface2);border:1px solid var(--border);border-radius:var(--radius);padding:16px;margin-bottom:16px;}
.cf-name{font-size:1.05rem;font-weight:700;margin-bottom:2px;}
.cf-code{font-size:.75rem;color:var(--muted);font-family:'JetBrains Mono',monospace;margin-bottom:12px;}
.credit-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;}
.credit-cell{background:var(--surface);border-radius:8px;padding:10px;text-align:center;}
.credit-cell .cc-label{font-size:.62rem;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:4px;}
.credit-cell .cc-val{font-size:.95rem;font-weight:700;}

.waiting-box{text-align:center;padding:36px 20px;}
.waiting-spinner{width:64px;height:64px;border:4px solid var(--border);border-top-color:var(--accent);border-radius:50%;animation:spin 1s linear infinite;margin:0 auto 20px;}
@keyframes spin{to{transform:rotate(360deg)}}
.waiting-amount{font-size:2rem;font-weight:700;color:var(--accent);margin:12px 0;}

.success-box{text-align:center;padding:36px 20px;}
.success-icon{font-size:3.5rem;margin-bottom:14px;}
.success-ref{font-family:'JetBrains Mono',monospace;font-size:.8rem;color:var(--accent);background:var(--surface2);border-radius:6px;padding:6px 12px;display:inline-block;margin:10px 0;}
</style>
</head>
<body>
<?php
$name=$_SESSION['user_name']??'Shop';
$initial=strtoupper(substr($name,0,1));
?>
<button class="hamburger" onclick="toggleSidebar()">☰</button>
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo"><div class="icon">💳</div><div><span>CreditLink</span><small>Shop Panel</small></div></div>
  <nav>
    <div class="nav-label">Menu</div>
    <a href="dashboard.php" class="nav-link"><span class="ico">⬛</span><span>Dashboard</span></a>
    <a href="scan.php"      class="nav-link active"><span class="ico">📷</span><span>Scan QR</span></a>
    <a href="transactions.php" class="nav-link"><span class="ico">📋</span><span>Transactions</span></a>
  </nav>
  <div class="sidebar-footer">
    <div class="user-badge"><div class="avatar"><?= $initial ?></div><div class="info"><strong><?= htmlspecialchars($name) ?></strong><small>Shop</small></div></div>
    <button class="btn-logout" onclick="window.location='../logout.php'">⇐ Logout</button>
  </div>
</aside>

<main class="main">
  <div class="page-header">
    <div class="page-title">Scan Customer QR <small>Customer confirms on their phone</small></div>
  </div>

  <!-- Steps indicator -->
  <div class="steps">
    <div class="step active" id="step1"><div class="step-num">1</div><span>Scan QR</span></div>
    <div class="step-line" id="line1"></div>
    <div class="step" id="step2"><div class="step-num">2</div><span>Enter Amount</span></div>
    <div class="step-line" id="line2"></div>
    <div class="step" id="step3"><div class="step-num">3</div><span>Customer Confirms</span></div>
    <div class="step-line" id="line3"></div>
    <div class="step" id="step4"><div class="step-num">4</div><span>Done</span></div>
  </div>

  <!-- ── SECTION 1: Scan ── -->
  <div id="section-scan">
    <div class="status-bar" id="statusBar">Click "Start Scanning" below to open the camera</div>

    <!-- html5-qrcode renders inside this div -->
    <div id="qr-reader"></div>

    <!-- Manual fallback -->
    <div style="display:flex;align-items:center;gap:10px;margin:14px 0;color:var(--muted);font-size:.8rem;">
      <div style="flex:1;height:1px;background:var(--border)"></div>or enter code manually<div style="flex:1;height:1px;background:var(--border)"></div>
    </div>
    <div style="display:flex;gap:8px">
      <input type="text" id="manualInput" placeholder="e.g. CUST-0001" onkeydown="if(event.key==='Enter')lookupManual()">
      <button class="btn btn-ghost" onclick="lookupManual()">Search</button>
    </div>
  </div>

  <!-- ── SECTION 2: Enter Amount ── -->
  <div id="section-amount" style="display:none">
    <div class="customer-found">
      <div class="cf-name" id="cf-name"></div>
      <div class="cf-code" id="cf-code"></div>
      <div class="credit-grid">
        <div class="credit-cell"><div class="cc-label">Limit</div><div class="cc-val" id="cf-limit"></div></div>
        <div class="credit-cell"><div class="cc-label">Used</div><div class="cc-val" style="color:var(--danger)" id="cf-used"></div></div>
        <div class="credit-cell"><div class="cc-label">Available</div><div class="cc-val" style="color:var(--success)" id="cf-avail"></div></div>
      </div>
    </div>
    <div class="card">
      <div class="form-group">
        <label>Purchase Amount (Rs.)</label>
        <input type="number" id="purchaseAmt" placeholder="0.00" min="1" step="0.01" style="font-size:1.3rem;padding:14px;">
      </div>
      <div class="form-group">
        <label>Description (optional)</label>
        <input type="text" id="purchaseDesc" placeholder="e.g. Groceries">
      </div>
      <div id="amountAlert"></div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
        <button class="btn btn-ghost btn-block" onclick="resetAll()">↩ Rescan</button>
        <button class="btn btn-primary btn-block" onclick="sendRequest()">Send to Customer →</button>
      </div>
    </div>
  </div>

  <!-- ── SECTION 3: Waiting ── -->
  <div id="section-waiting" style="display:none">
    <div class="card waiting-box">
      <div class="waiting-spinner"></div>
      <h2 style="margin-bottom:8px">Waiting for Customer</h2>
      <p style="color:var(--muted)">Ask the customer to open CreditLink on their phone</p>
      <div class="waiting-amount" id="wait-amount"></div>
      <p style="color:var(--muted);font-size:.85rem" id="wait-customer"></p>
      <div class="alert alert-info" style="margin-top:20px;text-align:left">
        📱 The customer will see a confirmation popup on their dashboard. This page will update automatically once they respond.
      </div>
      <br>
      <button class="btn btn-ghost btn-block" onclick="resetAll()">✕ Cancel Request</button>
    </div>
  </div>

  <!-- ── SECTION 4: Done ── -->
  <div id="section-done" style="display:none">
    <div class="card success-box">
      <div class="success-icon">✅</div>
      <h2 style="color:var(--success);margin-bottom:8px">Transaction Complete!</h2>
      <p style="color:var(--muted)">Customer approved the purchase</p>
      <div class="success-ref" id="done-ref"></div>
      <br><br>
      <button class="btn btn-primary btn-block" onclick="resetAll()">📷 Scan Another Customer</button>
    </div>
  </div>

  <!-- ── SECTION: Rejected ── -->
  <div id="section-rejected" style="display:none">
    <div class="card" style="text-align:center;padding:36px 20px">
      <div style="font-size:3rem;margin-bottom:14px">❌</div>
      <h2 style="color:var(--danger);margin-bottom:8px">Customer Rejected</h2>
      <p style="color:var(--muted);margin-bottom:24px">The customer declined this purchase.</p>
      <button class="btn btn-primary btn-block" onclick="resetAll()">📷 Try Again</button>
    </div>
  </div>
</main>

<script>
let currentCustomer = null, currentToken = null, pollInterval = null;
let scanner = null, scannerRunning = false;
const base = window.location.pathname.split('/shop/')[0];

function setStatus(msg, type=''){
  const el = document.getElementById('statusBar');
  el.textContent = msg;
  el.className   = 'status-bar' + (type ? ' '+type : '');
}

function setStep(n){
  for(let i=1;i<=4;i++){
    const s=document.getElementById('step'+i);
    const l=document.getElementById('line'+i);
    if(s) s.className='step'+(i<n?' done':i===n?' active':'');
    if(l) l.className='step-line'+(i<n?' done':'');
  }
}

function showSection(id){
  ['section-scan','section-amount','section-waiting','section-done','section-rejected']
    .forEach(s => document.getElementById(s).style.display='none');
  document.getElementById(id).style.display = 'block';
}

/* ── START SCANNER (html5-qrcode) ── */
function initScanner(){
  scanner = new Html5Qrcode('qr-reader');

  const config = {
    fps: 10,                    // frames per second to scan
    qrbox: { width: 220, height: 220 }, // scan box size
    aspectRatio: 1.0,
    supportedScanTypes: [Html5QrcodeScanType.SCAN_TYPE_CAMERA]
  };

  Html5Qrcode.getCameras().then(cameras => {
    if (!cameras || cameras.length === 0) {
      setStatus('No camera found — use manual entry below', 'err');
      return;
    }

    // Prefer back camera on mobile
    let cameraId = cameras[0].id;
    cameras.forEach(cam => {
      const label = cam.label.toLowerCase();
      if (label.includes('back') || label.includes('rear') || label.includes('environment')) {
        cameraId = cam.id;
      }
    });

    setStatus('Starting camera…');

    scanner.start(
      cameraId,
      config,
      (decodedText) => {
        // QR successfully scanned!
        if (scannerRunning) {
          scannerRunning = false;
          stopScanner();
          setStatus('✓ QR detected! Looking up customer…', 'ok');
          lookupQR(decodedText.trim());
        }
      },
      (errorMsg) => {
        // Scan error per frame — ignore, just means no QR found yet
      }
    ).then(() => {
      scannerRunning = true;
      setStatus('📷 Point camera at the customer\'s QR code');
    }).catch(err => {
      setStatus('Camera error: ' + err + ' — use manual entry', 'err');
    });

  }).catch(err => {
    setStatus('Cannot access camera: ' + err + ' — use manual entry', 'err');
  });
}

function stopScanner(){
  if(scanner && scannerRunning){
    scanner.stop().catch(()=>{});
    scannerRunning = false;
  }
}

/* ── MANUAL LOOKUP ── */
function lookupManual(){
  const v = document.getElementById('manualInput').value.trim();
  if(!v){ setStatus('Enter a customer code first', 'err'); return; }
  stopScanner();
  lookupQR(v);
}

/* ── LOOKUP CUSTOMER ── */
async function lookupQR(qrData){
  setStatus('Looking up customer…');
  const fd = new FormData();
  fd.append('action',  'lookup');
  fd.append('qr_data', qrData);
  try{
    const text = await (await fetch(base+'/php/transaction.php', {method:'POST', body:fd})).text();
    let data;
    try{ data = JSON.parse(text); }
    catch(e){ setStatus('Server error — try manual entry', 'err'); return; }

    if(!data.success){
      setStatus('✗ '+data.message, 'err');
      // Restart scanner
      setTimeout(()=>{ scannerRunning=true; }, 1000);
      return;
    }
    currentCustomer = data.customer;
    showAmountSection(data.customer);
  } catch(e){
    setStatus('Network error: '+e.message, 'err');
  }
}

function showAmountSection(c){
  document.getElementById('cf-name').textContent  = c.name;
  document.getElementById('cf-code').textContent  = c.customer_code;
  document.getElementById('cf-limit').textContent = 'Rs.'+fmt(c.credit_limit);
  document.getElementById('cf-used').textContent  = 'Rs.'+fmt(c.used_credit);
  document.getElementById('cf-avail').textContent = 'Rs.'+fmt(c.available_credit);
  document.getElementById('purchaseAmt').value    = '';
  document.getElementById('purchaseDesc').value   = '';
  document.getElementById('amountAlert').innerHTML= '';
  showSection('section-amount');
  setStep(2);
  setTimeout(()=>document.getElementById('purchaseAmt').focus(), 100);
}

/* ── SEND REQUEST TO CUSTOMER ── */
async function sendRequest(){
  const amt  = parseFloat(document.getElementById('purchaseAmt').value);
  const desc = document.getElementById('purchaseDesc').value.trim();
  const alertBox = document.getElementById('amountAlert');

  if(!amt||amt<=0){
    alertBox.innerHTML='<div class="alert alert-error">Enter a valid amount</div>'; return;
  }
  if(amt>parseFloat(currentCustomer.available_credit)){
    alertBox.innerHTML='<div class="alert alert-error">Amount exceeds available credit (Rs.'+fmt(currentCustomer.available_credit)+')</div>'; return;
  }
  alertBox.innerHTML='';

  const fd=new FormData();
  fd.append('action',      'request');
  fd.append('customer_id', currentCustomer.id);
  fd.append('amount',      amt);
  fd.append('description', desc);

  try{
    const data=await(await fetch(base+'/php/pending_approval.php',{method:'POST',body:fd})).json();
    if(!data.success){ alertBox.innerHTML='<div class="alert alert-error">'+data.message+'</div>'; return; }
    currentToken = data.token;
    document.getElementById('wait-amount').textContent   = 'Rs. '+fmt(amt);
    document.getElementById('wait-customer').textContent = 'For: '+currentCustomer.name+' ('+currentCustomer.customer_code+')';
    showSection('section-waiting');
    setStep(3);
    startPolling();
  } catch(e){
    alertBox.innerHTML='<div class="alert alert-error">Error: '+e.message+'</div>';
  }
}

/* ── POLL FOR CUSTOMER RESPONSE ── */
function startPolling(){
  if(pollInterval) clearInterval(pollInterval);
  pollInterval = setInterval(async()=>{
    if(!currentToken) return;
    const fd=new FormData();
    fd.append('action','poll_shop');
    fd.append('token', currentToken);
    try{
      const data=await(await fetch(base+'/php/pending_approval.php',{method:'POST',body:fd})).json();
      if(!data.success) return;
      if(data.status==='approved'){
        clearInterval(pollInterval);
        document.getElementById('done-ref').textContent='Ref: '+data.txn_reference;
        showSection('section-done');
        setStep(4);
      } else if(data.status==='rejected'){
        clearInterval(pollInterval);
        showSection('section-rejected');
      }
    } catch(e){}
  }, 2000);
}

/* ── RESET ── */
function resetAll(){
  if(pollInterval) clearInterval(pollInterval);
  currentCustomer=null; currentToken=null;
  showSection('section-scan');
  setStep(1);
  document.getElementById('manualInput').value='';
  setStatus('Click "Start Scanning" to open the camera');

  // Restart scanner
  if(scanner){
    scanner.clear();
    scanner=null;
    document.getElementById('qr-reader').innerHTML='';
  }
  setTimeout(initScanner, 300);
}

function toggleSidebar(){
  document.getElementById('sidebar').classList.toggle('open');
  document.getElementById('sidebarOverlay').classList.toggle('open');
}
function fmt(n){ return parseFloat(n).toLocaleString('en-LK',{minimumFractionDigits:2,maximumFractionDigits:2}); }

// Auto-start scanner when page loads
window.addEventListener('load', ()=> setTimeout(initScanner, 500));
</script>
</body>
</html>