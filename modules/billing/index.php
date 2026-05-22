<?php
require_once '../../includes/config.php';
require_once '../../includes/header.php';

$companies = db()->query("SELECT id, name FROM companies ORDER BY name")->fetchAll();
include_layout_header('Billing – Invoices', 'billing');
?>

<div class="page-header">
  <div>
    <h2 class="page-title">Invoices</h2>
    <p class="page-subtitle">Delivery-linked billing &amp; collection</p>
  </div>
  <div style="display:flex;gap:8px">
    <a href="statement.php" class="btn btn-ghost">Party Statement</a>
    <button class="btn btn-primary" id="btnNewInvoice">+ New Invoice</button>
  </div>
</div>

<!-- Filters -->
<div class="card" style="margin-bottom:14px">
  <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
    <div class="form-group" style="margin:0;flex:1;min-width:160px">
      <label class="form-label">Search</label>
      <input type="text" id="srchInv" class="form-control" placeholder="Invoice no, party…">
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
        <option value="sent">Sent / Unpaid</option>
        <option value="partial">Partial</option>
        <option value="paid">Paid</option>
        <option value="void">Void</option>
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
          <th>Invoice No</th>
          <th>Date</th>
          <th>Due Date</th>
          <th>Party</th>
          <th style="text-align:right">Total</th>
          <th style="text-align:right">Paid</th>
          <th style="text-align:right">Due</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="invTbody"></tbody>
    </table>
  </div>
</div>
<div class="pagination" id="invPagination"></div>

<!-- ════════ NEW / EDIT INVOICE MODAL ════════ -->
<div class="modal-backdrop" id="invModal" style="display:none">
  <div class="modal" style="max-width:820px;width:95vw">
    <div class="modal-header">
      <h3 class="modal-title" id="invModalTitle">New Invoice</h3>
      <button class="modal-close" id="invModalClose">✕</button>
    </div>
    <div class="modal-body">

      <input type="hidden" id="invId">
      <input type="hidden" id="invSoId">
      <input type="hidden" id="invCompanyId">

      <!-- SO Picker (only on new) -->
      <div id="soPicker">
        <div class="form-group">
          <label class="form-label">Select Delivery (Stock Out) *</label>
          <select id="soSelect" class="form-control">
            <option value="">— Pick a delivery —</option>
          </select>
        </div>
        <div id="soPickerHint" style="font-size:12px;color:var(--text-3);margin-top:-6px;margin-bottom:10px">
          Select a delivery to auto-populate items. Each delivery can have one invoice.
        </div>
      </div>

      <div id="invFormBody" style="display:none">
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;margin-bottom:12px">
          <div class="form-group">
            <label class="form-label">Invoice No *</label>
            <input type="text" id="invNo" class="form-control">
          </div>
          <div class="form-group">
            <label class="form-label">Invoice Date *</label>
            <input type="date" id="invDate" class="form-control">
          </div>
          <div class="form-group">
            <label class="form-label">Due Date</label>
            <input type="date" id="invDueDate" class="form-control">
          </div>
        </div>
        <div class="form-group" style="margin-bottom:12px">
          <label class="form-label">Party</label>
          <input type="text" id="invPartyDisplay" class="form-control" readonly style="background:var(--surface-2)">
        </div>

        <!-- Line items -->
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
          <label class="form-label" style="margin:0;font-weight:600">Line Items</label>
          <button type="button" class="btn btn-xs btn-ghost" id="addLineBtn">+ Add Line</button>
        </div>
        <div style="overflow-x:auto;-webkit-overflow-scrolling:touch;margin-bottom:12px">
          <table class="data-table" style="font-size:12px;min-width:480px">
            <thead>
              <tr>
                <th style="min-width:200px">Description</th>
                <th style="width:80px">Qty</th>
                <th style="width:70px">Unit</th>
                <th style="width:100px">Unit Price</th>
                <th style="width:90px;text-align:right">Total</th>
                <th style="width:36px"></th>
              </tr>
            </thead>
            <tbody id="lineItemsBody"></tbody>
          </table>
        </div>

        <!-- Totals -->
        <div style="display:flex;justify-content:flex-end;flex-wrap:wrap">
          <div style="width:100%;max-width:280px">
            <div style="display:grid;grid-template-columns:1fr 120px;gap:6px;align-items:center;font-size:13px">
              <span style="color:var(--text-2)">Subtotal</span>
              <span id="dispSubtotal" style="text-align:right;font-weight:500">0.00</span>

              <label class="form-label" style="margin:0">Discount</label>
              <input type="number" id="invDiscount" class="form-control" min="0" step="0.01" value="0" style="height:30px;font-size:12px;text-align:right">

              <label class="form-label" style="margin:0">Tax %</label>
              <input type="number" id="invTaxPct" class="form-control" min="0" max="100" step="0.01" value="0" style="height:30px;font-size:12px;text-align:right">

              <span style="color:var(--text-2)">Tax Amount</span>
              <span id="dispTax" style="text-align:right">0.00</span>

              <span style="font-weight:700;font-size:14px">Total</span>
              <span id="dispTotal" style="text-align:right;font-weight:700;font-size:14px;color:var(--accent)">0.00</span>
            </div>
          </div>
        </div>

        <div class="form-group" style="margin-top:12px">
          <label class="form-label">Note</label>
          <textarea id="invNote" class="form-control" rows="2"></textarea>
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" id="invCancelBtn">Cancel</button>
      <button class="btn btn-primary" id="invSaveBtn" style="display:none">Save Invoice</button>
    </div>
  </div>
