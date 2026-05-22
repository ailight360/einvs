<?php
require_once '../../includes/config.php';
require_once '../../includes/header.php';
include_layout_header('Resin', 'resin');

$sources = get_dropdown('sources');

/* ── Resin columns definition ── */
$resinCols = [
    'pp'    => 'PP',
    'lldpe' => 'LLDPE',
    'hdpe'  => 'HDPE',
    'fg_pp' => 'FG PP',
    'tpt'   => 'TPT',
    'cc'    => 'CC',
];
$BAG_KG = 25; /* 1 bag = 25 kg */
?>

<div class="tabs-wrapper" data-tab-group="resin"><div class="tabs">
    <button class="tab-btn active" data-tab="entry">Data Entry</button>
    <button class="tab-btn"        data-tab="records">Records</button>
    <button class="tab-btn"        data-tab="summary">Summary</button>
</div>

<!-- ════════════════════════════════════════════════════════════
     TAB 1 — Data Entry
═════════════════════════════════════════════════════════════ -->
<div class="tab-panel active" id="tab-entry" data-tab-panel="entry">
<div class="card">
    <div class="card-header">
        <span class="card-title" id="resinFormTitle">New Resin Entry</span>
    </div>
    <form id="resinForm">
        <input type="hidden" id="resinEditId">

        <div class="grid-4-resin" style="margin-bottom:18px">
            <div class="form-group">
                <label class="form-label">Date *</label>
                <input type="date" id="resinDate" class="form-control" required value="<?= date('Y-m-d') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Shift *</label>
                <select id="resinShift" class="form-control">
                    <option value="day">☀️ Day</option>
                    <option value="night">🌙 Night</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Transaction *</label>
                <select id="resinTxn" class="form-control">
                    <option value="in">📥 In</option>
                    <option value="out">📤 Out</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Source</label>
                <select id="resinSource" class="form-control">
                    <option value="">— Select —</option>
                    <?php foreach ($sources as $s): ?>
                        <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['value']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <!-- Resin qty inputs -->
        <div class="grid-3" style="margin-bottom:18px" id="resinInputs">
            <?php foreach ($resinCols as $col => $label): ?>
            <div class="form-group">
                <label class="form-label"><?= $label ?> <span style="color:var(--text-3);font-size:10px">(Bags)</span></label>
                <input type="number" id="resin_<?= $col ?>" class="form-control resin-qty-input"
                       data-col="<?= $col ?>" min="0" step="0.001" placeholder="0">
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Live total row -->
        <div class="totals-bar" style="margin-bottom:18px">
            <div class="total-item">
                <span class="total-label">Total Bags</span>
                <span class="total-value" id="resinTotalBags">0</span>
            </div>
            <div class="total-item" style="margin-left:20px">
                <span class="total-label">Total KGs</span>
                <span class="total-value" id="resinTotalKgs">0</span>
            </div>
            <span style="font-size:11px;color:var(--text-3);margin-left:auto">1 Bag = <?= $BAG_KG ?> KG</span>
        </div>

        <div style="display:flex;gap:10px">
            <button type="submit" class="btn btn-primary" id="resinSaveBtn">Save Entry</button>
            <button type="button" class="btn btn-ghost"   id="resinClearBtn">Clear</button>
        </div>
    </form>
</div>
</div><!-- /tab-entry -->

<!-- ════════════════════════════════════════════════════════════
     TAB 2 — Records Table
═════════════════════════════════════════════════════════════ -->
<div class="tab-panel" id="tab-records" data-tab-panel="records">
<div class="card">
    <div class="card-header">
        <span class="card-title">Resin Records</span>
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
            <div class="search-bar">
                <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" id="resinSearch" placeholder="Search…">
            </div>
            <select id="resinFilterTxn" class="form-control" style="width:140px">
                <option value="">All Transactions</option>
                <option value="in">In only</option>
                <option value="out">Out only</option>
            </select>
        </div>
    </div>

    <div class="table-wrap" style="overflow-x:auto">
        <table class="data-table" id="resinTable" style="min-width:900px">
            <thead><tr>
                <th>Date</th>
                <th>Shift</th>
                <th>Txn</th>
                <th>Source</th>
                <?php foreach ($resinCols as $label): ?>
                    <th style="text-align:right"><?= $label ?></th>
                <?php endforeach; ?>
                <th style="text-align:right">Bags</th>
                <th style="text-align:right">KGs</th>
                <th>Action</th>
            </tr></thead>
            <tbody id="resinTbody">
                <tr><td colspan="<?= 8 + count($resinCols) ?>">
                    <div class="empty-state"><p>Loading…</p></div>
                </td></tr>
            </tbody>
        </table>
    </div>
    <div class="pagination" id="resinPagination"></div>
</div>
</div><!-- /tab-records -->

<!-- ════════════════════════════════════════════════════════════
     TAB 3 — Summary
