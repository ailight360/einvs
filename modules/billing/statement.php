<?php
require_once '../../includes/config.php';
require_once '../../includes/header.php';

$companies = db()->query("SELECT id, name FROM companies ORDER BY name")->fetchAll();
include_layout_header('Billing – Party Statement', 'billing');
?>

<div class="page-header">
  <div>
    <h2 class="page-title">Party Statement</h2>
    <p class="page-subtitle">Invoice, payment &amp; outstanding balance per party</p>
  </div>
  <a href="index.php" class="btn btn-ghost">← Invoices</a>
</div>

<!-- Summary cards -->
<div id="summaryCards" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:12px;margin-bottom:20px"></div>

<!-- Filters -->
<div class="card" style="margin-bottom:14px">
  <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <div class="form-group" style="margin:0;min-width:200px;flex:1">
      <label class="form-label">Party *</label>
      <select id="stmtCompany" class="form-control">
        <option value="">— Select Party —</option>
        <?php foreach ($companies as $co): ?>
          <option value="<?= $co['id'] ?>"><?= htmlspecialchars($co['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group" style="margin:0">
      <label class="form-label">From</label>
      <input type="date" id="stmtFrom" class="form-control">
    </div>
    <div class="form-group" style="margin:0">
      <label class="form-label">To</label>
      <input type="date" id="stmtTo" class="form-control">
    </div>
    <button class="btn btn-primary" id="btnLoadStmt">Load Statement</button>
    <button class="btn btn-ghost" id="btnPrintStmt" style="display:none">🖨 Print</button>
  </div>
</div>

<!-- Statement output -->
<div id="stmtOutput" style="display:none">

  <!-- Party info + summary -->
  <div style="display:grid;grid-template-columns:1fr auto;gap:16px;align-items:start;margin-bottom:16px">
    <div class="card" style="padding:14px 18px">
      <div style="font-size:11px;color:var(--text-3);text-transform:uppercase;letter-spacing:.06em;margin-bottom:4px">Party</div>
      <div id="stmtPartyName" style="font-size:18px;font-weight:700"></div>
      <div id="stmtPartyAddr" style="font-size:12px;color:var(--text-2);margin-top:2px"></div>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px">
      <div class="stat-card">
        <div class="stat-label">Total Invoiced</div>
        <div class="stat-value" id="stmtTotalInv">0.00</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Total Paid</div>
        <div class="stat-value" style="color:var(--success)" id="stmtTotalPaid">0.00</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Outstanding</div>
        <div class="stat-value" style="color:var(--danger)" id="stmtOutstanding">0.00</div>
      </div>
    </div>
  </div>

  <!-- Ledger table -->
  <div class="card" style="padding:0;overflow:hidden">
    <div class="table-wrap">
      <table class="data-table" id="ledgerTable">
        <thead>
          <tr>
            <th>Date</th>
            <th>Type</th>
            <th>Reference</th>
            <th>Note</th>
            <th style="text-align:right">Debit (Invoice)</th>
            <th style="text-align:right">Credit (Payment)</th>
            <th style="text-align:right">Balance</th>
          </tr>
        </thead>
        <tbody id="ledgerBody"></tbody>
        <tfoot id="ledgerFoot"></tfoot>
      </table>
    </div>
  </div>
</div>

<style>
  .stat-card { background:var(--surface-2); border:1px solid var(--border); border-radius:var(--radius); padding:12px 16px; min-width:130px; text-align:center }
  .stat-label { font-size:11px; color:var(--text-3); text-transform:uppercase; letter-spacing:.05em; margin-bottom:4px }
  .stat-value { font-size:20px; font-weight:700 }
  #summaryCard-row { display:grid; gap:10px }

  @media print {
    .sidebar,.topbar,.page-header,.card:first-child,#summaryCards,.no-print { display:none!important }
    #stmtOutput { display:block!important }
    body { background:#fff }
  }
</style>
<?php
require_once '../../includes/footer.php';
include_layout_footer_assets();
?>
<script>
// BASE is already declared in app.js — do not redeclare here (causes SyntaxError)
const AJAX = `${window.APP_BASE || ''}/modules/billing/ajax_billing.php`;

function fmt(n) { return parseFloat(n||0).toLocaleString('en',{minimumFractionDigits:2,maximumFractionDigits:2}); }
function esc(s) { const d=document.createElement('div');d.textContent=s||'';return d.innerHTML; }

/* ── Summary cards ── */
async function loadSummary() {
  const r = await apiGet(`${AJAX}?action=summary`);
  if (!r.success) return;
  const container = document.getElementById('summaryCards');
  if (!r.rows.length) {
    container.innerHTML = '<div style="color:var(--text-3);font-size:13px;grid-column:1/-1">No billing data yet.</div>';
    return;
  }
  container.innerHTML = r.rows.map(row => `
    <div class="stat-card" style="text-align:left;cursor:pointer" onclick="quickLoad(${row.id})">
      <div class="stat-label" style="font-size:12px;font-weight:600;color:var(--text)">${esc(row.name)}</div>
      <div style="margin-top:6px;font-size:12px;display:flex;justify-content:space-between">
        <span style="color:var(--text-3)">Invoiced</span><span>${fmt(row.total_invoiced)}</span>
      </div>
      <div style="font-size:12px;display:flex;justify-content:space-between">
        <span style="color:var(--success)">Paid</span><span style="color:var(--success)">${fmt(row.total_paid)}</span>
      </div>
      <div style="font-size:13px;font-weight:700;display:flex;justify-content:space-between;margin-top:4px;color:${parseFloat(row.outstanding)>0?'var(--danger)':'var(--success)'}">
        <span>Due</span><span>${fmt(row.outstanding)}</span>
      </div>
    </div>`).join('');
}

function quickLoad(id) {
  document.getElementById('stmtCompany').value = id;
  // Clear date range so summary card totals match the loaded ledger
  document.getElementById('stmtFrom').value = '';
  document.getElementById('stmtTo').value   = '';
  loadStatement();
}

/* ── Statement ── */
async function loadStatement() {
  const companyId = document.getElementById('stmtCompany').value;
  const from      = document.getElementById('stmtFrom').value;
  const to        = document.getElementById('stmtTo').value;
  if (!companyId) { alert('Please select a party'); return; }

  const btn = document.getElementById('btnLoadStmt');
  btn.disabled=true; btn.textContent='Loading…';

  try {
    const r = await apiGet(`${AJAX}?action=statement&company_id=${companyId}&from=${from}&to=${to}`);
    if (!r.success) { showToast(r.error,'error'); return; }

    document.getElementById('stmtPartyName').textContent = r.company.name;
    document.getElementById('stmtPartyAddr').textContent = r.company.address || '';
    document.getElementById('stmtTotalInv').textContent  = fmt(r.total_invoiced);
    document.getElementById('stmtTotalPaid').textContent = fmt(r.total_paid);
    document.getElementById('stmtOutstanding').textContent = fmt(r.outstanding);
    document.getElementById('stmtOutstanding').style.color = parseFloat(r.outstanding) > 0 ? 'var(--danger)' : 'var(--success)';

    const tbody = document.getElementById('ledgerBody');
    if (!r.ledger.length) {
      tbody.innerHTML = `<tr><td colspan="7" style="text-align:center;padding:24px;color:var(--text-3)">No transactions in this range</td></tr>`;
    } else {
      tbody.innerHTML = r.ledger.map(row => {
        const isInv = row.type === 'Invoice';
        const balColor = row.balance > 0 ? 'var(--danger)' : row.balance < 0 ? 'var(--success)' : 'var(--text-3)';
        return `<tr>
          <td>${row.date}</td>
          <td>
            <span class="badge ${isInv?'badge-blue':'badge-green'}">${row.type}</span>
          </td>
          <td>${isInv ? `<a href="print_invoice.php?id=${row.inv_id}" target="_blank" style="color:var(--accent)">${esc(row.ref)}</a>` : esc(row.ref)}</td>
          <td style="font-size:11px;color:var(--text-3)">${esc(row.note)}</td>
          <td style="text-align:right;color:var(--danger)">${isInv ? fmt(row.debit) : '—'}</td>
          <td style="text-align:right;color:var(--success)">${!isInv ? fmt(row.credit) : '—'}</td>
          <td style="text-align:right;font-weight:600;color:${balColor}">${fmt(row.balance)}</td>
        </tr>`;
      }).join('');
    }

    // Foot totals
    const totDr = r.ledger.reduce((s,r)=>s+r.debit,0);
    const totCr = r.ledger.reduce((s,r)=>s+r.credit,0);
    document.getElementById('ledgerFoot').innerHTML = `
      <tr style="font-weight:700;background:var(--surface-2)">
        <td colspan="4" style="text-align:right;font-size:12px">Totals</td>
        <td style="text-align:right;color:var(--danger)">${fmt(totDr)}</td>
        <td style="text-align:right;color:var(--success)">${fmt(totCr)}</td>
        <td style="text-align:right;color:${r.outstanding>0?'var(--danger)':'var(--success)'}">${fmt(r.outstanding)}</td>
      </tr>`;

    document.getElementById('stmtOutput').style.display = '';
    document.getElementById('btnPrintStmt').style.display = '';
  } finally {
    btn.disabled=false; btn.textContent='Load Statement';
  }
}

document.getElementById('btnLoadStmt').addEventListener('click', loadStatement);
document.getElementById('btnPrintStmt').addEventListener('click', () => window.print());

loadSummary();
</script>
<?php include_layout_footer_close(); ?>
