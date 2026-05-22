<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
$id = (int)($_GET['id'] ?? 0);
if (!$id) die('Invalid ID');

$header = db()->prepare('SELECT s.*,d.value AS mfg FROM stock_in s JOIN dropdown_values d ON s.mfg_id=d.id WHERE s.id=?');
$header->execute([$id]);
$header = $header->fetch();
if (!$header) die('Record not found');

$items = db()->prepare('
  SELECT i.*, p.value AS product_name, qu.value AS qty_uom, g.name AS group_name
  FROM stock_in_items i
  LEFT JOIN dropdown_values p  ON i.product_id=p.id
  LEFT JOIN dropdown_values qu ON i.qty_uom_id=qu.id
  LEFT JOIN group_products  g  ON i.group_id=g.id
  WHERE i.stock_in_id=? ORDER BY i.sort_order, i.id');
$items->execute([$id]);
$items = $items->fetchAll();

$profile = db()->query('SELECT * FROM company_profile WHERE id=1')->fetch();

// Totals
$qtyMap = [];
foreach ($items as $item) {
  if ($item['qty'] > 0 && $item['qty_uom']) $qtyMap[$item['qty_uom']] = ($qtyMap[$item['qty_uom']] ?? 0) + $item['qty'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Stock In #<?= $id ?></title>
<style>
  * { box-sizing:border-box; margin:0; padding:0; }
  body { font-family: 'Segoe UI', Arial, sans-serif; font-size:13px; color:#111; background:#fff; padding:20px; }
  .print-header { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:20px; border-bottom:2px solid #111; padding-bottom:14px; }
  .company-info h2 { font-size:18px; font-weight:700; }
  .company-info p { font-size:11px; color:#555; margin-top:3px; }
  .doc-info { text-align:right; }
  .doc-info h3 { font-size:15px; font-weight:700; text-transform:uppercase; color:#2563eb; }
  .doc-info p { font-size:11px; color:#555; margin-top:3px; }
  .meta-row { display:grid; grid-template-columns:repeat(3,1fr); gap:10px; margin-bottom:18px; background:#f5f6f8; border-radius:6px; padding:10px; }
  .meta-item label { font-size:10px; text-transform:uppercase; letter-spacing:.06em; color:#888; }
  .meta-item p { font-weight:600; margin-top:2px; }
  table { width:100%; border-collapse:collapse; margin-bottom:14px; }
  th { background:#f0f1f3; text-align:left; font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:.04em; padding:8px 10px; border-bottom:1px solid #ddd; }
  td { padding:8px 10px; border-bottom:1px solid #eee; }
  tr:last-child td { border-bottom:none; }
  .badge { display:inline-block; padding:2px 7px; border-radius:999px; font-size:10px; font-weight:600; }
  .badge-blue { background:#dbeafe; color:#1d4ed8; }
  .badge-green{ background:#dcfce7; color:#15803d; }
  .totals-section { background:#f0f1f3; border-radius:6px; padding:12px 16px; display:flex; gap:24px; flex-wrap:wrap; }
  .total-item { display:flex; flex-direction:column; }
  .total-item span:first-child { font-size:10px; color:#888; text-transform:uppercase; letter-spacing:.05em; }
  .total-item span:last-child { font-size:15px; font-weight:700; }
  .print-footer { margin-top:30px; display:grid; grid-template-columns:1fr 1fr 1fr; gap:20px; }
  .sig-line { border-top:1px solid #999; padding-top:6px; font-size:11px; color:#666; text-align:center; }
  @media print { body { padding:0; } }
</style>
</head>
<body>

<div class="print-header">
  <div class="company-info">
    <?php if (!empty($profile['logo'])): ?>
      <img src="<?= UPLOAD_URL . $profile['logo'] ?>" style="height:48px;object-fit:contain;margin-bottom:6px" alt="Logo">
    <?php endif; ?>
    <h2><?= sanitize($profile['company_name'] ?? 'Company') ?></h2>
    <?php if ($profile['address']): ?><p><?= sanitize($profile['address']) ?></p><?php endif; ?>
    <?php if ($profile['mobile']): ?><p>📞 <?= sanitize($profile['mobile']) ?></p><?php endif; ?>
    <?php if ($profile['email']): ?><p>✉️ <?= sanitize($profile['email']) ?></p><?php endif; ?>
  </div>
  <div class="doc-info">
    <h3>Stock In Receipt</h3>
    <p><strong>#<?= str_pad($id, 6, '0', STR_PAD_LEFT) ?></strong></p>
    <p>Print date: <?= date('Y-m-d H:i') ?></p>
  </div>
</div>

<div class="meta-row">
  <div class="meta-item"><label>Date</label><p><?= $header['date'] ?></p></div>
  <div class="meta-item"><label>Shift</label><p><?= ucfirst($header['shift']) ?></p></div>
  <div class="meta-item"><label>MFG</label><p><?= sanitize($header['mfg']) ?></p></div>
</div>

<table>
  <thead><tr>
    <th>#</th><th>Type</th><th>Product / Group</th><th>Qty</th><th>Qty Unit</th>
  </tr></thead>
  <tbody>
    <?php foreach ($items as $i => $item): ?>
    <tr>
      <td><?= $i + 1 ?></td>
      <td><?= $item['row_type'] === 'group'
        ? '<span class="badge badge-green">Group</span>'
        : '<span class="badge badge-blue">Single</span>' ?></td>
      <td><?= sanitize($item['row_type']==='group' ? $item['group_name'] : $item['product_name']) ?></td>
      <td><?= $item['qty'] ?: '—' ?></td>
      <td><?= sanitize($item['qty_uom'] ?? '—') ?></td>
    </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<div class="totals-section">
  <?php foreach ($qtyMap as $unit => $val): ?>
    <div class="total-item"><span>Total Qty (<?= htmlspecialchars($unit) ?>)</span><span><?= number_format($val, 3) ?></span></div>
  <?php endforeach; ?>
</div>

<div class="print-footer">
  <div class="sig-line">Prepared By</div>
  <div class="sig-line">Checked By</div>
  <div class="sig-line">Authorized By</div>
</div>

<script>window.onload = () => window.print();</script>
</body>
</html>
