<?php
require_once '../../includes/config.php';
require_once '../../includes/header.php';
include_layout_header('Inventory', 'inventory');

/* ── Net qty per product per uom = Stock In - Stock Out ── */
$allProducts = db()->query(
    "SELECT * FROM dropdown_values WHERE type='product' ORDER BY value"
)->fetchAll();

/* Stock In: single-product rows */
$siQty = db()->query("
    SELECT i.product_id,
           COALESCE(qu.value,'') AS uom,
           SUM(i.qty)  AS total_qty
    FROM stock_in_items i
    LEFT JOIN dropdown_values qu ON i.qty_uom_id = qu.id
    WHERE i.row_type = 'single' AND i.product_id IS NOT NULL
    GROUP BY i.product_id, i.qty_uom_id
")->fetchAll();

/* Stock In: group rows — expand to individual products */
$siGroupQty = db()->query("
    SELECT gp.product1_id, gp.product2_id,
           COALESCE(qu.value,'') AS uom,
           SUM(i.qty) AS total_qty
    FROM stock_in_items i
    JOIN group_products gp ON i.group_id = gp.id
    LEFT JOIN dropdown_values qu  ON i.qty_uom_id   = qu.id
    WHERE i.row_type = 'group' AND i.group_id IS NOT NULL
    GROUP BY gp.product1_id, gp.product2_id, qu.value
")->fetchAll();

/* Stock Out: single-product rows */
$soQty = db()->query("
    SELECT i.product_id,
           COALESCE(qu.value,'') AS uom,
           SUM(i.qty)  AS total_qty
    FROM stock_out_items i
    LEFT JOIN dropdown_values qu ON i.qty_uom_id = qu.id
    WHERE i.row_type = 'single' AND i.product_id IS NOT NULL
    GROUP BY i.product_id, i.qty_uom_id
")->fetchAll();

/* Stock Out: group rows — expand to individual products */
$soGroupQty = db()->query("
    SELECT gp.product1_id, gp.product2_id,
           COALESCE(qu.value,'') AS uom,
           SUM(i.qty) AS total_qty
    FROM stock_out_items i
    JOIN group_products gp ON i.group_id = gp.id
    LEFT JOIN dropdown_values qu  ON i.qty_uom_id    = qu.id
    WHERE i.row_type = 'group' AND i.group_id IS NOT NULL
    GROUP BY gp.product1_id, gp.product2_id, qu.value
")->fetchAll();

/* Build net maps [pid][uom] */
$netQty = [];

/* Single product rows - stock in */
foreach ($siQty as $r) {
    $pid = $r['product_id']; $uom = $r['uom'];
    $netQty[$pid][$uom] = ($netQty[$pid][$uom] ?? 0) + (float)$r['total_qty'];
}

/* Group rows - stock in: each qty unit applies to both products in group */
foreach ($siGroupQty as $r) {
    $qty = (float)$r['total_qty']; $uom = $r['uom'];
    // Product 1 gets the qty
    $netQty[$r['product1_id']][$uom] = ($netQty[$r['product1_id']][$uom] ?? 0) + $qty;
    // Product 2 gets the qty
    $netQty[$r['product2_id']][$uom] = ($netQty[$r['product2_id']][$uom] ?? 0) + $qty;
}

/* Single product rows - stock out */
foreach ($soQty as $r) {
    $pid = $r['product_id']; $uom = $r['uom'];
    $netQty[$pid][$uom] = ($netQty[$pid][$uom] ?? 0) - (float)$r['total_qty'];
}

/* Group rows - stock out: deduct from both products */
foreach ($soGroupQty as $r) {
    $qty = (float)$r['total_qty']; $uom = $r['uom'];
    $netQty[$r['product1_id']][$uom] = ($netQty[$r['product1_id']][$uom] ?? 0) - $qty;
    $netQty[$r['product2_id']][$uom] = ($netQty[$r['product2_id']][$uom] ?? 0) - $qty;
}

/* Group availability */
$groups = db()->query("
    SELECT g.*, p1.value AS p1_name, p1.id AS p1_id, p2.value AS p2_name, p2.id AS p2_id
    FROM group_products g
    JOIN dropdown_values p1 ON g.product1_id = p1.id
    JOIN dropdown_values p2 ON g.product2_id = p2.id
    ORDER BY g.name
")->fetchAll();

$groupAvailability = [];
foreach ($groups as $g) {
    $p1Qty = array_sum($netQty[$g['p1_id']] ?? []);
    $p2Qty = array_sum($netQty[$g['p2_id']] ?? []);
    $groupAvailability[$g['id']] = [
        'group'  => $g,
        'p1_qty' => max(0, $p1Qty),
        'p2_qty' => max(0, $p2Qty),
        'avail'  => max(0, (int)min($p1Qty, $p2Qty)),
    ];
}

function fmtQty($n): string {
    $v = (float)$n;
    if ($v == 0) return '0';
    return $v == (int)$v ? (string)(int)$v : number_format($v, 3);
}

/* ── Build flat rows (NO rowspan — needed for JS hide/filter) ── */
/* Each product gets ONE summary row showing all UoMs concatenated */
$invRows = [];
foreach ($allProducts as $prod) {
    $pid        = $prod['id'];
    $qtyMap     = $netQty[$pid] ?? [];
    $totalQty   = array_sum($qtyMap);

    /* Build display strings for Qty */
    $qtyParts = [];
    foreach ($qtyMap as $uom => $val) {
        if ($val != 0) $qtyParts[] = ['val' => $val, 'uom' => $uom];
    }

    $invRows[] = [
        'id'       => $pid,
        'name'     => $prod['value'],
        'totalQty' => $totalQty,
        'isZero'   => $totalQty <= 0,
        'qtyParts' => $qtyParts,
    ];
}
?>

<!-- ── Toolbar ─────────────────────────────────────────────── -->
<div class="card">
    <div class="card-header">
        <span class="card-title">Inventory Manager</span>
        <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
            <div class="search-bar">
                <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" id="invSearch" placeholder="Search product…">
            </div>
            <label class="check-row">
                <input type="checkbox" id="hideZero" checked> Hide Zero Stock
            </label>
            <button class="btn btn-ghost btn-sm" onclick="window.print()">
                <svg viewBox="0 0 24 24" style="width:14px;height:14px;stroke:currentColor;fill:none;stroke-width:2">
                    <polyline points="6 9 6 2 18 2 18 9"/>
                    <path d="M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/>
                    <rect x="6" y="14" width="12" height="8"/>
                </svg>
                Print Inventory
            </button>
        </div>
    </div>

    <div class="table-wrap">
        <table class="data-table" id="invTable">
            <thead><tr>
                <th>Product Name</th>
                <th>Quantity</th>
                <th>Packages</th>
                <th>Status</th>
            </tr></thead>
            <tbody id="invTbody">
                <?php if (empty($invRows)): ?>
                    <tr><td colspan="4">
                        <div class="empty-state">
                            <svg viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                            <p>No products defined. Add products in <a href="<?= APP_BASE ?>/modules/settings/index.php">Settings → Dropdown Values</a>.</p>
                        </div>
                    </td></tr>
                <?php else: ?>
                    <?php foreach ($invRows as $row): ?>
                        <tr class="inv-row <?= $row['isZero'] ? 'zero-row' : '' ?>"
                            data-product="<?= strtolower(htmlspecialchars($row['name'])) ?>"
                            data-zero="<?= $row['isZero'] ? '1' : '0' ?>">
                            <td><strong><?= htmlspecialchars($row['name']) ?></strong></td>
                            <td>
                                <?php if (empty($row['qtyParts'])): ?>
                                    <span style="color:var(--text-3)">0</span>
                                <?php else: ?>
                                    <?php foreach ($row['qtyParts'] as $p): ?>
                                        <span class="badge <?= $p['val'] < 0 ? 'badge-red' : 'badge-blue' ?>" style="margin:1px">
                                            <?= fmtQty($p['val']) ?> <?= htmlspecialchars($p['uom']) ?>
                                        </span>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </td>
                            <td>
                            </td>
                            <td>
                                <?php if ($row['totalQty'] < 0): ?>
                                    <span class="badge badge-red">⚠ Negative</span>
                                <?php elseif ($row['totalQty'] == 0): ?>
                                    <span class="badge badge-gray">Out of Stock</span>
                                <?php elseif ($row['totalQty'] < 10): ?>
                                    <span class="badge badge-orange">Low Stock</span>
                                <?php else: ?>
                                    <span class="badge badge-green">In Stock</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div id="noResultsMsg" style="display:none;padding:20px;text-align:center;color:var(--text-3);font-size:13px">
        No products match your filter.
    </div>
    <div class="pagination" id="invPagination"></div>
</div>

<!-- ── Group Product Availability ─────────────────────────── -->
<?php if (!empty($groups)): ?>
<div class="card" style="margin-top:20px">
    <div class="card-header"><span class="card-title">Group Product Availability</span></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr>
                <th>Group Name</th>
                <th>Product 1</th>
                <th style="text-align:right">P1 Stock</th>
                <th>Product 2</th>
                <th style="text-align:right">P2 Stock</th>
                <th style="text-align:right">Sets Available</th>
                <th>Status</th>
            </tr></thead>
            <tbody>
                <?php foreach ($groupAvailability as $ga):
                    $avail = $ga['avail'];
                    $g     = $ga['group'];
                ?>
                <tr>
                    <td><strong><?= htmlspecialchars($g['name']) ?></strong></td>
                    <td><?= htmlspecialchars($g['p1_name']) ?></td>
                    <td style="text-align:right;font-family:var(--font-mono);font-weight:600">
                        <?= fmtQty($ga['p1_qty']) ?>
                    </td>
                    <td><?= htmlspecialchars($g['p2_name']) ?></td>
                    <td style="text-align:right;font-family:var(--font-mono);font-weight:600">
                        <?= fmtQty($ga['p2_qty']) ?>
                    </td>
                    <td style="text-align:right;font-family:var(--font-mono);font-size:16px;font-weight:700;
                        color:<?= $avail > 0 ? 'var(--success)' : 'var(--danger)' ?>">
                        <?= $avail ?>
                    </td>
                    <td>
                        <?php if ($avail <= 0): ?>
                            <span class="badge badge-red">Not Available</span>
                        <?php elseif ($avail < 5): ?>
                            <span class="badge badge-orange">Low (<?= $avail ?>)</span>
                        <?php else: ?>
                            <span class="badge badge-green">Available</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php
require_once '../../includes/footer.php';
include_layout_footer_assets();
?>

<script>
const INV_PER_PAGE = 25;
let invCurrentPage = 1;

function applyFilters(resetPage = true) {
    if (resetPage) invCurrentPage = 1;
    const hideZ  = document.getElementById('hideZero').checked;
    const search = document.getElementById('invSearch').value.toLowerCase().trim();

    // Collect matching rows
    const allRows = Array.from(document.querySelectorAll('#invTbody tr.inv-row'));
    const visible = allRows.filter(tr => {
        const isZero   = tr.dataset.zero === '1';
        const prodName = tr.dataset.product || '';
        return (!search || prodName.includes(search)) && (!hideZ || !isZero);
    });

    // Hide all first
    allRows.forEach(tr => tr.style.display = 'none');

    const total = visible.length;
    const pages = Math.ceil(total / INV_PER_PAGE);
    invCurrentPage = Math.min(invCurrentPage, pages || 1);
    const start = (invCurrentPage - 1) * INV_PER_PAGE;
    const pageRows = visible.slice(start, start + INV_PER_PAGE);
    pageRows.forEach(tr => tr.style.display = '');

    document.getElementById('noResultsMsg').style.display = total === 0 ? 'block' : 'none';
    buildPagination('invPagination', total, INV_PER_PAGE, invCurrentPage, p => {
        invCurrentPage = p;
        applyFilters(false);
    });
}
document.getElementById('hideZero').addEventListener('change', () => applyFilters());
document.getElementById('invSearch').addEventListener('input', debounce(() => applyFilters()));
applyFilters();
</script>
<?php include_layout_footer_close(); ?>

<style>
@media print {
    .sidebar,.topbar,.btn,.search-bar,label[for="hideZero"],.check-row { display:none!important }
    .main-wrap { margin:0!important }
    .page-content { padding:0!important }
    .card { box-shadow:none!important;border:none!important }
    .zero-row { display:none!important }
}
</style>