</div>

<!-- ════════ PAYMENT MODAL ════════ -->
<div class="modal-backdrop" id="payModal" style="display:none">
  <div class="modal" style="max-width:480px">
    <div class="modal-header">
      <h3 class="modal-title">Record Payment</h3>
      <button class="modal-close" id="payModalClose">✕</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="payInvId">
      <div style="background:var(--surface-2);border-radius:6px;padding:10px 14px;margin-bottom:14px;font-size:13px">
        <div style="display:flex;justify-content:space-between">
          <span style="color:var(--text-2)">Invoice</span><strong id="payInvNo">—</strong>
        </div>
        <div style="display:flex;justify-content:space-between;margin-top:4px">
          <span style="color:var(--text-2)">Outstanding Due</span>
          <strong id="payDue" style="color:var(--danger)">0.00</strong>
        </div>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
        <div class="form-group">
          <label class="form-label">Payment Date *</label>
          <input type="date" id="payDate" class="form-control">
        </div>
        <div class="form-group">
          <label class="form-label">Amount *</label>
          <input type="number" id="payAmount" class="form-control" min="0.01" step="0.01">
        </div>
        <div class="form-group">
          <label class="form-label">Method</label>
          <select id="payMethod" class="form-control">
            <option value="cash">Cash</option>
            <option value="bank_transfer">Bank Transfer</option>
            <option value="cheque">Cheque</option>
            <option value="other">Other</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Reference / Cheque No</label>
          <input type="text" id="payRef" class="form-control">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Note</label>
        <input type="text" id="payNote" class="form-control">
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" id="payCancelBtn">Cancel</button>
      <button class="btn btn-primary" id="paySaveBtn">Save Payment</button>
    </div>
  </div>
</div>

<!-- ════════ VIEW INVOICE MODAL ════════ -->
<div class="modal-backdrop" id="viewModal" style="display:none">
  <div class="modal" style="max-width:700px;width:95vw">
    <div class="modal-header">
      <h3 class="modal-title" id="viewModalTitle">Invoice</h3>
      <div style="display:flex;gap:6px">
        <button class="btn btn-xs btn-ghost" id="viewPrintBtn">🖨 Print</button>
        <button class="btn btn-xs btn-ghost" id="viewAddPayBtn">+ Payment</button>
        <button class="btn btn-xs btn-danger" id="viewVoidBtn" style="display:none">Void</button>
        <button class="modal-close" id="viewModalClose">✕</button>
      </div>
    </div>
    <div class="modal-body" id="viewModalBody"></div>
  </div>
