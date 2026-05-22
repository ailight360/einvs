<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';  // auth before any DB work
require_once '../../includes/header.php';

$editId   = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editData = null;
$editItems= [];

if ($editId) {
    $editData = db()->prepare('
        SELECT so.*, c.name AS company_name
        FROM stock_out so
        JOIN companies c ON so.company_id = c.id
        WHERE so.id = ?');
    $editData->execute([$editId]);
    $editData = $editData->fetch();
    if (!$editData) { header('Location: index.php'); exit; }

    $editItems = db()->prepare('
        SELECT i.*,
            p.value  AS product_name,
            qu.value AS qty_uom_name,
            g.name   AS group_name
        FROM stock_out_items i
        LEFT JOIN dropdown_values p  ON i.product_id  = p.id
        LEFT JOIN dropdown_values qu ON i.qty_uom_id  = qu.id
        LEFT JOIN group_products  g  ON i.group_id    = g.id
        WHERE i.stock_out_id = ?
        ORDER BY i.sort_order, i.id');
    $editItems->execute([$editId]);
    $editItems = $editItems->fetchAll();
}

$products  = get_dropdown('product');
$qtyUoms   = get_dropdown('qty_uom');
$companies = db()->query('SELECT id, name FROM companies ORDER BY name')->fetchAll();
$groups    = db()->query('
    SELECT g.*, p1.value AS p1, p2.value AS p2
    FROM group_products g
    JOIN dropdown_values p1 ON g.product1_id = p1.id
    JOIN dropdown_values p2 ON g.product2_id = p2.id
    ORDER BY g.name')->fetchAll();

$pageTitle = $editId ? 'Edit Stock Out #'.$editId : 'New Stock Out';
include_layout_header($pageTitle, 'stock_out');

/* ── helper: build <option> list ── */
function so_opts(array $items, $sel = 0, string $labelKey = 'value'): string {
    $h = '<option value="">— Select —</option>';
    foreach ($items as $i) {
        $s  = ($i['id'] == $sel) ? ' selected' : '';
        $lbl = htmlspecialchars($i[$labelKey] ?? $i['name'] ?? '');
        $h  .= "<option value=\"{$i['id']}\"{$s}>{$lbl}</option>";
    }
    return $h;
}
?>

<div class="card">
    <div class="card-header">
        <span class="card-title"><?= $pageTitle ?></span>
        <a href="index.php" class="btn btn-ghost btn-sm">← Back</a>
    </div>

    <form id="stockOutForm">
        <input type="hidden" name="id" value="<?= $editId ?>">

        <!-- ── Header fields ───────────────────────────────────── -->
        <div class="grid-3-so-header" style="margin-bottom:18px">
            <div class="form-group">
                <label class="form-label">Date *</label>
                <input type="date" name="date" class="form-control" required
                       value="<?= $editData['date'] ?? date('Y-m-d') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Invoice #</label>
                <div style="display:flex;gap:8px;align-items:center">
                    <input type="text" name="invoice" id="invoiceField" class="form-control"
                           placeholder="e.g. INV-000001"
                           value="<?= htmlspecialchars($editData['invoice'] ?? '') ?>"
                           style="flex:1"
                           <?= (!empty($editData['invoice_auto'])) ? 'readonly' : '' ?>>
                    <label class="check-row" style="white-space:nowrap;flex-shrink:0">
                        <input type="checkbox" id="autoInvoice"
                               <?= (!empty($editData['invoice_auto'])) ? 'checked' : '' ?>>
                        Auto
                    </label>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Company *</label>
                <select name="company_id" class="form-control" required>
                    <?= so_opts($companies, $editData['company_id'] ?? 0, 'name') ?>
                </select>
            </div>
        </div>

        <div class="section-sep"></div>

        <!-- ── Product rows ────────────────────────────────────── -->
        <div class="product-lines-header">
            <h3 style="font-size:13px;font-weight:600;color:var(--text-2)">Product Lines</h3>
            <div class="add-row-btns">
                <button type="button" class="btn btn-ghost btn-sm" id="addSingleRow">
                    <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    Single Product
                </button>
                <button type="button" class="btn btn-ghost btn-sm" id="addGroupRow">
                    <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    Group Product
                </button>
            </div>
        </div>

        <div class="product-rows" id="productRows">
            <?php if ($editItems): ?>
                <?php foreach ($editItems as $item): ?>
                    <?php echo $item['row_type'] === 'group'
                        ? soGroupRowHtml($groups,   $qtyUoms, $item)
                        : soSingleRowHtml($products, $qtyUoms, $item); ?>
                <?php endforeach; ?>
            <?php else: ?>
                <?= soSingleRowHtml($products, $qtyUoms) ?>
            <?php endif; ?>
        </div>

        <!-- ── Totals bar ───────────────────────────────────────── -->
        <div class="totals-bar" style="margin-bottom:18px">
            <span class="total-label">Total Qty:</span>
            <div id="totalQty" style="display:flex;gap:12px;flex-wrap:wrap"></div>
        </div>

        <!-- ── Note (before totals, above save) ─────────────────── -->
        <div class="form-group" style="margin-bottom:18px">
            <label class="form-label">Note / Remarks</label>
            <textarea name="note" class="form-control" rows="3"
                      placeholder="Additional notes, instructions, or delivery details…"><?= htmlspecialchars($editData['note'] ?? '') ?></textarea>
        </div>

        <!-- ── Actions ──────────────────────────────────────────── -->
        <div style="display:flex;gap:10px">
            <button type="submit" class="btn btn-primary" id="saveBtn">
                <svg viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                <?= $editId ? 'Update' : 'Save' ?>
            </button>
            <button type="button" class="btn btn-ghost" id="clearBtn">Clear</button>
        </div>
    </form>
</div>

<?php
/* ── PHP row-builder helpers ────────────────────────────────── */
function soSingleRowHtml(array $products, array $qtyUoms, array $d = []): string {
    $pid  = $d['product_id']  ?? 0;
    $qty  = $d['qty']         ?? '';
    $qid  = $d['qty_uom_id']  ?? 0;
    ob_start(); ?>
    <div class="product-row" data-type="single">
        <div class="product-row-type">
            <svg style="width:12px;height:12px;stroke:currentColor;fill:none;stroke-width:2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/></svg>
            Single Product
        </div>
        <div class="row-actions">
            <button type="button" class="btn btn-xs btn-ghost btn-clone-row" title="Clone">⧉</button>
            <button type="button" class="btn btn-xs btn-danger btn-delete-row" title="Delete">✕</button>
        </div>
        <div class="product-row-grid">
            <div class="form-group">
                <label class="form-label">Product *</label>
                <select name="rows[][product_id]" class="form-control" required>
                    <option value="">— Select Product —</option>
                    <?php foreach ($products as $p): ?>
                        <option value="<?= $p['id'] ?>" <?= $p['id']==$pid?'selected':'' ?>><?= htmlspecialchars($p['value']) ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="hidden" name="rows[][row_type]" value="single">
            </div>
            <div class="form-group">
                <label class="form-label">Qty</label>
                <input type="number" name="rows[][qty]" class="form-control qty-input" min="0" step="0.001" value="<?= $qty ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Qty Unit</label>
                <select name="rows[][qty_uom_id]" class="form-control qty-uom-select">
                    <option value="">—</option>
                    <?php foreach ($qtyUoms as $u): ?>
                        <option value="<?= $u['id'] ?>" <?= $u['id']==$qid?'selected':'' ?>><?= htmlspecialchars($u['value']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>
    <?php return ob_get_clean();
}

function soGroupRowHtml(array $groups, array $qtyUoms, array $d = []): string {
    $gid    = $d['group_id']      ?? 0;
    $qty    = $d['qty']           ?? '';
    $qid    = $d['qty_uom_id']    ?? 0;

    $p1name = 'Product 1'; $p2name = 'Product 2';
    foreach ($groups as $g) {
        if ($g['id'] == $gid) { $p1name = $g['p1']; $p2name = $g['p2']; break; }
    }

    ob_start(); ?>
    <div class="product-row" data-type="group">
        <div class="product-row-type" style="color:var(--success)">
            <svg style="width:12px;height:12px;stroke:currentColor;fill:none;stroke-width:2" viewBox="0 0 24 24"><polygon points="12 2 2 7 12 12 22 7 12 2"/></svg>
            Group Product
        </div>
        <div class="row-actions">
            <button type="button" class="btn btn-xs btn-ghost btn-clone-row" title="Clone">⧉</button>
            <button type="button" class="btn btn-xs btn-danger btn-delete-row" title="Delete">✕</button>
        </div>

        <!-- Group selector -->
        <div class="form-group" style="margin-bottom:10px">
            <label class="form-label">Group *</label>
            <select name="rows[][group_id]" class="form-control group-select" required>
                <option value="">— Select Group —</option>
                <?php foreach ($groups as $g): ?>
                    <option value="<?= $g['id'] ?>"
                      data-p1="<?= htmlspecialchars($g['p1'], ENT_QUOTES) ?>"
                      data-p2="<?= htmlspecialchars($g['p2'], ENT_QUOTES) ?>"
                      <?= $g['id']==$gid?'selected':'' ?>>
                        <?= htmlspecialchars($g['name']).' ('.$g['p1'].' + '.$g['p2'].')' ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="hidden" name="rows[][row_type]" value="group">
        </div>

        <!-- Shared qty -->
        <div class="group-row-qty">
            <div class="form-group">
                <label class="form-label">Qty <span style="color:var(--text-3);font-weight:400">(deducted from both products equally)</span></label>
                <input type="number" name="rows[][qty]" class="form-control qty-input" min="0" step="0.001" value="<?= $qty ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Qty Unit</label>
                <select name="rows[][qty_uom_id]" class="form-control qty-uom-select">
                    <option value="">—</option>
                    <?php foreach ($qtyUoms as $u): ?>
                        <option value="<?= $u['id'] ?>" <?= $u['id']==$qid?'selected':'' ?>><?= htmlspecialchars($u['value']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

    </div>
    <?php return ob_get_clean();
}
?>
<?php
require_once '../../includes/footer.php';
include_layout_footer_assets();
?>
<script>
// BASE is defined globally in app.js
/* ── Dynamic row HTML (JS templates) ──────────────────────────── */
const productOptsHtml = `<option value="">— Select Product —</option><?php
    foreach ($products as $p) echo "<option value='{$p['id']}'>" . htmlspecialchars($p['value'], ENT_QUOTES) . '</option>';
?>`;
const groupOptsHtml = `<option value="">— Select Group —</option><?php
    foreach ($groups as $g) echo "<option value='{$g['id']}'>" . htmlspecialchars($g['name'].' ('.$g['p1'].' + '.$g['p2'].')', ENT_QUOTES) . '</option>';
?>`;
const qtyUomHtml = `<option value="">—</option><?php
    foreach ($qtyUoms as $u) echo "<option value='{$u['id']}'>" . htmlspecialchars($u['value'], ENT_QUOTES) . '</option>';
?>`;
function makeSingleRow() {
    const d = document.createElement('div');
    d.className = 'product-row'; d.dataset.type = 'single';
    d.innerHTML = `
        <div class="product-row-type"><svg style="width:12px;height:12px;stroke:currentColor;fill:none;stroke-width:2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/></svg> Single Product</div>
        <div class="row-actions">
            <button type="button" class="btn btn-xs btn-ghost btn-clone-row">⧉</button>
            <button type="button" class="btn btn-xs btn-danger btn-delete-row">✕</button>
        </div>
        <div class="product-row-grid">
            <div class="form-group"><label class="form-label">Product *</label>
                <select name="rows[][product_id]" class="form-control" required>${productOptsHtml}</select>
                <input type="hidden" name="rows[][row_type]" value="single">
            </div>
            <div class="form-group"><label class="form-label">Qty</label>
                <input type="number" name="rows[][qty]" class="form-control qty-input" min="0" step="0.001"></div>
            <div class="form-group"><label class="form-label">Qty Unit</label>
                <select name="rows[][qty_uom_id]" class="form-control qty-uom-select">${qtyUomHtml}</select></div>
        </div>`;
    return d;
}

function makeGroupRow() {
    const d = document.createElement('div');
    d.className = 'product-row'; d.dataset.type = 'group';
    d.innerHTML = `
        <div class="product-row-type" style="color:var(--success)">
            <svg style="width:12px;height:12px;stroke:currentColor;fill:none;stroke-width:2" viewBox="0 0 24 24"><polygon points="12 2 2 7 12 12 22 7 12 2"/></svg>
            Group Product
        </div>
        <div class="row-actions">
            <button type="button" class="btn btn-xs btn-ghost btn-clone-row">⧉</button>
            <button type="button" class="btn btn-xs btn-danger btn-delete-row">✕</button>
        </div>
        <div class="form-group" style="margin-bottom:10px">
            <label class="form-label">Group *</label>
            <select name="rows[][group_id]" class="form-control group-select" required>${groupOptsHtml}</select>
            <input type="hidden" name="rows[][row_type]" value="group">
        </div>
        <div class="group-row-qty">
            <div class="form-group">
                <label class="form-label">Qty <span style="color:var(--text-3);font-weight:400">(deducted from both products equally)</span></label>
                <input type="number" name="rows[][qty]" class="form-control qty-input" min="0" step="0.001">
            </div>
            <div class="form-group">
                <label class="form-label">Qty Unit</label>
                <select name="rows[][qty_uom_id]" class="form-control qty-uom-select">${qtyUomHtml}</select>
            </div>
        </div>
    `;
    return d;
}

document.getElementById('addSingleRow').addEventListener('click', () => {
    document.getElementById('productRows').appendChild(makeSingleRow());
    updateTotals();
});
document.getElementById('addGroupRow').addEventListener('click', () => {
    document.getElementById('productRows').appendChild(makeGroupRow());
    updateTotals();
});

document.getElementById('clearBtn').addEventListener('click', () => {
    document.getElementById('stockOutForm').reset();
    const rows = document.getElementById('productRows');
    rows.innerHTML = '';
    rows.appendChild(makeSingleRow());
    updateTotals();
});

/* ── Auto Invoice ─────────────────────────────────────────────── */
document.getElementById('autoInvoice').addEventListener('change', function () {
    const field = document.getElementById('invoiceField');
    if (this.checked) {
        fetch(`${BASE}/modules/stock_out/ajax_stock_out.php?action=auto_invoice`)
            .then(r => r.json())
            .then(d => { field.value = d.invoice; field.readOnly = true; });
    } else {
        field.value = '';
        field.readOnly = false;
    }
});

/* ── Form Submit ──────────────────────────────────────────────── */
document.getElementById('stockOutForm').addEventListener('submit', async e => {
    e.preventDefault();
    const form = e.target;
    const rows = [];
    form.querySelectorAll('.product-row').forEach(row => {
        const type = row.dataset.type;
        const entry = {
            row_type:   type,
            product_id: type === 'single' ? (row.querySelector('[name*="product_id"]')?.value || null) : null,
            group_id:   type === 'group'  ? (row.querySelector('[name*="group_id"]')?.value   || null) : null,
            qty:        row.querySelector('.qty-input')?.value     || 0,
            qty_uom_id: row.querySelector('.qty-uom-select')?.value || null,
        };
        rows.push(entry);
    });

    const payload = {
        id:           form.querySelector('[name="id"]').value,
        date:         form.querySelector('[name="date"]').value,
        invoice:      form.querySelector('[name="invoice"]').value,
        invoice_auto: document.getElementById('autoInvoice').checked ? 1 : 0,
        company_id:   form.querySelector('[name="company_id"]').value,
        note:         form.querySelector('[name="note"]').value,
        rows:         JSON.stringify(rows)
    };

    const btn = document.getElementById('saveBtn');
    btn.disabled = true; btn.textContent = 'Saving…';
    const r = await apiPost(`${BASE}/modules/stock_out/ajax_stock_out.php`, { action: 'save', ...payload });
    btn.disabled = false; btn.textContent = payload.id ? 'Update' : 'Save';

    if (r.success) {
        showToast('Stock Out saved!', 'success');
        setTimeout(() => window.location.href = 'index.php', 800);
    } else {
        showToast(r.error || 'Error saving.', 'error');
    }
});

document.addEventListener("DOMContentLoaded", () => setTimeout(updateTotals, 150));
</script>
<?php include_layout_footer_close(); ?>