═════════════════════════════════════════════════════════════ -->
<div class="tab-panel" id="tab-summary" data-tab-panel="summary">
<div class="card">
    <div class="card-header">
        <span class="card-title">Resin Balance Summary</span>
        <button class="btn btn-ghost btn-sm" id="refreshSummary">↻ Refresh</button>
    </div>
    <div id="summaryContent">
        <div class="empty-state"><p>Click Refresh to load.</p></div>
    </div>
</div>
</div><!-- /tab-summary --></div><!-- /tabs-wrapper -->

<?php
require_once '../../includes/footer.php';
include_layout_footer_assets();
?>

<script>
// BASE is defined globally in app.js
const BAG_KG   = <?= $BAG_KG ?>;
const resinCols = <?= json_encode(array_keys($resinCols)) ?>;
const resinLabels = <?= json_encode($resinCols) ?>;
let rPage = 1, rSearch = '', rTxn = '';

/* ── Live bag/kg totals ──────────────────────────────────── */
function recalcResinTotals() {
    let bags = 0;
    document.querySelectorAll('.resin-qty-input').forEach(inp => {
        bags += parseFloat(inp.value || 0) || 0;
    });
    document.getElementById('resinTotalBags').textContent = bags % 1 === 0 ? bags : bags.toFixed(3);
    document.getElementById('resinTotalKgs').textContent  = (bags * BAG_KG) % 1 === 0
        ? bags * BAG_KG : (bags * BAG_KG).toFixed(3);
}
document.querySelectorAll('.resin-qty-input').forEach(i =>
    i.addEventListener('input', recalcResinTotals));

/* ── Tab switching ──────────────────────────────────────── */
document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
        btn.classList.add('active');
        const target = btn.dataset.tab;
        document.getElementById('tab-' + target).classList.add('active');
        if (target === 'records') loadResinTable();
        if (target === 'summary') loadSummary();
    });
});

/* ── Save / Update ──────────────────────────────────────── */
document.getElementById('resinForm').addEventListener('submit', async e => {
    e.preventDefault();
    const id      = document.getElementById('resinEditId').value;
    const payload = {
        action:    id ? 'update' : 'save',
        id,
        date:      document.getElementById('resinDate').value,
        shift:     document.getElementById('resinShift').value,
        transaction: document.getElementById('resinTxn').value,
        source_id: document.getElementById('resinSource').value,
    };
    resinCols.forEach(col => {
        payload[col] = document.getElementById('resin_' + col)?.value || 0;
    });

    const btn = document.getElementById('resinSaveBtn');
    btn.disabled = true; btn.textContent = 'Saving…';
    const r = await apiPost(`${BASE}/modules/resin/ajax_resin.php`, payload);
    btn.disabled = false; btn.textContent = 'Save Entry';

    if (r.success) {
        showToast(id ? 'Updated!' : 'Saved!', 'success');
        clearResinForm();
    } else showToast(r.error || 'Error', 'error');
});

function clearResinForm() {
    document.getElementById('resinEditId').value = '';
    document.getElementById('resinDate').value   = new Date().toISOString().slice(0,10);
    document.getElementById('resinShift').selectedIndex  = 0;
    document.getElementById('resinTxn').selectedIndex    = 0;
    document.getElementById('resinSource').selectedIndex = 0;
    resinCols.forEach(col => { document.getElementById('resin_' + col).value = ''; });
    recalcResinTotals();
    document.getElementById('resinFormTitle').textContent = 'New Resin Entry';
    document.getElementById('resinSaveBtn').textContent   = 'Save Entry';
}
document.getElementById('resinClearBtn').addEventListener('click', clearResinForm);

/* ── Load records table ─────────────────────────────────── */
async function loadResinTable(page = 1) {
    rPage = page;
    rSearch = document.getElementById('resinSearch').value;
    rTxn    = document.getElementById('resinFilterTxn').value;
    showTableLoading('resinTbody', 8 + resinCols.length);

    const r = await apiGet(
        `${BASE}/modules/resin/ajax_resin.php?action=list&page=${page}&search=${encodeURIComponent(rSearch)}&txn=${rTxn}`);
    const tbody = document.getElementById('resinTbody');
    const colCount = 8 + resinCols.length;

    if (!r.success || !r.rows.length) {
        tbody.innerHTML = `<tr><td colspan="${colCount}">
            <div class="empty-state"><p>No records found.</p></div></td></tr>`;
        document.getElementById('resinPagination').innerHTML = '';
        return;
    }

    tbody.innerHTML = r.rows.map(row => {
        const colCells = resinCols.map(col =>
            `<td style="text-align:right;font-family:var(--font-mono)">${row[col] > 0 ? row[col] : '—'}</td>`
        ).join('');
        const txnBadge = row.transaction === 'in'
            ? '<span class="badge badge-green">📥 In</span>'
            : '<span class="badge badge-red">📤 Out</span>';
        const shiftBadge = row.shift === 'day'
            ? '<span class="badge badge-orange">☀️ Day</span>'
            : '<span class="badge badge-blue">🌙 Night</span>';
        return `<tr>
            <td>${row.date}</td>
            <td>${shiftBadge}</td>
            <td>${txnBadge}</td>
            <td>${row.source_name || '—'}</td>
            ${colCells}
            <td style="text-align:right;font-weight:600;font-family:var(--font-mono)">${row.bags || 0}</td>
            <td style="text-align:right;font-weight:600;font-family:var(--font-mono)">${row.kgs  || 0}</td>
            <td class="table-actions">
                <button class="btn btn-xs btn-ghost btn-resin-edit"   data-id="${row.id}">Edit</button>
                <button class="btn btn-xs btn-danger btn-resin-delete" data-id="${row.id}">Delete</button>
            </td>
        </tr>`;
    }).join('');

    buildPagination('resinPagination', r.total, r.per_page, r.page, p => loadResinTable(p));
}

