<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/header.php';


$companies = db()->query("SELECT id, name FROM companies ORDER BY name")->fetchAll();
$products  = db()->query("SELECT id, value FROM dropdown_values WHERE type='product' ORDER BY value")->fetchAll();
$qty_uoms  = db()->query("SELECT id, value FROM dropdown_values WHERE type='qty_uom' ORDER BY value")->fetchAll();

// Units for the unit dropdown (qty_uom only)
$allUnits = array_unique(array_column($qty_uoms, 'value'));
sort($allUnits);

include_layout_header('Quotations', 'quotation');
?>

<div class="page-header">
  <div>
    <h2 class="page-title">Quotations</h2>
    <p class="page-subtitle">Create &amp; manage price quotes for parties</p>
  </div>
  <button class="btn btn-primary" id="btnNew">+ New Quotation</button>
</div>

<!-- Filters -->
<div class="card" style="margin-bottom:14px">
  <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
    <div class="form-group" style="margin:0;flex:1;min-width:160px">
      <label class="form-label">Search</label>
      <input type="text" id="srchQ" class="form-control" placeholder="Quote no, party…">
    </div>
    <div class="form-group" style="margin:0;min-width:160px">
      <label class="form-label">Party</label>
      <select id="filterCompany" class="form-control">
        <option value="">All Parties</option>
        <?php foreach ($companies as $co): ?>
          <option value="<?= $co['id'] ?>"><?= htmlspecialchars($co['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group" style="margin:0;min-width:130px">
      <label class="form-label">Status</label>
      <select id="filterStatus" class="form-control">
        <option value="">All</option>
        <option value="draft">Draft</option>
        <option value="sent">Sent</option>
        <option value="accepted">Accepted</option>
        <option value="rejected">Rejected</option>
        <option value="expired">Expired</option>
      </select>
    </div>
  </div>
</div>

<!-- Table -->
<div class="card" style="padding:0;overflow:hidden">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>#</th>
          <th>Quote No</th>
          <th>Date</th>
          <th>Valid Until</th>
          <th>Party</th>
          <th style="text-align:right">Total</th>
          <th>Status</th>
          <th>Invoice</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="qTbody"></tbody>
    </table>
  </div>
</div>
<div class="pagination" id="qPagination"></div>


<!-- ══════════════════════════════════════════════════
     EDIT / CREATE MODAL
════════════════════════════════════════════════════ -->
<div id="qModal" style="display:none;position:fixed;inset:0;z-index:1000;background:rgba(0,0,0,.45);overflow-y:auto;padding:24px 16px">
  <div style="background:var(--surface);border-radius:12px;max-width:860px;width:100%;margin:0 auto;box-shadow:0 20px 60px rgba(0,0,0,.3)">

    <!-- Modal header -->
    <div style="display:flex;justify-content:space-between;align-items:center;padding:18px 22px;border-bottom:1px solid var(--border)">
      <h3 id="qModalTitle" style="font-size:16px;font-weight:600">New Quotation</h3>
      <button id="qModalClose" style="background:none;border:none;font-size:18px;cursor:pointer;color:var(--text-2);line-height:1">✕</button>
    </div>

    <div style="padding:20px 22px">
      <input type="hidden" id="qId">

      <!-- Row 1: Party / Quote No / Dates -->
      <div class="qmodal-header-grid">
        <div class="form-group" style="margin:0">
          <label class="form-label">Party *</label>
          <select id="qCompany" class="form-control">
            <option value="">— Select Party —</option>
            <?php foreach ($companies as $co): ?>
              <option value="<?= $co['id'] ?>"><?= htmlspecialchars($co['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group" style="margin:0">
          <label class="form-label">Quote No *</label>
          <input type="text" id="qNo" class="form-control" placeholder="Auto">
        </div>
        <div class="form-group" style="margin:0">
          <label class="form-label">Date *</label>
          <input type="date" id="qDate" class="form-control">
        </div>
        <div class="form-group" style="margin:0">
          <label class="form-label">Valid Until</label>
          <input type="date" id="qValidUntil" class="form-control">
        </div>
      </div>

      <!-- Line items -->
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
        <span style="font-size:13px;font-weight:600">Line Items</span>
        <div style="display:flex;gap:6px">
          <button type="button" class="btn btn-xs btn-ghost" id="addFromProduct">+ From Product</button>
          <button type="button" class="btn btn-xs btn-ghost" id="addBlankLine">+ Blank Line</button>
        </div>
      </div>

      <div style="overflow-x:auto;margin-bottom:14px;border:1px solid var(--border);border-radius:8px">
        <table style="width:100%;border-collapse:collapse;font-size:12px">
          <thead>
            <tr style="background:var(--surface-2)">
              <th style="padding:8px 10px;text-align:left;font-weight:600;color:var(--text-2);min-width:200px">Description</th>
              <th style="padding:8px 10px;text-align:right;width:80px;font-weight:600;color:var(--text-2)">Qty</th>
              <th style="padding:8px 10px;width:80px;font-weight:600;color:var(--text-2)">Unit</th>
              <th style="padding:8px 10px;text-align:right;width:110px;font-weight:600;color:var(--text-2)">Unit Price</th>
              <th style="padding:8px 10px;text-align:right;width:100px;font-weight:600;color:var(--text-2)">Total</th>
              <th style="width:36px"></th>
            </tr>
          </thead>
          <tbody id="qLineBody"></tbody>
        </table>
      </div>

      <!-- Totals + Note/Terms -->
      <div style="display:grid;grid-template-columns:1fr auto;gap:20px">
        <div>
          <div class="form-group" style="margin-bottom:10px">
            <label class="form-label">Note / Description</label>
            <textarea id="qNote" class="form-control" rows="2" placeholder="Additional notes shown on quote…"></textarea>
          </div>
          <div class="form-group" style="margin:0">
            <label class="form-label">Terms &amp; Conditions</label>
            <textarea id="qTerms" class="form-control" rows="2" placeholder="Payment terms, delivery, warranty…"></textarea>
          </div>
        </div>
        <div style="min-width:240px">
          <div style="display:grid;grid-template-columns:1fr 120px;gap:6px;align-items:center;font-size:13px">
            <span style="color:var(--text-2)">Subtotal</span>
            <span id="qDispSubtotal" style="text-align:right;font-weight:500">0.00</span>
            <label class="form-label" style="margin:0">Discount</label>
            <input type="number" id="qDiscount" class="form-control" min="0" step="0.01" value="0" style="height:30px;font-size:12px;text-align:right">
            <label class="form-label" style="margin:0">Tax %</label>
            <input type="number" id="qTaxPct" class="form-control" min="0" max="100" step="0.01" value="0" style="height:30px;font-size:12px;text-align:right">
            <span style="color:var(--text-2)">Tax Amount</span>
            <span id="qDispTax" style="text-align:right">0.00</span>
            <span style="font-weight:700;font-size:15px">Total</span>
            <span id="qDispTotal" style="text-align:right;font-weight:700;font-size:15px;color:var(--accent)">0.00</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal footer -->
    <div style="display:flex;justify-content:flex-end;gap:10px;padding:14px 22px;border-top:1px solid var(--border)">
      <button class="btn btn-ghost" id="qCancelBtn">Cancel</button>
      <button class="btn btn-ghost" id="qSaveDraftBtn">Save Draft</button>
      <button class="btn btn-primary" id="qSaveSendBtn">Save &amp; Mark Sent</button>
    </div>
  </div>
</div>


<!-- ══════════════════════════════════════════════════
     VIEW MODAL
════════════════════════════════════════════════════ -->
<div id="qViewModal" style="display:none;position:fixed;inset:0;z-index:1000;background:rgba(0,0,0,.45);overflow-y:auto;padding:24px 16px">
  <div style="background:var(--surface);border-radius:12px;max-width:720px;width:100%;margin:0 auto;box-shadow:0 20px 60px rgba(0,0,0,.3)">
    <div style="display:flex;justify-content:space-between;align-items:center;padding:18px 22px;border-bottom:1px solid var(--border)">
      <h3 id="qViewTitle" style="font-size:16px;font-weight:600">Quotation</h3>
      <div style="display:flex;gap:6px;align-items:center">
        <button class="btn btn-xs btn-ghost" id="qViewPrint">🖨 Print</button>
        <button class="btn btn-xs btn-ghost" id="qViewEdit">✏️ Edit</button>
        <button class="btn btn-xs btn-ghost" id="qViewDuplicate">⧉ Duplicate</button>
        <button class="btn btn-xs btn-primary" id="qViewConvert" style="display:none">→ Convert to Invoice</button>
        <button id="qViewClose" style="background:none;border:none;font-size:18px;cursor:pointer;color:var(--text-2);margin-left:4px">✕</button>
      </div>
    </div>
    <div id="qViewBody" style="padding:20px 22px;max-height:75vh;overflow-y:auto"></div>

    <!-- Status controls -->
    <div id="qViewStatusBar" style="padding:12px 22px;border-top:1px solid var(--border);display:flex;gap:8px;align-items:center;flex-wrap:wrap">
      <span style="font-size:12px;color:var(--text-3);margin-right:4px">Set status:</span>
      <button class="btn btn-xs btn-ghost q-setstatus" data-status="draft">Draft</button>
      <button class="btn btn-xs btn-ghost q-setstatus" data-status="sent">Sent</button>
      <button class="btn btn-xs btn-ghost q-setstatus" data-status="accepted" style="color:var(--success)">Accepted</button>
      <button class="btn btn-xs btn-ghost q-setstatus" data-status="rejected" style="color:var(--danger)">Rejected</button>
      <button class="btn btn-xs btn-ghost q-setstatus" data-status="expired" style="color:var(--text-3)">Expired</button>
      <div style="flex:1"></div>
      <button class="btn btn-xs btn-danger" id="qViewDelete">🗑 Delete</button>
    </div>
  </div>
</div>

<!-- Product picker (quick-add from products) -->
<div id="prodPickerModal" style="display:none;position:fixed;inset:0;z-index:1100;background:rgba(0,0,0,.5);align-items:center;justify-content:center">
  <div style="background:var(--surface);border-radius:10px;padding:20px;min-width:280px;max-width:400px;width:calc(100vw - 32px);max-height:90vh;overflow-y:auto;box-shadow:0 10px 40px rgba(0,0,0,.3)">
    <h4 style="margin-bottom:12px;font-size:14px">Add from Product</h4>
    <div class="form-group">
      <label class="form-label">Product</label>
      <select id="ppProduct" class="form-control">
        <option value="">— Select —</option>
        <?php foreach ($products as $p): ?>
          <option value="<?= htmlspecialchars($p['value']) ?>"><?= htmlspecialchars($p['value']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
      <div class="form-group">
        <label class="form-label">Qty</label>
        <input type="number" id="ppQty" class="form-control" value="1" min="0.001" step="0.001">
      </div>
      <div class="form-group">
        <label class="form-label">Unit</label>
        <select id="ppUnit" class="form-control">
          <option value="">—</option>
          <?php foreach ($allUnits as $u): ?>
            <option value="<?= htmlspecialchars($u) ?>"><?= htmlspecialchars($u) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="form-group">
      <label class="form-label">Unit Price</label>
      <input type="number" id="ppPrice" class="form-control" value="0" min="0" step="0.0001">
    </div>
    <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:4px">
      <button class="btn btn-ghost" id="ppCancel">Cancel</button>
      <button class="btn btn-primary" id="ppAdd">Add Line</button>
    </div>
  </div>
</div>
<?php
require_once '../../includes/footer.php';
include_layout_footer_assets();
?>
<script>
// BASE is already declared in app.js (loaded via include_layout_footer_assets)
const AJAX = `${window.APP_BASE || ''}/modules/quotation/ajax_quotation.php`;

let currentPage = 1, currentSearch = '', currentCompany = 0, currentStatus = '';
let lineItems = [];
let editingId  = null;
let viewingId  = null;

/* ═══ FORMAT HELPERS ═══ */
const fmt  = n => parseFloat(n||0).toLocaleString('en',{minimumFractionDigits:2,maximumFractionDigits:2});
const esc  = s => { const d=document.createElement('div');d.textContent=s||'';return d.innerHTML; };
const r2   = n => Math.round(n*100)/100;

const STATUS_MAP = {
  draft:    {label:'Draft',    cls:'badge-gray'},
  sent:     {label:'Sent',     cls:'badge-blue'},
  accepted: {label:'Accepted', cls:'badge-green'},
  rejected: {label:'Rejected', cls:'badge-red'},
  expired:  {label:'Expired',  cls:'badge-orange'},
};
function statusBadge(s) {
  const m = STATUS_MAP[s] || {label:s, cls:'badge-gray'};
  return `<span class="badge ${m.cls}">${m.label}</span>`;
}

/* ═══ TABLE ═══ */
async function loadTable(page = 1) {
  currentPage = page;
  showTableLoading('qTbody', 9);
  const r = await apiGet(`${AJAX}?action=list&page=${page}&search=${encodeURIComponent(currentSearch)}&company_id=${currentCompany}&status=${currentStatus}`);
  const tbody = document.getElementById('qTbody');
  if (!r.success || !r.rows.length) {
    tbody.innerHTML = `<tr><td colspan="9" style="text-align:center;padding:30px;color:var(--text-3)">No quotations found.</td></tr>`;
    document.getElementById('qPagination').innerHTML = '';
    return;
  }
  tbody.innerHTML = r.rows.map(q => {
    const expired = q.valid_until && q.valid_until < new Date().toISOString().split('T')[0] && q.status === 'sent';
    const invBadge = q.invoice_id
      ? `<a href="${window.APP_BASE || ''}/modules/billing/index.php" style="color:var(--accent);font-size:11px">BILL #${q.invoice_id}</a>`
      : '—';
    return `<tr>
      <td>${q.id}</td>
      <td><strong>${esc(q.quote_no)}</strong></td>
      <td>${q.quote_date}</td>
      <td style="${expired?'color:var(--danger)':''}">${q.valid_until||'—'}</td>
      <td>${esc(q.company)}</td>
      <td style="text-align:right;font-weight:500">${fmt(q.total)}</td>
      <td>${statusBadge(q.status)}</td>
      <td>${invBadge}</td>
      <td>
        <div style="display:flex;gap:4px;flex-wrap:wrap">
          <button class="btn btn-xs btn-ghost" onclick="openView(${q.id})">View</button>
          <button class="btn btn-xs btn-ghost" onclick="openEdit(${q.id})">Edit</button>
          <a href="print_quote.php?id=${q.id}" target="_blank" class="btn btn-xs btn-ghost">🖨</a>
        </div>
      </td>
    </tr>`;
  }).join('');
  buildPagination('qPagination', r.total, r.per_page, r.page, loadTable);
}

/* filters – deferred so app.js globals (debounce, showTableLoading, etc.) are ready */
document.addEventListener('DOMContentLoaded', () => {
document.getElementById('srchQ').addEventListener('input', debounce(() => { currentSearch = document.getElementById('srchQ').value; loadTable(1); }));
document.getElementById('filterCompany').addEventListener('change', e => { currentCompany = e.target.value; loadTable(1); });
document.getElementById('filterStatus').addEventListener('change',  e => { currentStatus  = e.target.value; loadTable(1); });
}); /* end filters DOMContentLoaded */

/* ═══ LINE ITEMS ═══ */
function renderLines() {
  const tbody = document.getElementById('qLineBody');
  if (!lineItems.length) {
    tbody.innerHTML = `<tr><td colspan="6" style="text-align:center;padding:16px;color:var(--text-3)">No items. Click "+ From Product" or "+ Blank Line".</td></tr>`;
    return;
  }
  tbody.innerHTML = lineItems.map((it,i) => `
    <tr data-idx="${i}" style="border-top:1px solid var(--border)">
      <td style="padding:6px 8px"><input class="form-control li-desc" style="font-size:12px" value="${esc(it.description)}"></td>
      <td style="padding:6px 8px"><input type="number" class="form-control li-qty"   style="font-size:12px;text-align:right" value="${it.qty}"        min="0" step="0.001"></td>
      <td style="padding:6px 8px">
        <input type="text" class="form-control li-unit" style="font-size:12px" value="${esc(it.unit||'')}" list="unitList" placeholder="unit">
      </td>
      <td style="padding:6px 8px"><input type="number" class="form-control li-price" style="font-size:12px;text-align:right" value="${it.unit_price}" min="0" step="0.0001"></td>
      <td style="padding:6px 10px;text-align:right;font-weight:600;white-space:nowrap" class="li-total">${fmt(it.line_total)}</td>
      <td style="padding:4px">
        <button class="btn btn-xs btn-danger li-del" data-idx="${i}" style="min-width:26px">✕</button>
      </td>
    </tr>
    <tr data-note-idx="${i}" style="background:var(--surface-2)">
      <td colspan="6" style="padding:2px 8px 6px">
        <input class="form-control li-note" style="font-size:11px;color:var(--text-2)" value="${esc(it.note||'')}" placeholder="Note for this item (optional)…">
      </td>
    </tr>`).join('');
}

/* unit datalist */
document.addEventListener('DOMContentLoaded', () => {
  const dl = document.createElement('datalist'); dl.id = 'unitList';
  <?php foreach ($allUnits as $u): ?>
  dl.innerHTML += `<option value="<?= htmlspecialchars($u) ?>">`;
  <?php endforeach; ?>
  document.body.appendChild(dl);
});

document.addEventListener('DOMContentLoaded', () => { /* ← wraps all remaining top-level DOM calls */

document.getElementById('qLineBody').addEventListener('input', e => {
  const tr = e.target.closest('tr[data-idx]') || e.target.closest('tr[data-note-idx]');
  if (!tr) return;
  const i  = parseInt(tr.dataset.idx ?? tr.dataset.noteIdx);
  const it = lineItems[i];
  if (e.target.classList.contains('li-desc'))  it.description = e.target.value;
  if (e.target.classList.contains('li-qty'))   it.qty         = parseFloat(e.target.value)||0;
  if (e.target.classList.contains('li-unit'))  it.unit        = e.target.value;
  if (e.target.classList.contains('li-price')) it.unit_price  = parseFloat(e.target.value)||0;
  if (e.target.classList.contains('li-note'))  it.note        = e.target.value;
  if (!e.target.classList.contains('li-note')) {
    it.line_total = r2(it.qty * it.unit_price);
    const mainTr = document.querySelector(`tr[data-idx="${i}"]`);
    if (mainTr) mainTr.querySelector('.li-total').textContent = fmt(it.line_total);
    recalcTotals();
  }
});
document.getElementById('qLineBody').addEventListener('click', e => {
  if (e.target.classList.contains('li-del')) {
    lineItems.splice(parseInt(e.target.dataset.idx),1);
    renderLines(); recalcTotals();
  }
});

document.getElementById('addBlankLine').addEventListener('click', () => {
  lineItems.push({description:'',qty:1,unit:'',unit_price:0,line_total:0,note:''});
  renderLines();
  document.getElementById('qLineBody').querySelector('tr:last-child .li-desc')?.focus();
});

/* product picker */
document.getElementById('addFromProduct').addEventListener('click', () => {
  document.getElementById('ppProduct').value = '';
  document.getElementById('ppQty').value = 1;
  document.getElementById('ppPrice').value = 0;
  document.getElementById('ppUnit').value = '';
  document.getElementById('prodPickerModal').style.display = 'flex';
});
document.getElementById('ppCancel').addEventListener('click', () => { document.getElementById('prodPickerModal').style.display='none'; });
document.getElementById('ppAdd').addEventListener('click', () => {
  const name  = document.getElementById('ppProduct').value;
  const qty   = parseFloat(document.getElementById('ppQty').value)||1;
  const unit  = document.getElementById('ppUnit').value;
  const price = parseFloat(document.getElementById('ppPrice').value)||0;
  if (!name) { showToast('Select a product','error'); return; }
  lineItems.push({description:name, qty, unit, unit_price:price, line_total:r2(qty*price), note:''});
  renderLines(); recalcTotals();
  document.getElementById('prodPickerModal').style.display='none';
});

/* totals */
function recalcTotals() {
  const sub  = lineItems.reduce((s,it)=>s+(it.line_total||0),0);
  const disc = parseFloat(document.getElementById('qDiscount').value)||0;
  const taxP = parseFloat(document.getElementById('qTaxPct').value)||0;
  const after= Math.max(0,sub-disc);
  const tax  = r2(after*taxP/100);
  const tot  = r2(after+tax);
  document.getElementById('qDispSubtotal').textContent = fmt(sub);
  document.getElementById('qDispTax').textContent      = fmt(tax);
  document.getElementById('qDispTotal').textContent    = fmt(tot);
}
document.getElementById('qDiscount').addEventListener('input', recalcTotals);
document.getElementById('qTaxPct').addEventListener('input',   recalcTotals);

}); /* end main DOMContentLoaded — close before global function declarations */

/* ═══ OPEN / CLEAR FORM ═══ (global scope so inline onclick= handlers can reach them) ═══ */
async function openNew() {
  editingId = null;
  lineItems = [];
  renderLines(); recalcTotals();
  document.getElementById('qId').value        = '';
  document.getElementById('qCompany').value   = '';
  document.getElementById('qDate').value      = new Date().toISOString().split('T')[0];
  document.getElementById('qValidUntil').value= '';
  document.getElementById('qDiscount').value  = 0;
  document.getElementById('qTaxPct').value    = 0;
  document.getElementById('qNote').value      = '';
  document.getElementById('qTerms').value     = '';
  // fetch next number
  const r = await apiGet(`${AJAX}?action=next_no`);
  document.getElementById('qNo').value = r.no || '';
  document.getElementById('qModalTitle').textContent = 'New Quotation';
  document.getElementById('qModal').style.display = 'block';
}

async function openEdit(id) {
  const r = await apiGet(`${AJAX}?action=view&id=${id}`);
  if (!r.success) { showToast(r.error,'error'); return; }
  const q = r.quote;
  editingId = id;
  document.getElementById('qId').value          = id;
  document.getElementById('qCompany').value      = q.company_id;
  document.getElementById('qNo').value           = q.quote_no;
  document.getElementById('qDate').value         = q.quote_date;
  document.getElementById('qValidUntil').value   = q.valid_until || '';
  document.getElementById('qDiscount').value     = q.discount;
  document.getElementById('qTaxPct').value       = q.tax_pct;
  document.getElementById('qNote').value         = q.note || '';
  document.getElementById('qTerms').value        = q.terms || '';
  lineItems = r.items.map(it=>({description:it.description,qty:parseFloat(it.qty),unit:it.unit||'',unit_price:parseFloat(it.unit_price),line_total:parseFloat(it.line_total),note:it.note||''}));
  renderLines(); recalcTotals();
  document.getElementById('qModalTitle').textContent = `Edit Quotation ${q.quote_no}`;
  document.getElementById('qModal').style.display = 'block';
}

/* ═══ SAVE ═══ */
async function saveQuote(sendStatus) {
  const company = document.getElementById('qCompany').value;
  const date    = document.getElementById('qDate').value;
  if (!company) { showToast('Please select a party','error'); return; }
  if (!date)    { showToast('Date is required','error'); return; }
  if (!lineItems.length) { showToast('Add at least one line item','error'); return; }

  const fd = new FormData();
  fd.append('action','save');
  fd.append('id',           document.getElementById('qId').value||'0');
  fd.append('company_id',   company);
  fd.append('quote_no',     document.getElementById('qNo').value);
  fd.append('quote_date',   date);
  fd.append('valid_until',  document.getElementById('qValidUntil').value);
  fd.append('discount',     document.getElementById('qDiscount').value);
  fd.append('tax_pct',      document.getElementById('qTaxPct').value);
  fd.append('note',         document.getElementById('qNote').value);
  fd.append('terms',        document.getElementById('qTerms').value);
  fd.append('items',        JSON.stringify(lineItems));

  const r = await fetch(AJAX,{method:'POST',body:fd}).then(x=>x.json());
  if (!r.success) { showToast(r.error||'Error','error'); return; }

  // Update status if "send"
  if (sendStatus === 'sent') {
    const fd2 = new FormData();
    fd2.append('action','set_status'); fd2.append('id',r.id); fd2.append('status','sent');
    await fetch(AJAX,{method:'POST',body:fd2});
  }

  showToast('Quotation saved!','success');
  document.getElementById('qModal').style.display = 'none';
  loadTable(currentPage);
}

document.getElementById('qSaveDraftBtn').addEventListener('click', () => saveQuote('draft'));
document.getElementById('qSaveSendBtn').addEventListener('click',  () => saveQuote('sent'));

/* ═══ VIEW ═══ */
async function openView(id) {
  viewingId = id;
  const r = await apiGet(`${AJAX}?action=view&id=${id}`);
  if (!r.success) { showToast(r.error,'error'); return; }
  const q  = r.quote;
  const qv = document.getElementById('qViewModal');

  document.getElementById('qViewTitle').textContent = `${q.quote_no} — ${q.company}`;

  // Convert button visibility
  const canConvert = (q.status === 'accepted' || q.status === 'sent') && !r.invoice;
  document.getElementById('qViewConvert').style.display = canConvert ? '' : 'none';

  // Invoice link
  const invLine = r.invoice
    ? `<div style="margin-top:8px;padding:8px 12px;background:var(--surface-2);border-radius:6px;font-size:12px">
        Converted → <a href="${window.APP_BASE || ''}/modules/billing/index.php" style="color:var(--accent)">Invoice ${r.invoice.invoice_no}</a></div>` : '';

  // Items table
  const rows = r.items.map((it,i)=>`<tr style="border-top:1px solid var(--border)">
    <td style="padding:7px 10px">${i+1}</td>
    <td style="padding:7px 10px">${esc(it.description)}</td>
    <td style="padding:7px 10px;text-align:right">${parseFloat(it.qty).toLocaleString('en',{maximumFractionDigits:3})}</td>
    <td style="padding:7px 10px">${esc(it.unit||'')}</td>
    <td style="padding:7px 10px;text-align:right">${fmt(it.unit_price)}</td>
    <td style="padding:7px 10px;text-align:right;font-weight:600">${fmt(it.line_total)}</td>
  </tr>`).join('');

  document.getElementById('qViewBody').innerHTML = `
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-bottom:16px;font-size:12px">
      <div><div style="color:var(--text-3);margin-bottom:2px">Party</div><strong>${esc(q.company)}</strong></div>
      <div><div style="color:var(--text-3);margin-bottom:2px">Status</div>${statusBadge(q.status)}</div>
      <div><div style="color:var(--text-3);margin-bottom:2px">Quote Date</div>${q.quote_date}</div>
      <div><div style="color:var(--text-3);margin-bottom:2px">Valid Until</div>${q.valid_until||'—'}</div>
    </div>
    ${invLine}
    <table style="width:100%;border-collapse:collapse;font-size:12px;margin:12px 0">
      <thead><tr style="background:var(--surface-2)">
        <th style="padding:8px 10px;text-align:left">#</th>
        <th style="padding:8px 10px;text-align:left">Description</th>
        <th style="padding:8px 10px;text-align:right">Qty</th>
        <th style="padding:8px 10px">Unit</th>
        <th style="padding:8px 10px;text-align:right">Price</th>
        <th style="padding:8px 10px;text-align:right">Total</th>
      </tr></thead>
      <tbody>${rows}</tbody>
    </table>
    <div style="display:flex;justify-content:flex-end;margin-bottom:12px">
      <div style="width:220px;font-size:13px">
        <div style="display:flex;justify-content:space-between;padding:3px 0"><span style="color:var(--text-2)">Subtotal</span><span>${fmt(q.subtotal)}</span></div>
        ${parseFloat(q.discount)>0?`<div style="display:flex;justify-content:space-between;padding:3px 0"><span style="color:var(--text-2)">Discount</span><span>-${fmt(q.discount)}</span></div>`:''}
        ${parseFloat(q.tax_pct)>0?`<div style="display:flex;justify-content:space-between;padding:3px 0"><span style="color:var(--text-2)">Tax (${q.tax_pct}%)</span><span>${fmt(q.tax_amount)}</span></div>`:''}
        <div style="display:flex;justify-content:space-between;padding:6px 0;border-top:2px solid var(--border);margin-top:4px;font-weight:700;font-size:15px"><span>Total</span><span style="color:var(--accent)">${fmt(q.total)}</span></div>
      </div>
    </div>
    ${q.note?`<div style="font-size:12px;color:var(--text-2);margin-bottom:6px"><strong>Note:</strong> ${esc(q.note)}</div>`:''}
    ${q.terms?`<div style="font-size:12px;color:var(--text-2);padding:10px;background:var(--surface-2);border-radius:6px"><strong>Terms:</strong><br>${esc(q.terms)}</div>`:''}`;

  // Wire up view-modal buttons
  document.getElementById('qViewPrint').onclick     = () => window.open(`${window.APP_BASE || ''}/modules/quotation/print_quote.php?id=${id}`,'_blank');
  document.getElementById('qViewEdit').onclick      = () => { document.getElementById('qViewModal').style.display='none'; openEdit(id); };
  document.getElementById('qViewDuplicate').onclick = () => duplicateQuote(id);
  document.getElementById('qViewConvert').onclick   = () => convertToInvoice(id);
  document.getElementById('qViewDelete').onclick    = () => deleteQuote(id);

  // Status buttons
  document.querySelectorAll('.q-setstatus').forEach(btn => {
    btn.onclick = async () => {
      const fd = new FormData(); fd.append('action','set_status'); fd.append('id',id); fd.append('status',btn.dataset.status);
      const res = await fetch(AJAX,{method:'POST',body:fd}).then(x=>x.json());
      if (res.success) { showToast('Status updated','success'); openView(id); loadTable(currentPage); }
      else showToast(res.error,'error');
    };
  });

  qv.style.display = 'block';
}

/* ═══ ACTIONS ═══ */
async function convertToInvoice(id) {
  if (!confirm('Convert this quotation to an invoice? The quote will be marked accepted.')) return;
  const fd = new FormData(); fd.append('action','convert'); fd.append('quote_id',id);
  const r = await fetch(AJAX,{method:'POST',body:fd}).then(x=>x.json());
  if (!r.success) { showToast(r.error,'error'); return; }
  showToast(`Invoice ${r.invoice_no} created!`,'success');
  document.getElementById('qViewModal').style.display='none';
  loadTable(currentPage);
}

async function duplicateQuote(id) {
  const fd = new FormData(); fd.append('action','duplicate'); fd.append('id',id);
  const r = await fetch(AJAX,{method:'POST',body:fd}).then(x=>x.json());
  if (!r.success) { showToast(r.error,'error'); return; }
  showToast(`Duplicated as ${r.quote_no}!`,'success');
  document.getElementById('qViewModal').style.display='none';
  loadTable(1); openEdit(r.id);
}

async function deleteQuote(id) {
  if (!confirm('Delete this quotation? This cannot be undone.')) return;
  const fd = new FormData(); fd.append('action','delete'); fd.append('id',id);
  const r = await fetch(AJAX,{method:'POST',body:fd}).then(x=>x.json());
  if (!r.success) { showToast(r.error,'error'); return; }
  showToast('Deleted','success');
  document.getElementById('qViewModal').style.display='none';
  loadTable(currentPage);
}

/* ═══ MODAL CLOSE + BOOT ═══ */
document.addEventListener('DOMContentLoaded', () => {
  document.getElementById('btnNew').addEventListener('click', openNew);
  document.getElementById('qModalClose').addEventListener('click',  () => { document.getElementById('qModal').style.display='none'; });
  document.getElementById('qCancelBtn').addEventListener('click',   () => { document.getElementById('qModal').style.display='none'; });
  document.getElementById('qViewClose').addEventListener('click',   () => { document.getElementById('qViewModal').style.display='none'; });

  // Close on backdrop click
  ['qModal','qViewModal'].forEach(id => {
    document.getElementById(id).addEventListener('click', e => {
      if (e.target.id === id) document.getElementById(id).style.display='none';
    });
  });

  loadTable(1);
}); /* end modal/boot DOMContentLoaded */
</script>
<?php include_layout_footer_close(); ?>