</div>
<?php
require_once '../../includes/footer.php';
include_layout_footer_assets();
?>
<script>
// BASE is already declared in app.js — do not redeclare here (causes SyntaxError)
const AJAX = `${window.APP_BASE || ''}/modules/billing/ajax_billing.php`;

/* ── state ── */
let currentPage = 1, currentSearch = '', currentCompany = 0, currentStatus = '';
let viewingInvId = null;

/* ── load table ── */
async function loadTable(page = 1) {
  currentPage = page;
  showTableLoading('invTbody', 10);
  const r = await apiGet(`${AJAX}?action=list&page=${page}&search=${encodeURIComponent(currentSearch)}&company_id=${currentCompany}&status=${currentStatus}`);
  const tbody = document.getElementById('invTbody');
  if (!r.success || !r.rows.length) {
    tbody.innerHTML = `<tr><td colspan="10" style="text-align:center;padding:30px;color:var(--text-3)">No invoices found.</td></tr>`;
    document.getElementById('invPagination').innerHTML = '';
    return;
  }
  tbody.innerHTML = r.rows.map(row => {
    const statusBadge = statusBadgeHtml(row.status);
    const dueVal = parseFloat(row.due) || 0;
    const due = dueVal > 0 ? `<span style="color:var(--danger);font-weight:600">${fmt(dueVal)}</span>` : `<span style="color:var(--success)">0.00</span>`;
    const canVoid = row.status !== 'void' && row.status !== 'paid';
    return `<tr>
      <td>${row.id}</td>
      <td><strong>${esc(row.invoice_no)}</strong><div style="font-size:11px;color:var(--text-3)">${row.so_invoice ? 'Del: '+esc(row.so_invoice) : row.quote_no_ref ? 'Quote: '+esc(row.quote_no_ref) : ''}</div></td>
      <td>${row.invoice_date}</td>
      <td>${row.due_date||'—'}</td>
      <td>${esc(row.company)}</td>
      <td style="text-align:right;font-weight:500">${fmt(row.total)}</td>
      <td style="text-align:right;color:var(--success)">${fmt(row.paid)}</td>
      <td style="text-align:right">${due}</td>
      <td>${statusBadge}</td>
      <td>
        <div style="display:flex;gap:4px">
          <button class="btn btn-xs btn-ghost" onclick="openView(${row.id})">View</button>
          ${canVoid && dueVal > 0 ? `<button class="btn btn-xs btn-primary" onclick="openPayModal(${row.id},'${esc(row.invoice_no)}',${dueVal})">Pay</button>` : ''}
          ${canVoid ? `<button class="btn btn-xs btn-ghost" onclick="voidInvoice(${row.id})">Void</button>` : ''}
          <a href="print_invoice.php?id=${row.id}" target="_blank" class="btn btn-xs btn-ghost">🖨</a>
        </div>
      </td>
    </tr>`;
  }).join('');
  buildPagination('invPagination', r.total, r.per_page, r.page, loadTable);
}

function statusBadgeHtml(s) {
  const map = {draft:'badge-gray',sent:'badge-blue',partial:'badge-yellow',paid:'badge-green',void:'badge-red'};
  return `<span class="badge ${map[s]||'badge-gray'}">${s}</span>`;
}
function fmt(n) { return parseFloat(n).toLocaleString('en', {minimumFractionDigits:2,maximumFractionDigits:2}); }
function esc(s) { const d=document.createElement('div');d.textContent=s||'';return d.innerHTML; }

/* ── filters – deferred so app.js globals are ready ── */
document.addEventListener('DOMContentLoaded', () => {
  const srch = document.getElementById('srchInv');
  srch.addEventListener('input', debounce(() => { currentSearch = srch.value; loadTable(1); }));
  document.getElementById('filterCompany').addEventListener('change', e => { currentCompany = e.target.value; loadTable(1); });
  document.getElementById('filterStatus').addEventListener('change', e => { currentStatus = e.target.value; loadTable(1); });
}); /* end filters DOMContentLoaded */

/* ══════════════════════════════════════════
   NEW INVOICE FLOW
════════════════════════════════════════════ */
let lineItems = [];
let prefillData = null;

