<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) die('Invalid ID');

$inv = db()->prepare('
    SELECT inv.*, c.name AS company, c.address AS co_address, c.mobile AS co_mobile,
           COALESCE(so.invoice, \'\') AS so_invoice
    FROM invoices inv
    JOIN companies c       ON inv.company_id  = c.id
    LEFT JOIN stock_out so ON inv.stock_out_id = so.id
    WHERE inv.id=?');
$inv->execute([$id]);
$inv = $inv->fetch();
if (!$inv) die('Invoice not found');

$items = db()->prepare('SELECT * FROM invoice_items WHERE invoice_id=? ORDER BY sort_order, id');
$items->execute([$id]);
$items = $items->fetchAll();

$payments = db()->prepare('SELECT * FROM payments WHERE invoice_id=? ORDER BY payment_date');
$payments->execute([$id]);
$payments = $payments->fetchAll();

$paid = array_sum(array_column($payments, 'amount'));
$due  = $inv['total'] - $paid;

$profile = db()->query('SELECT * FROM company_profile WHERE id=1')->fetch();
$logo = '';
if (!empty($profile['logo'])) {
    $logo = UPLOAD_URL . htmlspecialchars($profile['logo'], ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Invoice <?= htmlspecialchars($inv['invoice_no']) ?></title>
<style>
  *, *::before, *::after { box-sizing:border-box; margin:0; padding:0 }
  body { font-family:'Segoe UI',Arial,sans-serif; font-size:13px; color:#111; background:#fff }
  .page { max-width:800px; margin:0 auto; padding:32px 28px }

  /* ── Header ── */
  .inv-header { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:28px; padding-bottom:18px; border-bottom:2px solid #111 }
  .brand h2   { font-size:20px; font-weight:700 }
  .brand p    { font-size:11px; color:#666; margin-top:4px; line-height:1.6 }
  .brand img  { max-height:56px; max-width:160px; object-fit:contain; margin-bottom:6px }
  .inv-meta   { text-align:right }
  .inv-label  { font-size:10px; text-transform:uppercase; letter-spacing:.08em; color:#999 }
  .inv-num    { font-size:24px; font-weight:800; color:#1d4ed8; margin:3px 0 8px }
  .inv-meta p { font-size:11px; color:#555; line-height:1.7 }

  /* ── Addresses ── */
  .addresses  { display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:22px }
  .addr-box   { background:#f8f9fb; border-radius:6px; padding:12px 14px }
  .addr-box h4 { font-size:10px; text-transform:uppercase; letter-spacing:.08em; color:#999; margin-bottom:6px }
  .addr-box strong { font-size:14px; font-weight:600 }
  .addr-box p  { font-size:11px; color:#555; margin-top:3px; line-height:1.6 }

  /* ── Table ── */
  table { width:100%; border-collapse:collapse; margin-bottom:22px }
  thead th { background:#1d4ed8; color:#fff; padding:8px 10px; font-size:11px; text-align:left; font-weight:600 }
  thead th:last-child,thead th:nth-last-child(2) { text-align:right }
  tbody td { padding:8px 10px; border-bottom:1px solid #e5e7eb; font-size:12px; vertical-align:top }
  tbody tr:last-child td { border-bottom:none }
  tbody tr:nth-child(even) { background:#f9fafb }
  .num { text-align:right }

  /* ── Totals ── */
  .totals { display:flex; justify-content:flex-end; margin-bottom:22px }
  .totals-inner { width:260px }
  .totals-row { display:flex; justify-content:space-between; padding:4px 0; font-size:13px }
  .totals-row.grand { border-top:2px solid #111; margin-top:6px; padding-top:8px; font-weight:700; font-size:15px }
  .totals-row.paid-row  { color:#16a34a }
  .totals-row.due-row   { color:#dc2626; font-weight:700; font-size:15px; border-top:1px dashed #e5e7eb; margin-top:4px; padding-top:6px }

  /* ── Payments ── */
  .payments-section h4 { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:#888; margin-bottom:8px }
  .pmts-table thead th { background:#374151 }

  /* ── Status stamp ── */
  .stamp { position:absolute; top:40px; right:28px; opacity:.12; transform:rotate(-20deg); font-size:52px; font-weight:900; text-transform:uppercase; letter-spacing:4px; pointer-events:none }
  .stamp.paid  { color:#16a34a }
  .stamp.void  { color:#dc2626 }

  /* ── Note ── */
  .note-box { background:#fffbeb; border:1px solid #fde68a; border-radius:6px; padding:10px 14px; font-size:12px; margin-bottom:20px }
  .note-box strong { color:#92400e; font-size:10px; text-transform:uppercase; letter-spacing:.06em }

  /* ── Footer ── */
  .inv-footer { margin-top:32px; text-align:center; font-size:11px; color:#aaa; border-top:1px solid #e5e7eb; padding-top:14px }

  @media print {
    .no-print { display:none }
    .page { padding:20px }
    body { font-size:11px }
    .inv-num { font-size:20px }
  }
</style>
</head>
<body>
<div class="page" style="position:relative">

  <?php if ($inv['status']==='paid'): ?>
    <div class="stamp paid">PAID</div>
  <?php elseif ($inv['status']==='void'): ?>
    <div class="stamp void">VOID</div>
  <?php endif; ?>

  <!-- Print / Back buttons -->
  <div class="no-print" style="display:flex;gap:10px;margin-bottom:20px">
    <button onclick="window.print()" style="padding:7px 18px;background:#1d4ed8;color:#fff;border:none;border-radius:6px;cursor:pointer;font-size:13px">🖨 Print</button>
    <button onclick="history.back()" style="padding:7px 18px;background:#f3f4f6;border:1px solid #d1d5db;border-radius:6px;cursor:pointer;font-size:13px">← Back</button>
  </div>

  <!-- Header -->
  <div class="inv-header">
    <div class="brand">
      <?php if ($logo): ?>
        <img src="<?= $logo ?>" alt="Logo">
      <?php endif; ?>
      <h2><?= htmlspecialchars($profile['company_name'] ?? 'My Company') ?></h2>
      <p>
        <?php if ($profile['address']) echo nl2br(htmlspecialchars($profile['address'])).'<br>'; ?>
        <?php if ($profile['mobile'])  echo htmlspecialchars($profile['mobile']).'<br>'; ?>
        <?php if ($profile['email'])   echo htmlspecialchars($profile['email']); ?>
      </p>
    </div>
    <div class="inv-meta">
      <div class="inv-label">Tax Invoice</div>
      <div class="inv-num"><?= htmlspecialchars($inv['invoice_no']) ?></div>
      <p>
        Date: <strong><?= htmlspecialchars($inv['invoice_date']) ?></strong><br>
        <?php if ($inv['due_date']): ?>
          Due: <strong><?= htmlspecialchars($inv['due_date']) ?></strong><br>
        <?php endif; ?>
        <?php
          $deliveryRef = !empty($inv['so_invoice'])
              ? $inv['so_invoice']
              : ($inv['stock_out_id'] ? '#' . $inv['stock_out_id'] : 'N/A');
        ?>
        Delivery Ref: <strong><?= htmlspecialchars($deliveryRef) ?></strong>
      </p>
    </div>
  </div>

  <!-- Addresses -->
  <div class="addresses">
    <div class="addr-box">
      <h4>Bill To</h4>
      <strong><?= htmlspecialchars($inv['company']) ?></strong>
      <?php if ($inv['co_address']): ?><p><?= nl2br(htmlspecialchars($inv['co_address'])) ?></p><?php endif; ?>
      <?php if ($inv['co_mobile']):  ?><p><?= htmlspecialchars($inv['co_mobile']) ?></p><?php endif; ?>
    </div>
    <div class="addr-box">
      <h4>From</h4>
      <strong><?= htmlspecialchars($profile['company_name'] ?? '') ?></strong>
      <?php if ($profile['address']): ?><p><?= nl2br(htmlspecialchars($profile['address'])) ?></p><?php endif; ?>
    </div>
  </div>

  <!-- Line items -->
  <table>
    <thead>
      <tr>
        <th style="width:40px">#</th>
        <th>Description</th>
        <th style="width:80px;text-align:right">Qty</th>
        <th style="width:70px">Unit</th>
        <th style="width:100px;text-align:right">Unit Price</th>
        <th style="width:110px;text-align:right">Amount</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($items as $k => $it): ?>
        <tr>
          <td><?= $k+1 ?></td>
          <td><?= htmlspecialchars($it['description']) ?></td>
          <td class="num"><?= rtrim(rtrim(number_format((float)$it['qty'],3),'0'),'.') ?></td>
          <td><?= htmlspecialchars($it['unit']??'') ?></td>
          <td class="num"><?= number_format((float)$it['unit_price'],2) ?></td>
          <td class="num"><strong><?= number_format((float)$it['line_total'],2) ?></strong></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <!-- Totals -->
  <div class="totals">
    <div class="totals-inner">
      <div class="totals-row"><span>Subtotal</span><span><?= number_format((float)$inv['subtotal'],2) ?></span></div>
      <?php if ((float)$inv['discount'] > 0): ?>
        <div class="totals-row"><span>Discount</span><span>-<?= number_format((float)$inv['discount'],2) ?></span></div>
      <?php endif; ?>
      <?php if ((float)$inv['tax_pct'] > 0): ?>
        <div class="totals-row"><span>Tax (<?= $inv['tax_pct'] ?>%)</span><span><?= number_format((float)$inv['tax_amount'],2) ?></span></div>
      <?php endif; ?>
      <div class="totals-row grand"><span>Total</span><span><?= number_format((float)$inv['total'],2) ?></span></div>
      <div class="totals-row paid-row"><span>Paid</span><span><?= number_format($paid,2) ?></span></div>
      <div class="totals-row due-row"><span>Balance Due</span><span><?= number_format($due,2) ?></span></div>
    </div>
  </div>

  <!-- Note -->
  <?php if ($inv['note']): ?>
    <div class="note-box"><strong>Note</strong><br><?= nl2br(htmlspecialchars($inv['note'])) ?></div>
  <?php endif; ?>

  <!-- Payment history -->
  <?php if ($payments): ?>
    <div class="payments-section">
      <h4>Payment History</h4>
      <table class="pmts-table">
        <thead>
          <tr><th>Date</th><th>Method</th><th>Reference</th><th style="text-align:right">Amount</th></tr>
        </thead>
        <tbody>
          <?php foreach ($payments as $p): ?>
            <tr>
              <td><?= htmlspecialchars($p['payment_date']) ?></td>
              <td><?= htmlspecialchars(ucfirst(str_replace('_',' ',$p['method']))) ?></td>
              <td><?= htmlspecialchars($p['reference']?:'—') ?></td>
              <td class="num"><?= number_format((float)$p['amount'],2) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>

  <div class="inv-footer">
    <?= htmlspecialchars($profile['company_name'] ?? '') ?> &bull;
    Generated <?= date('d M Y H:i') ?>
  </div>
</div>
</body>
</html>
