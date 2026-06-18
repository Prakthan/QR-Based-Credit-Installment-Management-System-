<?php
session_set_cookie_params(['lifetime'=>86400,'path'=>'/','secure'=>false,'httponly'=>true,'samesite'=>'Lax']);
session_start();
if (($_SESSION['user_role'] ?? '') !== 'admin') { header('Location: ../index.php'); exit; }
require_once __DIR__ . '/../php/db.php';

$pending = $pdo->query("
    SELECT t.*, c.name AS customer_name, c.interest_rate, s.name AS shop_name
    FROM transactions t
    JOIN customers c ON c.id=t.customer_id
    JOIN shops s ON s.id=t.shop_id
    WHERE t.status='pending' ORDER BY t.created_at DESC
")->fetchAll();

$payments = $pdo->query("
    SELECT p.*, c.name AS customer_name, c.phone, c.interest_rate,
           s.name AS shop_name, t.txn_reference,
           (SELECT COUNT(*) FROM instalments i WHERE i.payment_id=p.id AND i.is_paid=0) AS unpaid_ins,
           (SELECT COUNT(*) FROM instalments i WHERE i.payment_id=p.id) AS total_ins
    FROM payments p
    JOIN customers c ON c.id=p.customer_id
    JOIN shops s ON s.id=p.shop_id
    JOIN transactions t ON t.id=p.transaction_id
    ORDER BY p.created_at DESC
")->fetchAll();

$ins_raw = $pdo->query("
    SELECT * FROM instalments ORDER BY payment_id, instalment_no
")->fetchAll();
$ins_by_pay = [];
foreach ($ins_raw as $ins) $ins_by_pay[$ins['payment_id']][] = $ins;

$page = 'payments';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Payments – CreditLink Admin</title>
<link rel="stylesheet" href="../css/style.css">
<style>
/* Month selector */
.month-selector{display:grid;grid-template-columns:repeat(5,1fr);gap:10px;margin:20px 0;}
.month-btn{
  padding:16px 8px;border:2px solid var(--border);border-radius:12px;
  background:var(--surface2);color:var(--muted);cursor:pointer;
  font-family:inherit;font-weight:600;transition:all .2s;text-align:center;
}
.month-btn:hover{border-color:var(--accent);color:var(--accent);}
.month-btn.selected{border-color:var(--accent);background:rgba(59,130,246,.15);color:var(--accent);}
.month-btn .mb-num{font-size:1.5rem;font-weight:800;display:block;margin-bottom:2px;}
.month-btn .mb-lbl{font-size:.7rem;text-transform:uppercase;letter-spacing:.5px;}

/* Instalment preview */
.ins-preview{background:var(--surface2);border-radius:10px;padding:16px;margin-top:16px;display:none;}
.ins-preview table{min-width:auto;}
.ins-preview th,.ins-preview td{padding:8px 12px;font-size:.82rem;}
.ins-preview tfoot td{font-weight:700;border-top:2px solid var(--border);}

/* Summary row */
.calc-summary{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-top:14px;}
.calc-box{background:var(--surface);border-radius:8px;padding:12px;text-align:center;}
.calc-box .cv{font-size:1.1rem;font-weight:700;}
.calc-box .cl{font-size:.7rem;color:var(--muted);text-transform:uppercase;margin-top:2px;}

/* Instalment rows */
.ins-row{background:var(--surface2);}
.ins-row td{padding:9px 16px;font-size:.8rem;}
.expand-btn{background:none;border:none;color:var(--accent);cursor:pointer;font-size:1rem;line-height:1;}
.overdue-text{color:var(--danger);font-weight:600;}
.dot-row{display:flex;gap:4px;margin-top:4px;}
.dot{width:10px;height:10px;border-radius:50%;}
.dot.paid{background:var(--success);}
.dot.due{background:var(--warning);}
.dot.overdue{background:var(--danger);}

@media(max-width:600px){
  .month-selector{grid-template-columns:repeat(3,1fr);}
  .calc-summary{grid-template-columns:1fr 1fr;}
}
</style>
</head>
<body>
<?php include '../php/sidebar_admin.php'; ?>
<main class="main">
  <div class="page-header">
    <div class="page-title">Payments & Instalments <small>Select months, flat interest</small></div>
  </div>

  <!-- ── PENDING TRANSACTIONS ── -->
  <?php if ($pending): ?>
  <div class="table-wrap" style="margin-bottom:24px">
    <div class="table-top">
      <h3 style="color:var(--warning)">⏳ Pending Approval — <?= count($pending) ?> transaction<?= count($pending)>1?'s':'' ?></h3>
    </div>
    <div class="table-scroll">
    <table>
      <thead>
        <tr><th>Reference</th><th>Customer</th><th>Shop</th><th>Amount</th><th>Interest Rate</th><th>Action</th></tr>
      </thead>
      <tbody>
        <?php foreach ($pending as $t): ?>
        <tr>
          <td class="mono"><?= htmlspecialchars($t['txn_reference']) ?></td>
          <td><?= htmlspecialchars($t['customer_name']) ?></td>
          <td><?= htmlspecialchars($t['shop_name']) ?></td>
          <td><strong>Rs. <?= number_format($t['amount'],2) ?></strong></td>
          <td><?= $t['interest_rate'] ?>%</td>
          <td>
            <button class="btn btn-success btn-sm"
              onclick="openApproveModal(<?= $t['id'] ?>, <?= $t['amount'] ?>, <?= $t['interest_rate'] ?>, '<?= htmlspecialchars(addslashes($t['customer_name'])) ?>')">
              ✓ Approve
            </button>
            <button class="btn btn-danger btn-sm" style="margin-left:4px" onclick="reject(<?= $t['id'] ?>)">✕ Reject</button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </div>
  <?php endif; ?>

  <!-- ── PAYMENT RECORDS ── -->
  <div class="table-wrap">
    <div class="table-top"><h3>All Payments</h3></div>
    <div class="table-scroll">
    <table>
      <thead>
        <tr>
          <th></th><th>Ref</th><th>Customer</th><th>Shop</th>
          <th>Principal</th><th>Interest</th><th>Total</th>
          <th>Plan</th><th>Progress</th><th>Shop Paid</th><th>Settled</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($payments as $p):
          $ins_list   = $ins_by_pay[$p['id']] ?? [];
          $paid_count = count(array_filter($ins_list, fn($i)=>$i['is_paid']));
          $total_ins  = count($ins_list);
        ?>
        <tr>
          <td>
            <?php if ($ins_list): ?>
            <button class="expand-btn" onclick="toggle(<?= $p['id'] ?>)" id="ebtn-<?= $p['id'] ?>">▶</button>
            <?php endif; ?>
          </td>
          <td class="mono" style="color:var(--accent);font-size:.78rem"><?= htmlspecialchars($p['pay_reference']) ?></td>
          <td>
            <div><?= htmlspecialchars($p['customer_name']) ?></div>
            <div style="font-size:.72rem;color:var(--muted)"><?= htmlspecialchars($p['phone']) ?></div>
            <div class="dot-row">
              <?php foreach ($ins_list as $ins):
                $cls = $ins['is_paid'] ? 'paid' : (strtotime($ins['due_date'])<time() ? 'overdue' : 'due');
              ?>
              <div class="dot <?= $cls ?>" title="Month <?= $ins['instalment_no'] ?>"></div>
              <?php endforeach; ?>
            </div>
          </td>
          <td><?= htmlspecialchars($p['shop_name']) ?></td>
          <td>Rs. <?= number_format($p['principal'],2) ?></td>
          <td style="color:var(--warning)">Rs. <?= number_format($p['interest_amount'],2) ?><div style="font-size:.7rem;color:var(--muted)"><?= $p['interest_rate'] ?>% flat</div></td>
          <td><strong>Rs. <?= number_format($p['total_due'],2) ?></strong></td>
          <td><?= $total_ins ?> month<?= $total_ins>1?'s':'' ?></td>
          <td>
            <span class="badge badge-<?= $paid_count==$total_ins && $total_ins>0 ?'approved':'pending' ?>">
              <?= $paid_count ?>/<?= $total_ins ?> paid
            </span>
          </td>
          <td>
            <?php if (!$p['admin_paid_shop']): ?>
              <button class="btn btn-warning btn-sm" onclick="payShop(<?= $p['id'] ?>)">Pay Shop</button>
            <?php else: ?>
              <span class="badge badge-approved">✓ Done</span>
            <?php endif; ?>
          </td>
          <td>
            <span class="badge badge-<?= $p['customer_paid']?'approved':'pending' ?>">
              <?= $p['customer_paid']?'✓ Settled':'Ongoing' ?>
            </span>
          </td>
        </tr>

        <!-- Instalment detail rows -->
        <?php foreach ($ins_list as $ins):
          $overdue = !$ins['is_paid'] && strtotime($ins['due_date']) < time();
        ?>
        <tr class="ins-row" id="irow-<?= $p['id'] ?>" style="display:none">
          <td></td>
          <td style="color:var(--muted)">M<?= $ins['instalment_no'] ?></td>
          <td colspan="2">
            <div style="display:flex;align-items:center;gap:8px">
              <div style="width:28px;height:28px;border-radius:50%;background:<?= $ins['is_paid']?'rgba(16,185,129,.2)':($overdue?'rgba(239,68,68,.2)':'rgba(245,158,11,.2)') ?>;display:grid;place-items:center;font-size:.75rem;font-weight:700;color:<?= $ins['is_paid']?'var(--success)':($overdue?'var(--danger)':'var(--warning)') ?>">
                <?= $ins['is_paid']?'✓':$ins['instalment_no'] ?>
              </div>
              <div>
                <div style="font-weight:600">Month <?= $ins['instalment_no'] ?></div>
                <div style="font-size:.72rem;color:var(--muted)">Due: <span class="<?= $overdue?'overdue-text':'' ?>"><?= date('d M Y',strtotime($ins['due_date'])) ?><?= $overdue?' ⚠ OVERDUE':'' ?></span></div>
              </div>
            </div>
          </td>
          <td>Rs. <?= number_format($ins['principal'],2) ?></td>
          <td style="color:var(--warning)">Rs. <?= number_format($ins['interest_amount'],2) ?></td>
          <td><strong>Rs. <?= number_format($ins['total_due'],2) ?></strong></td>
          <td colspan="2">
            <?php if ($ins['is_paid']): ?>
              <span class="badge badge-approved">✓ Paid on <?= date('d M Y',strtotime($ins['paid_at'])) ?></span>
            <?php else: ?>
              <button class="btn btn-success btn-sm" onclick="payIns(<?= $ins['id'] ?>,<?= $p['customer_id'] ?>,<?= $ins['instalment_no'] ?>,<?= $ins['total_due'] ?>)">
                Mark Month <?= $ins['instalment_no'] ?> Paid
              </button>
            <?php endif; ?>
          </td>
          <td colspan="2"></td>
        </tr>
        <?php endforeach; ?>

        <?php endforeach; ?>
        <?php if (!$payments): ?>
        <tr><td colspan="11" style="text-align:center;color:var(--muted);padding:30px">No payment records yet</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
</main>

<!-- ══ APPROVE MODAL with month selector ══ -->
<div class="modal-overlay" id="approveModal">
  <div class="modal" style="max-width:540px">
    <div class="modal-header">
      <h3>Approve Transaction</h3>
      <button class="modal-close" onclick="closeModal()">✕</button>
    </div>

    <div class="alert alert-info" id="modal-customer-info"></div>

    <div class="calc-summary" id="calc-summary">
      <div class="calc-box"><div class="cv" id="cs-principal">—</div><div class="cl">Purchase Amount</div></div>
      <div class="calc-box"><div class="cv" style="color:var(--warning)" id="cs-interest">—</div><div class="cl">Total Interest</div></div>
      <div class="calc-box"><div class="cv" style="color:var(--success)" id="cs-total">—</div><div class="cl">Total to Repay</div></div>
    </div>

    <div style="margin-top:20px;margin-bottom:8px;font-size:.85rem;font-weight:600;color:var(--muted)">SELECT NUMBER OF MONTHS</div>
    <div class="month-selector">
      <?php foreach ([1,2,3,6,12] as $m): ?>
      <button class="month-btn <?= $m===3?'selected':'' ?>" data-months="<?= $m ?>" onclick="selectMonths(<?= $m ?>)">
        <span class="mb-num"><?= $m ?></span>
        <span class="mb-lbl"><?= $m===1?'Month':'Months' ?></span>
      </button>
      <?php endforeach; ?>
    </div>

    <!-- Live instalment preview -->
    <div class="ins-preview" id="insPreview">
      <div style="font-size:.82rem;font-weight:600;margin-bottom:10px;color:var(--muted)">INSTALMENT SCHEDULE</div>
      <table style="width:100%">
        <thead><tr><th>Month</th><th>Principal</th><th>Interest</th><th>Monthly Payment</th><th>Due Date</th></tr></thead>
        <tbody id="insPreviewBody"></tbody>
        <tfoot><tr><td>Total</td><td id="ft-principal"></td><td id="ft-interest" style="color:var(--warning)"></td><td id="ft-total" style="color:var(--success)"></td><td></td></tr></tfoot>
      </table>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:20px">
      <button class="btn btn-ghost btn-block" onclick="closeModal()">Cancel</button>
      <button class="btn btn-success btn-block" onclick="submitApprove()">✓ Approve & Create Plan</button>
    </div>
  </div>
</div>

<script>
let selectedTxnId=null, selectedMonths=3, txnAmount=0, txnInterestRate=0;

function openApproveModal(txnId, amount, rate, custName){
  selectedTxnId     = txnId;
  txnAmount         = parseFloat(amount);
  txnInterestRate   = parseFloat(rate);
  selectedMonths    = 3;

  document.getElementById('modal-customer-info').textContent =
    '👤 Customer: '+custName+' | Purchase: Rs.'+fmt(amount)+' | Interest Rate: '+rate+'%';

  const interest = round2(txnAmount * txnInterestRate / 100);
  const total    = round2(txnAmount + interest);
  document.getElementById('cs-principal').textContent = 'Rs.'+fmt(txnAmount);
  document.getElementById('cs-interest').textContent  = 'Rs.'+fmt(interest);
  document.getElementById('cs-total').textContent     = 'Rs.'+fmt(total);

  // Select default (3 months)
  document.querySelectorAll('.month-btn').forEach(b=>{
    b.classList.toggle('selected', parseInt(b.dataset.months)===3);
  });

  buildPreview(3);
  document.getElementById('approveModal').classList.add('open');
}

function selectMonths(m){
  selectedMonths = m;
  document.querySelectorAll('.month-btn').forEach(b=>{
    b.classList.toggle('selected', parseInt(b.dataset.months)===m);
  });
  buildPreview(m);
}

function buildPreview(months){
  // FLAT interest: txnAmount × rate% = interest per month (same every month)
  // e.g. 10000 × 10% = 1000/month. 3 months = 3000 total interest. Total = 13000
  const monthly_interest = round2(txnAmount * txnInterestRate / 100); // 1000 every month
  const total_interest   = round2(monthly_interest * months);          // 3000 total
  const total_due        = round2(txnAmount + total_interest);         // 13000
  const monthly_p        = round2(txnAmount / months);                 // 3333.33

  // Update summary boxes
  document.getElementById('cs-interest').textContent = 'Rs.'+fmt(total_interest)+' (Rs.'+fmt(monthly_interest)+'/mo)';
  document.getElementById('cs-total').textContent    = 'Rs.'+fmt(total_due);

  let rows='', totP=0, totI=0, totT=0;
  for(let m=1;m<=months;m++){
    const isLast  = m===months;
    const thisPr  = isLast ? round2(txnAmount - (monthly_p*(months-1))) : monthly_p;
    const thisInt = monthly_interest;   // SAME flat interest every month
    const thisTot = round2(thisPr + thisInt);
    const due     = futureDate(m);
    totP+=thisPr; totI+=thisInt; totT+=thisTot;
    rows+=`<tr>
      <td style="font-weight:700">Month ${m}</td>
      <td>Rs.${fmt(thisPr)}</td>
      <td style="color:var(--warning)">Rs.${fmt(thisInt)}</td>
      <td><strong>Rs.${fmt(thisTot)}</strong></td>
      <td style="font-size:.75rem;color:var(--muted)">${due}</td>
    </tr>`;
  }
  document.getElementById('insPreviewBody').innerHTML=rows;
  document.getElementById('ft-principal').textContent = 'Rs.'+fmt(round2(totP));
  document.getElementById('ft-interest').textContent  = 'Rs.'+fmt(round2(totI));
  document.getElementById('ft-total').textContent     = 'Rs.'+fmt(round2(totT));
  document.getElementById('insPreview').style.display = 'block';
}

async function submitApprove(){
  const fd=new FormData();
  fd.append('action','approve_transaction');
  fd.append('txn_id', selectedTxnId);
  fd.append('months', selectedMonths);
  const d=await(await fetch('../php/payment.php',{method:'POST',body:fd})).json();
  if(d.success){
    closeModal();
    alert('✓ '+d.message+'\n\nTotal Due: Rs.'+d.total_due+'\nMonthly: Rs.'+d.monthly+'\nPlan: '+d.months+' months');
    location.reload();
  } else { alert('Error: '+d.message); }
}

function closeModal(){ document.getElementById('approveModal').classList.remove('open'); }

async function reject(id){
  if(!confirm('Reject this transaction?')) return;
  const fd=new FormData(); fd.append('action','reject_transaction'); fd.append('txn_id',id);
  const d=await(await fetch('../php/payment.php',{method:'POST',body:fd})).json();
  alert(d.message); if(d.success)location.reload();
}
async function payShop(payId){
  if(!confirm('Mark shop as paid?')) return;
  const fd=new FormData(); fd.append('action','admin_pay_shop'); fd.append('pay_id',payId);
  const d=await(await fetch('../php/payment.php',{method:'POST',body:fd})).json();
  alert(d.message); if(d.success)location.reload();
}
async function payIns(insId,custId,monthNo,amount){
  if(!confirm('Mark Month '+monthNo+' as paid?\nAmount: Rs.'+amount)) return;
  const fd=new FormData();
  fd.append('action','pay_instalment');
  fd.append('ins_id',insId);
  fd.append('customer_id',custId);
  const d=await(await fetch('../php/payment.php',{method:'POST',body:fd})).json();
  alert(d.message); if(d.success)location.reload();
}
function toggle(id){
  const rows=document.querySelectorAll('#irow-'+id);
  const btn=document.getElementById('ebtn-'+id);
  const show=rows[0].style.display==='none';
  rows.forEach(r=>r.style.display=show?'table-row':'none');
  btn.textContent=show?'▼':'▶';
}
function fmt(n){ return parseFloat(n).toLocaleString('en-LK',{minimumFractionDigits:2,maximumFractionDigits:2}); }
function round2(n){ return Math.round(n*100)/100; }
function futureDate(months){
  const d=new Date(); d.setMonth(d.getMonth()+months);
  return d.toLocaleDateString('en-GB',{day:'2-digit',month:'short',year:'numeric'});
}
</script>
</body>
</html>