/* Table actions */
document.getElementById('resinTbody').addEventListener('click', async e => {
    if (e.target.classList.contains('btn-resin-delete')) {
        const id = e.target.dataset.id;
        confirmAction('Delete Record', `Delete resin record #${id}?`, async () => {
            const r = await apiPost(`${BASE}/modules/resin/ajax_resin.php`, { action:'delete', id });
            if (r.success) { showToast('Deleted.', 'success'); loadResinTable(rPage); }
            else showToast(r.error || 'Error', 'error');
        });
    }
    if (e.target.classList.contains('btn-resin-edit')) {
        const id = e.target.dataset.id;
        const r  = await apiGet(`${BASE}/modules/resin/ajax_resin.php?action=view&id=${id}`);
        if (!r.success) { showToast('Error', 'error'); return; }
        const rec = r.row;
        document.getElementById('resinEditId').value = rec.id;
        document.getElementById('resinDate').value   = rec.date;
        document.getElementById('resinShift').value  = rec.shift;
        document.getElementById('resinTxn').value    = rec.transaction;
        document.getElementById('resinSource').value = rec.source_id || '';
        resinCols.forEach(col => {
            const el = document.getElementById('resin_' + col);
            if (el) el.value = rec[col] > 0 ? rec[col] : '';
        });
        recalcResinTotals();
        document.getElementById('resinFormTitle').textContent = `Edit Resin #${rec.id}`;
        document.getElementById('resinSaveBtn').textContent   = 'Update Entry';
        /* Switch to entry tab */
        document.querySelector('[data-tab="entry"]').click();
        document.getElementById('tab-entry').scrollIntoView({ behavior:'smooth' });
    }
});

document.getElementById('resinSearch').addEventListener('input',    debounce(() => loadResinTable(1)));
document.getElementById('resinFilterTxn').addEventListener('change', () => loadResinTable(1));

/* ── Summary ────────────────────────────────────────────── */
async function loadSummary() {
    const r = await apiGet(`${BASE}/modules/resin/ajax_resin.php?action=summary`);
    const el = document.getElementById('summaryContent');
    if (!r.success) { el.innerHTML = '<div class="empty-state"><p>Error loading summary.</p></div>'; return; }
    const d = r.data;
    const rows = resinCols.map(col => {
        const inV  = parseFloat(d.in?.[col]  || 0);
        const outV = parseFloat(d.out?.[col] || 0);
        const net  = inV - outV;
        return `<tr>
            <td><strong>${resinLabels[col]}</strong></td>
            <td style="text-align:right;font-family:var(--font-mono);color:var(--success)">${inV || '—'}</td>
            <td style="text-align:right;font-family:var(--font-mono);color:var(--danger)">${outV || '—'}</td>
            <td style="text-align:right;font-family:var(--font-mono);font-weight:700;color:${net<0?'var(--danger)':net===0?'var(--text-3)':'var(--text)'}">${net}</td>
            <td style="text-align:right;font-family:var(--font-mono)">${(net * BAG_KG)}</td>
        </tr>`;
    }).join('');

    el.innerHTML = `
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr>
                    <th>Resin</th>
                    <th style="text-align:right">Total In (Bags)</th>
                    <th style="text-align:right">Total Out (Bags)</th>
                    <th style="text-align:right">Balance (Bags)</th>
                    <th style="text-align:right">Balance (KGs)</th>
                </tr></thead>
                <tbody>${rows}</tbody>
                <tfoot>
                    <tr style="background:var(--surface-2);font-weight:700">
                        <td>TOTAL</td>
                        <td style="text-align:right;font-family:var(--font-mono);color:var(--success)">${d.total_in_bags || 0}</td>
                        <td style="text-align:right;font-family:var(--font-mono);color:var(--danger)">${d.total_out_bags || 0}</td>
                        <td style="text-align:right;font-family:var(--font-mono)">${d.net_bags || 0}</td>
                        <td style="text-align:right;font-family:var(--font-mono)">${d.net_kgs  || 0}</td>
                    </tr>
                </tfoot>
            </table>
        </div>`;
}

document.getElementById('refreshSummary').addEventListener('click', loadSummary);

// Initial load
loadResinTable();
loadSummary();
</script>
<?php include_layout_footer_close(); ?>
