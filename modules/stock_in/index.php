<?php
require_once '../../includes/config.php';
require_once '../../includes/header.php';
include_layout_header('Stock In', 'stock_in');
?>

<div class="card">
  <div class="card-header">
    <span class="card-title">Stock In Manager</span>
    <a href="add.php" class="btn btn-primary btn-sm">+ New Stock In</a>
  </div>

  <div style="display:flex;align-items:center;gap:10px;margin-bottom:16px;flex-wrap:wrap">
    <div class="search-bar" style="max-width:300px;flex:1">
      <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <input type="text" id="searchInput" placeholder="Search by ID, date, MFG…">
    </div>
  </div>

  <div class="table-wrap">
    <table class="data-table" id="siTable">
      <thead><tr>
        <th>#</th>
        <th>Date</th>
        <th>Shift</th>
        <th>MFG</th>
        <th>Total Qty</th>
        <th>Action</th>
      </tr></thead>
      <tbody id="siTbody">
        <tr><td colspan="6"><div class="empty-state"><p>Loading…</p></div></td></tr>
      </tbody>
    </table>
  </div>
  <div class="pagination" id="siPagination"></div>
</div>

<!-- View Modal -->
<div id="viewModal" class="modal-backdrop" style="display:none">
  <div class="modal-box" style="max-width:680px;width:94%;text-align:left">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
      <h3 id="viewModalTitle">Stock In #</h3>
      <button onclick="document.getElementById('viewModal').style.display='none'"
        class="btn btn-ghost btn-sm">✕ Close</button>
    </div>
    <div id="viewModalBody"></div>
    <div style="margin-top:16px;display:flex;gap:8px">
      <button id="viewPrintBtn" class="btn btn-ghost btn-sm">🖨 Print</button>
    </div>
  </div>
</div>
<?php
require_once '../../includes/footer.php';
include_layout_footer_assets();
?>
<script>
// Inline fallback — app.js may not be parsed yet when loadTable() first runs
if (typeof showTableLoading === 'undefined') {
  function showTableLoading(tbodyId, colspan = 7) {
    const el = document.getElementById(tbodyId);
    if (el) el.innerHTML = `<tr><td colspan="${colspan}"><div class="table-loading"><div class="spinner"></div><span>Loading…</span></div></td></tr>`;
  }
  window.showTableLoading = showTableLoading;
}
// BASE is defined globally in app.js
let currentPage = 1;
let currentSearch = '';

async function loadTable(page = 1, search = '') {
  currentPage   = page;
  currentSearch = search;
  showTableLoading('siTbody', 7);
  const r = await apiGet(`${BASE}/modules/stock_in/ajax_stock_in.php?action=list&page=${page}&search=${encodeURIComponent(search)}`);
  const tbody = document.getElementById('siTbody');

  if (!r.success || !r.rows.length) {
    tbody.innerHTML = `<tr><td colspan="6"><div class="empty-state">
      <svg viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
      <p>No records found.</p></div></td></tr>`;
    document.getElementById('siPagination').innerHTML = '';
    return;
  }

  tbody.innerHTML = r.rows.map(row => {
    const qtyStr = Object.entries(row.total_qty || {})
      .map(([u,v]) => `<span class="badge badge-blue">${+v % 1 === 0 ? v : parseFloat(v).toFixed(3)} ${u}</span>`)
      .join(' ') || '—';
    return `<tr>
      <td><span class="badge badge-gray">${row.id}</span></td>
      <td>${row.date}</td>
      <td><span class="badge ${row.shift==='day'?'badge-orange':'badge-blue'}">${row.shift==='day'?'☀️ Day':'🌙 Night'}</span></td>
      <td>${row.mfg}</td>
      <td>${qtyStr}</td>
      <td class="table-actions">
        <button class="btn btn-xs btn-ghost btn-view" data-id="${row.id}">View</button>
        <a href="add.php?edit=${row.id}" class="btn btn-xs btn-ghost">Edit</a>
        <a href="print.php?id=${row.id}" target="_blank" class="btn btn-xs btn-ghost">🖨</a>
        <button class="btn btn-xs btn-danger btn-delete" data-id="${row.id}">Delete</button>
      </td>
    </tr>`;
  }).join('');

  buildPagination('siPagination', r.total, r.per_page, r.page,
    p => loadTable(p, currentSearch));
}

// Search
document.getElementById('searchInput').addEventListener('input',
  debounce(e => loadTable(1, e.target.value)));

// Actions
document.getElementById('siTbody').addEventListener('click', async e => {
  if (e.target.classList.contains('btn-delete')) {
    const id = e.target.dataset.id;
    confirmAction('Delete Stock In', `Delete record #${id}? This cannot be undone.`, async () => {
      const r = await apiPost(`${BASE}/modules/stock_in/ajax_stock_in.php`, { action:'delete', id });
      if (r.success) { showToast('Deleted.', 'success'); loadTable(currentPage, currentSearch); }
      else showToast(r.error || 'Error', 'error');
    });
  }

  if (e.target.classList.contains('btn-view')) {
    const id = e.target.dataset.id;
    const r  = await apiGet(`${BASE}/modules/stock_in/ajax_stock_in.php?action=view&id=${id}`);
    if (!r.success) { showToast('Error loading record', 'error'); return; }
    const h = r.header;
    document.getElementById('viewModalTitle').textContent = `Stock In #${h.id}`;

    const itemRows = r.items.map(i => `
      <tr>
        <td>${i.row_type === 'group' ? '<span class="badge badge-green">Group</span>' : '<span class="badge badge-blue">Single</span>'}</td>
        <td>${i.row_type === 'group' ? (i.group_name || '—') : (i.product_name || '—')}</td>
        <td>${i.qty || 0} ${i.qty_uom_name || ''}</td>
      </tr>`).join('');

    document.getElementById('viewModalBody').innerHTML = `
      <div class="grid-3" style="margin-bottom:14px;font-size:13px">
        <div><span style="color:var(--text-2)">Date:</span> <strong>${h.date}</strong></div>
        <div><span style="color:var(--text-2)">Shift:</span> <strong>${h.shift}</strong></div>
        <div><span style="color:var(--text-2)">MFG:</span> <strong>${h.mfg}</strong></div>
      </div>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Type</th><th>Product</th><th>Qty</th></tr></thead>
          <tbody>${itemRows}</tbody>
        </table>
      </div>`;

    document.getElementById('viewPrintBtn').onclick = () =>
      window.open(`${BASE}/modules/stock_in/print.php?id=${id}`, '_blank');
    document.getElementById('viewModal').style.display = 'flex';
  }
});

// Initialise after DOM + app.js are both ready
document.addEventListener('DOMContentLoaded', () => loadTable());
</script>
<?php include_layout_footer_close(); ?>
