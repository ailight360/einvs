<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
$id = (int)($_GET['id'] ?? 0);
if (!$id) die('Invalid ID');

$header = db()->prepare('
    SELECT so.*, c.name AS company, c.address AS co_address, c.mobile AS co_mobile
    FROM stock_out so JOIN companies c ON so.company_id = c.id WHERE so.id=?');
$header->execute([$id]);
$header = $header->fetch();
if (!$header) die('Record not found');

$items = db()->prepare('
    SELECT i.*,
        p.value  AS product_name,
        qu.value AS qty_uom,
        g.name   AS group_name
    FROM stock_out_items i
    LEFT JOIN dropdown_values p  ON i.product_id  = p.id
    LEFT JOIN dropdown_values qu ON i.qty_uom_id  = qu.id
    LEFT JOIN group_products  g  ON i.group_id    = g.id
    WHERE i.stock_out_id=? ORDER BY i.sort_order, i.id');
$items->execute([$id]);
$items = $items->fetchAll();

$profile = db()->query('SELECT * FROM company_profile WHERE id=1')->fetch();

/* totals */
$qtyMap = [];
foreach ($items as $item) {
    if ($item['qty']>0 && $item['qty_uom'])
        $qtyMap[$item['qty_uom']] = ($qtyMap[$item['qty_uom']] ?? 0) + $item['qty'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Invoice <?= htmlspecialchars($header['invoice'] ?: '#'.$id) ?></title>
<style>
  *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
  body { font-family:'Segoe UI', Arial, sans-serif; font-size:13px; color:#111; background:#fff; }
  .page { max-width:780px; margin:0 auto; padding:30px 28px; }

  /* Header */
  .inv-header { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px; padding-bottom:16px; border-bottom:2px solid #111; }
  .company-col h2 { font-size:20px; font-weight:700; letter-spacing:-.3px; }
  .company-col p  { font-size:11px; color:#555; margin-top:3px; line-height:1.6; }
  .inv-col        { text-align:right; }
  .inv-col .inv-label { font-size:11px; text-transform:uppercase; letter-spacing:.08em; color:#888; }
  .inv-col .inv-num   { font-size:22px; font-weight:800; color:#1d4ed8; margin:2px 0 6px; }
  .inv-col p          { font-size:11px; color:#555; line-height:1.6; }

  /* Bill to / Ship to */
  .addresses { display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px; }
  .addr-box  { background:#f5f6f8; border-radius:6px; padding:12px 14px; }
  .addr-box h4 { font-size:10px; text-transform:uppercase; letter-spacing:.08em; color:#888; margin-bottom:6px; }
  .addr-box p  { font-size:12px; line-height:1.6; }

  /* Meta chips */
  .meta-strip { display:flex; gap:16px; margin-bottom:20px; flex-wrap:wrap; }
  .meta-chip  { display:flex; flex-direction:column; background:#f0f1f3; border-radius:6px; padding:8px 14px; }
  .meta-chip span:first-child { font-size:10px; text-transform:uppercase; letter-spacing:.06em; color:#888; }
  .meta-chip span:last-child  { font-size:13px; font-weight:600; margin-top:2px; }

  /* Table */
  table { width:100%; border-collapse:collapse; margin-bottom:16px; }
  thead tr { background:#111; color:#fff; }
  th { padding:9px 12px; font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:.04em; text-align:left; }
  td { padding:9px 12px; border-bottom:1px solid #eee; font-size:12px; vertical-align:middle; }
  tbody tr:last-child td { border-bottom:none; }
  tbody tr:nth-child(even) td { background:#fafafa; }
  .badge { display:inline-block; padding:2px 8px; border-radius:999px; font-size:10px; font-weight:600; }
  .badge-blue  { background:#dbeafe; color:#1d4ed8; }
  .badge-green { background:#dcfce7; color:#15803d; }
  td.num { text-align:right; font-weight:600; font-family:monospace; }

  /* Totals */
  .totals-grid { display:grid; grid-template-columns:1fr auto; gap:0; border:1px solid #ddd; border-radius:8px; overflow:hidden; margin-bottom:16px; }
  .totals-left  { padding:14px 16px; background:#f5f6f8; }
  .totals-left h4 { font-size:10px; text-transform:uppercase; letter-spacing:.06em; color:#888; margin-bottom:8px; }
  .total-row { display:flex; gap:12px; flex-wrap:wrap; }
  .total-chip { background:#fff; border:1px solid #ddd; border-radius:6px; padding:6px 12px; text-align:center; }
  .total-chip .tc-label { font-size:10px; color:#888; text-transform:uppercase; letter-spacing:.04em; }
  .total-chip .tc-value { font-size:16px; font-weight:700; margin-top:1px; }

  /* Note */
  .note-box { border:1px solid #ddd; border-left:3px solid #2563eb; border-radius:6px; padding:10px 14px; margin-bottom:16px; }
  .note-box h4 { font-size:10px; text-transform:uppercase; letter-spacing:.06em; color:#888; margin-bottom:4px; }
  .note-box p  { font-size:12px; color:#444; line-height:1.6; }

  /* Footer / signatures */
  .sig-row { display:grid; grid-template-columns:1fr 1fr 1fr; gap:24px; margin-top:40px; }
  .sig-box  { text-align:center; }
  .sig-box .sig-line  { border-top:1px solid #aaa; margin-bottom:4px; }
  .sig-box span { font-size:10px; color:#888; }

  .print-note { font-size:10px; color:#aaa; text-align:center; margin-top:20px; padding-top:10px; border-top:1px solid #eee; }

  @media print {
    body { background:#fff; }
    .no-print { display:none !important; }
  }
</style>
</head>
<body>
<div class="page">

    <!-- ── Print button (hidden on print) ────────────────────── -->
    <div class="no-print" style="margin-bottom:16px;display:flex;gap:8px">
        <button onclick="window.print()" style="background:#2563eb;color:#fff;border:none;padding:8px 16px;border-radius:6px;font-size:13px;cursor:pointer">🖨 Print / Save PDF</button>
        <button onclick="window.close()" style="background:#f0f1f3;color:#111;border:1px solid #ddd;padding:8px 16px;border-radius:6px;font-size:13px;cursor:pointer">✕ Close</button>
    </div>

    <!-- ── Invoice header ────────────────────────────────────── -->
    <div class="inv-header">
        <div class="company-col">
            <?php if (!empty($profile['logo'])): ?>
                <img src="<?= UPLOAD_URL . $profile['logo'] ?>"
                     style="height:52px;object-fit:contain;margin-bottom:8px" alt="Logo">
            <?php endif; ?>
            <h2><?= sanitize($profile['company_name'] ?? 'Company Name') ?></h2>
            <?php if ($profile['address']): ?>
                <p><?= nl2br(sanitize($profile['address'])) ?></p>
            <?php endif; ?>
            <?php if ($profile['mobile']): ?>
                <p>📞 <?= sanitize($profile['mobile']) ?></p>
            <?php endif; ?>
            <?php if ($profile['email']): ?>
                <p>✉️ <?= sanitize($profile['email']) ?></p>
            <?php endif; ?>
        </div>
        <div class="inv-col">
            <div class="inv-label">Delivery / Tax Invoice</div>
            <div class="inv-num"><?= htmlspecialchars($header['invoice'] ?: 'INV-'.str_pad($id,6,'0',STR_PAD_LEFT)) ?></div>
            <p><strong>Date:</strong> <?= $header['date'] ?></p>
            <p><strong>Doc #:</strong> <?= str_pad($id,6,'0',STR_PAD_LEFT) ?></p>
            <p><strong>Printed:</strong> <?= date('Y-m-d H:i') ?></p>
        </div>
    </div>

    <!-- ── Bill To ────────────────────────────────────────────── -->
    <div class="addresses">
        <div class="addr-box">
            <h4>Bill To / Ship To</h4>
            <p><strong><?= sanitize($header['company']) ?></strong></p>
            <?php if ($header['co_address']): ?>
                <p><?= nl2br(sanitize($header['co_address'])) ?></p>
            <?php endif; ?>
            <?php if ($header['co_mobile']): ?>
                <p>📞 <?= sanitize($header['co_mobile']) ?></p>
            <?php endif; ?>
        </div>
        <div class="addr-box">
            <h4>From</h4>
            <p><strong><?= sanitize($profile['company_name'] ?? '') ?></strong></p>
            <?php if ($profile['address']): ?>
                <p><?= nl2br(sanitize($profile['address'])) ?></p>
            <?php endif; ?>
            <?php if ($profile['mobile']): ?>
                <p>📞 <?= sanitize($profile['mobile']) ?></p>
            <?php endif; ?>
        </div>
    </div>

    <!-- ── Items Table ────────────────────────────────────────── -->
    <table>
        <thead>
            <tr>
                <th style="width:36px">#</th>
                <th>Type</th>
                <th>Product / Group</th>
                <th style="text-align:right">Qty</th>
                <th>Unit</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $i => $item): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= $item['row_type'] === 'group'
                    ? '<span class="badge badge-green">Group</span>'
                    : '<span class="badge badge-blue">Single</span>' ?></td>
                <td><?= sanitize($item['row_type']==='group' ? ($item['group_name']??'') : ($item['product_name']??'')) ?></td>
                <td class="num"><?= $item['qty'] ? number_format($item['qty'],3) : '—' ?></td>
                <td><?= sanitize($item['qty_uom'] ?? '—') ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- ── Totals ─────────────────────────────────────────────── -->
    <div class="totals-grid">
        <div class="totals-left">
            <h4>Quantity Summary</h4>
            <div class="total-row">
                <?php foreach ($qtyMap as $unit => $val): ?>
                    <div class="total-chip">
                        <div class="tc-label"><?= htmlspecialchars($unit) ?></div>
                        <div class="tc-value"><?= number_format($val,3) ?></div>
                    </div>
                <?php endforeach; ?>
                <?php if (empty($qtyMap)): ?><div class="total-chip"><div class="tc-value">—</div></div><?php endif; ?>
            </div>
        </div>

    </div>

    <!-- ── Note ──────────────────────────────────────────────── -->
    <?php if ($header['note']): ?>
    <div class="note-box">
        <h4>Notes / Remarks</h4>
        <p><?= nl2br(sanitize($header['note'])) ?></p>
    </div>
    <?php endif; ?>

    <!-- ── Signatures ────────────────────────────────────────── -->
    <div class="sig-row">
        <div class="sig-box"><div class="sig-line"></div><span>Prepared By</span></div>
        <div class="sig-box"><div class="sig-line"></div><span>Checked By</span></div>
        <div class="sig-box"><div class="sig-line"></div><span>Authorized By</span></div>
    </div>

    <div class="print-note">This is a computer-generated document. No signature required if printed via ERP system.</div>
</div>

<script>window.onload = () => { if (!window.location.search.includes('noprint')) window.print(); }</script>
</body>
</html>