async function openNewInvoice() {
  clearInvoiceForm();
  document.getElementById('invModalTitle').textContent = 'New Invoice';
  document.getElementById('soPicker').style.display = '';
  document.getElementById('invFormBody').style.display = 'none';
  document.getElementById('invSaveBtn').style.display = 'none';

  // Load unlinked stock outs
  const r = await apiGet(`${window.APP_BASE || ""}/modules/stock_out/ajax_stock_out.php?action=list&page=1&per_page=200&unbilled=1`);
  const sel = document.getElementById('soSelect');
  sel.innerHTML = '<option value="">— Pick a delivery —</option>';
  if (r.success) {
    r.rows.forEach(row => {
      const opt = document.createElement('option');
      opt.value = row.id;
      opt.textContent = `${row.invoice||'#'+row.id}  |  ${row.company}  |  ${row.date}`;
      sel.appendChild(opt);
    });
  }
  openModal('invModal');
}

document.addEventListener('DOMContentLoaded', () => { /* ← wraps all remaining top-level DOM calls */

document.getElementById('soSelect').addEventListener('change', async function() {
  const soId = parseInt(this.value);
  if (!soId) { document.getElementById('invFormBody').style.display='none'; document.getElementById('invSaveBtn').style.display='none'; return; }

  const r = await apiGet(`${AJAX}?action=prefill&stock_out_id=${soId}`);
  if (!r.success) { showToast(r.error,'error'); return; }

  if (r.existing_invoice_id) {
    if (!confirm(`This delivery already has invoice #${r.existing_invoice_id}. Do you want to view it instead?`)) return;
    openView(r.existing_invoice_id); closeModal('invModal'); return;
  }

  prefillData = r;
  document.getElementById('invId').value = '';
  document.getElementById('invSoId').value = soId;
  document.getElementById('invCompanyId').value = r.header.company_id;
  document.getElementById('invNo').value = r.next_no;
  document.getElementById('invDate').value = r.header.date;
  document.getElementById('invPartyDisplay').value = r.header.company;

  lineItems = r.lines.map((l,i) => ({...l, id: i}));
  renderLineItems();
  recalcTotals();
  document.getElementById('invFormBody').style.display = '';
  document.getElementById('invSaveBtn').style.display = '';
});

function clearInvoiceForm() {
  ['invId','invSoId','invCompanyId','invNo','invDate','invDueDate','invPartyDisplay','invNote'].forEach(id => {
    const el = document.getElementById(id); if (el) el.value = '';
  });
  document.getElementById('invDiscount').value = 0;
  document.getElementById('invTaxPct').value = 0;
  lineItems = [];
  renderLineItems();
  recalcTotals();
}

function renderLineItems() {
  const tbody = document.getElementById('lineItemsBody');
  if (!lineItems.length) {
    tbody.innerHTML = `<tr><td colspan="6" style="text-align:center;padding:14px;color:var(--text-3);font-size:12px">No items. Click "+ Add Line".</td></tr>`;
    return;
  }
  tbody.innerHTML = lineItems.map((it,i) => `
    <tr data-idx="${i}">
      <td><input type="text" class="form-control li-desc" value="${esc(it.description)}" style="font-size:12px"></td>
      <td><input type="number" class="form-control li-qty" value="${it.qty}" min="0" step="0.001" style="font-size:12px;text-align:right"></td>
      <td><input type="text" class="form-control li-unit" value="${esc(it.unit||'')}" style="font-size:12px"></td>
      <td><input type="number" class="form-control li-price" value="${it.unit_price}" min="0" step="0.0001" style="font-size:12px;text-align:right"></td>
      <td style="text-align:right;font-weight:500;padding-right:8px" class="li-total">${fmt(it.line_total)}</td>
      <td><button type="button" class="btn btn-xs btn-danger li-del" data-idx="${i}">✕</button></td>
    </tr>`).join('');
}

document.getElementById('lineItemsBody').addEventListener('input', e => {
  const tr = e.target.closest('tr[data-idx]'); if (!tr) return;
  const i = parseInt(tr.dataset.idx);
  const it = lineItems[i];
  if (e.target.classList.contains('li-desc'))  it.description = e.target.value;
  if (e.target.classList.contains('li-qty'))   it.qty = parseFloat(e.target.value)||0;
  if (e.target.classList.contains('li-unit'))  it.unit = e.target.value;
  if (e.target.classList.contains('li-price')) it.unit_price = parseFloat(e.target.value)||0;
  it.line_total = round2(it.qty * it.unit_price);
  tr.querySelector('.li-total').textContent = fmt(it.line_total);
  recalcTotals();
});

document.getElementById('lineItemsBody').addEventListener('click', e => {
  if (e.target.classList.contains('li-del')) {
    lineItems.splice(parseInt(e.target.dataset.idx), 1);
    renderLineItems(); recalcTotals();
  }
});

document.getElementById('addLineBtn').addEventListener('click', () => {
  lineItems.push({so_item_id:null,description:'',qty:1,unit:'',unit_price:0,line_total:0,id:Date.now()});
  renderLineItems();
  document.getElementById('lineItemsBody').lastElementChild?.querySelector('.li-desc')?.focus();
});

document.getElementById('invDiscount').addEventListener('input', recalcTotals);
document.getElementById('invTaxPct').addEventListener('input', recalcTotals);

function recalcTotals() {
  const subtotal = lineItems.reduce((s,it) => s + (it.line_total||0), 0);
  const discount = parseFloat(document.getElementById('invDiscount').value)||0;
  const taxPct   = parseFloat(document.getElementById('invTaxPct').value)||0;
  const afterDisc = Math.max(0, subtotal - discount);
  const tax       = round2(afterDisc * taxPct / 100);
  const total     = round2(afterDisc + tax);
  document.getElementById('dispSubtotal').textContent = fmt(subtotal);
  document.getElementById('dispTax').textContent = fmt(tax);
  document.getElementById('dispTotal').textContent = fmt(total);
}

function round2(n) { return Math.round(n * 100) / 100; }

/* ── save invoice ── */
document.getElementById('invSaveBtn').addEventListener('click', async () => {
  const btn = document.getElementById('invSaveBtn');
  btn.disabled = true; btn.textContent = 'Saving…';
  try {
    const payload = new FormData();
    payload.append('action', 'save');
    payload.append('id',           document.getElementById('invId').value||'0');
    payload.append('stock_out_id', document.getElementById('invSoId').value);
    payload.append('company_id',   document.getElementById('invCompanyId').value);
    payload.append('invoice_no',   document.getElementById('invNo').value);
    payload.append('invoice_date', document.getElementById('invDate').value);
    payload.append('due_date',     document.getElementById('invDueDate').value);
    payload.append('discount',     document.getElementById('invDiscount').value);
    payload.append('tax_pct',      document.getElementById('invTaxPct').value);
    payload.append('note',         document.getElementById('invNote').value);
    payload.append('items',        JSON.stringify(lineItems));

    const r = await fetch(AJAX, {method:'POST', body:payload}).then(x=>x.json());
    if (!r.success) { showToast(r.error||'Error','error'); return; }
    showToast('Invoice saved!','success');
    closeModal('invModal');
    loadTable(currentPage);
  } finally { btn.disabled=false; btn.textContent='Save Invoice'; }
});

/* ══════════════════════════════════════════
   VIEW INVOICE
════════════════════════════════════════════ */
async function openView(id) {
  viewingInvId = id;
  const r = await apiGet(`${AJAX}?action=view&id=${id}`);
  if (!r.success) { showToast(r.error,'error'); return; }
  const inv = r.invoice;
  document.getElementById('viewModalTitle').textContent = `Invoice ${inv.invoice_no}`;
  document.getElementById('viewPrintBtn').onclick = () => window.open(`${window.APP_BASE || ""}/modules/billing/print_invoice.php?id=${id}`, '_blank');
  document.getElementById('viewAddPayBtn').onclick = () => { closeModal('viewModal'); openPayModal(id, inv.invoice_no, inv.due); };
  const voidBtn = document.getElementById('viewVoidBtn');
  if (inv.status !== 'void' && inv.status !== 'paid') {
    voidBtn.style.display = '';
    voidBtn.onclick = () => { closeModal('viewModal'); voidInvoice(id); };
  } else {
    voidBtn.style.display = 'none';
  }

  const itemsHtml = r.items.map(it => `
    <tr>
      <td>${esc(it.description)}</td>
      <td style="text-align:right">${parseFloat(it.qty).toLocaleString()}</td>
      <td>${esc(it.unit||'')}</td>
      <td style="text-align:right">${fmt(it.unit_price)}</td>
      <td style="text-align:right;font-weight:500">${fmt(it.line_total)}</td>
    </tr>`).join('');

  const pmtsHtml = r.payments.length ? r.payments.map(p => `
    <tr>
      <td>${p.payment_date}</td>
      <td>${esc(p.method.replace('_',' '))}</td>
      <td>${esc(p.reference||'—')}</td>
      <td style="text-align:right;color:var(--success);font-weight:600">${fmt(p.amount)}</td>
      <td>
        <button class="btn btn-xs btn-danger" onclick="deletePayment(${p.id},${id})">✕</button>
      </td>
    </tr>`).join('') : `<tr><td colspan="5" style="text-align:center;color:var(--text-3);padding:10px">No payments yet</td></tr>`;

  document.getElementById('viewModalBody').innerHTML = `
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:14px;font-size:13px">
      <div><span style="color:var(--text-3)">Party</span><br><strong>${esc(inv.company)}</strong></div>
      <div><span style="color:var(--text-3)">Status</span><br>${statusBadgeHtml(inv.status)}</div>
      <div><span style="color:var(--text-3)">Invoice Date</span><br>${inv.invoice_date}</div>
      <div><span style="color:var(--text-3)">Due Date</span><br>${inv.due_date||'—'}</div>
    </div>
    <h4 style="font-size:12px;font-weight:600;text-transform:uppercase;color:var(--text-3);margin-bottom:6px">Line Items</h4>
    <table class="data-table" style="font-size:12px;margin-bottom:14px">
      <thead><tr><th>Description</th><th style="text-align:right">Qty</th><th>Unit</th><th style="text-align:right">Price</th><th style="text-align:right">Total</th></tr></thead>
      <tbody>${itemsHtml}</tbody>
    </table>
    <div style="display:flex;justify-content:flex-end;margin-bottom:14px">
      <div style="width:240px;font-size:13px">
        <div style="display:flex;justify-content:space-between;padding:3px 0"><span style="color:var(--text-2)">Subtotal</span><span>${fmt(inv.subtotal)}</span></div>
        ${parseFloat(inv.discount)>0?`<div style="display:flex;justify-content:space-between;padding:3px 0"><span style="color:var(--text-2)">Discount</span><span>-${fmt(inv.discount)}</span></div>`:''}
        ${parseFloat(inv.tax_pct)>0?`<div style="display:flex;justify-content:space-between;padding:3px 0"><span style="color:var(--text-2)">Tax (${inv.tax_pct}%)</span><span>${fmt(inv.tax_amount)}</span></div>`:''}
        <div style="display:flex;justify-content:space-between;padding:5px 0;border-top:1px solid var(--border);margin-top:4px;font-weight:700;font-size:14px"><span>Total</span><span style="color:var(--accent)">${fmt(inv.total)}</span></div>
        <div style="display:flex;justify-content:space-between;padding:3px 0"><span style="color:var(--success)">Paid</span><span style="color:var(--success)">${fmt(inv.paid)}</span></div>
        <div style="display:flex;justify-content:space-between;padding:3px 0;font-weight:600"><span style="color:var(--danger)">Balance Due</span><span style="color:var(--danger)">${fmt(inv.due)}</span></div>
      </div>
    </div>
    <h4 style="font-size:12px;font-weight:600;text-transform:uppercase;color:var(--text-3);margin-bottom:6px">Payment History</h4>
    <table class="data-table" style="font-size:12px">
      <thead><tr><th>Date</th><th>Method</th><th>Reference</th><th style="text-align:right">Amount</th><th></th></tr></thead>
      <tbody>${pmtsHtml}</tbody>
    </table>`;
  openModal('viewModal');
}

async function deletePayment(pid, invId) {
  if (!confirm('Delete this payment?')) return;
  const fd = new FormData(); fd.append('action','delete_payment'); fd.append('id',pid);
  const r = await fetch(AJAX,{method:'POST',body:fd}).then(x=>x.json());
  if (!r.success) { showToast(r.error,'error'); return; }
  showToast('Payment deleted','success');
  openView(invId); // refresh
  loadTable(currentPage);
}

/* ══════════════════════════════════════════
   PAYMENT MODAL
════════════════════════════════════════════ */
function openPayModal(invId, invNo, due) {
  document.getElementById('payInvId').value  = invId;
  document.getElementById('payInvNo').textContent = invNo;
  document.getElementById('payDue').textContent   = fmt(due);
  document.getElementById('payAmount').value = due > 0 ? due : '';
  document.getElementById('payDate').value   = new Date().toISOString().split('T')[0];
  document.getElementById('payRef').value    = '';
  document.getElementById('payNote').value   = '';
  openModal('payModal');
}

document.getElementById('paySaveBtn').addEventListener('click', async () => {
  const btn = document.getElementById('paySaveBtn');
  btn.disabled=true; btn.textContent='Saving…';
  try {
    const fd = new FormData();
    fd.append('action','add_payment');
    fd.append('invoice_id',   document.getElementById('payInvId').value);
    fd.append('payment_date', document.getElementById('payDate').value);
    fd.append('amount',       document.getElementById('payAmount').value);
    fd.append('method',       document.getElementById('payMethod').value);
    fd.append('reference',    document.getElementById('payRef').value);
    fd.append('note',         document.getElementById('payNote').value);
    const r = await fetch(AJAX,{method:'POST',body:fd}).then(x=>x.json());
    if (!r.success) { showToast(r.error,'error'); return; }
    showToast('Payment recorded!','success');
    closeModal('payModal');
    loadTable(currentPage);
    if (viewingInvId === parseInt(document.getElementById('payInvId').value)) openView(viewingInvId);
  } finally { btn.disabled=false; btn.textContent='Save Payment'; }
});

/* ── void invoice ── */
async function voidInvoice(id) {
  if (!confirm('Void this invoice? This cannot be undone.')) return;
  const fd = new FormData(); fd.append('action','void'); fd.append('id',id);
  const r = await fetch(AJAX,{method:'POST',body:fd}).then(x=>x.json());
  if (!r.success) { showToast(r.error||'Error','error'); return; }
  showToast('Invoice voided','success');
  loadTable(currentPage);
}

/* ── modal helpers ── */
function openModal(id)  { document.getElementById(id).style.display='flex'; }
function closeModal(id) { document.getElementById(id).style.display='none'; }

document.getElementById('btnNewInvoice').addEventListener('click', openNewInvoice);
['invModal','invModalClose','invCancelBtn'].forEach(id => {
  const el = document.getElementById(id);
  if (el) el.addEventListener('click', e => {
    if (e.target.id===id || e.target.id==='invModalClose' || e.target.id==='invCancelBtn')
      closeModal('invModal');
  });
});
document.getElementById('payModalClose').addEventListener('click', () => closeModal('payModal'));
document.getElementById('payCancelBtn').addEventListener('click', () => closeModal('payModal'));
document.getElementById('viewModalClose').addEventListener('click', () => closeModal('viewModal'));

loadTable(1);

// Auto-open from Stock Out "🧾 Bill" button: ?so_id=N
const _urlSoId = new URLSearchParams(window.location.search).get('so_id');
if (_urlSoId) {
  openNewInvoice().then(() => {
    const waitForOpts = setInterval(() => {
      const sel   = document.getElementById('soSelect');
      const found = Array.from(sel.options).find(o => o.value == _urlSoId);
      if (found) {
        sel.value = _urlSoId;
        sel.dispatchEvent(new Event('change'));
        clearInterval(waitForOpts);
      }
    }, 120);
    setTimeout(() => clearInterval(waitForOpts), 4000);
  });
}
}); /* end DOMContentLoaded */
</script>
<?php include_layout_footer_close(); ?>
