<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) die('Invalid ID');

$q = db()->prepare('
    SELECT qt.*, c.name AS company, c.address AS co_address, c.mobile AS co_mobile
    FROM quotations qt
    JOIN companies c ON qt.company_id = c.id
    WHERE qt.id = ?');
$q->execute([$id]);
$q = $q->fetch();
if (!$q) die('Quotation not found');

$items = db()->prepare('SELECT * FROM quotation_items WHERE quote_id=? ORDER BY sort_order, id');
$items->execute([$id]);
$items = $items->fetchAll();

$profile = db()->query('SELECT * FROM company_profile WHERE id=1')->fetch();
$logo = '';
if (!empty($profile['logo'])) {
    $logo = UPLOAD_URL . htmlspecialchars($profile['logo'], ENT_QUOTES, 'UTF-8');
}

$status_labels = [
    'draft'    => ['DRAFT',    '#6b7280'],
    'sent'     => ['',         ''],
    'accepted' => ['ACCEPTED', '#16a34a'],
    'rejected' => ['REJECTED', '#dc2626'],
    'expired'  => ['EXPIRED',  '#d97706'],
];
[$stamp_text, $stamp_color] = $status_labels[$q['status']] ?? ['', ''];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Quotation <?= htmlspecialchars($q['quote_no']) ?></title>
<style>
  *, *::before, *::after { box-sizing:border-box; margin:0; padding:0 }
  body { font-family:'Segoe UI',Arial,sans-serif; font-size:13px; color:#111; background:#fff }
  .page { max-width:800px; margin:0 auto; padding:32px 28px; position:relative }

  /* Header */
  .qh { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:28px; padding-bottom:18px; border-bottom:3px solid #1d4ed8 }
  .brand img  { max-height:56px; max-width:160px; object-fit:contain; display:block; margin-bottom:6px }
  .brand h2   { font-size:20px; font-weight:700 }
  .brand p    { font-size:11px; color:#666; margin-top:4px; line-height:1.7 }
  .qmeta      { text-align:right }
  .qmeta .label { font-size:10px; text-transform:uppercase; letter-spacing:.1em; color:#999; margin-bottom:2px }
  .qmeta .qno   { font-size:24px; font-weight:800; color:#1d4ed8; margin-bottom:6px }
  .qmeta p    { font-size:11px; color:#555; line-height:1.8 }

  /* Addresses */
  .addrs { display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:22px }
  .addr  { background:#f8f9fb; border-radius:6px; padding:12px 14px }
  .addr h4 { font-size:10px; text-transform:uppercase; letter-spacing:.08em; color:#999; margin-bottom:6px }
  .addr strong { font-size:14px; font-weight:600 }
  .addr p  { font-size:11px; color:#555; margin-top:3px; line-height:1.6 }

  /* Table */
  table { width:100%; border-collapse:collapse; margin-bottom:20px; font-size:12px }
  thead th { background:#1d4ed8; color:#fff; padding:9px 10px; text-align:left; font-weight:600 }
  thead th.r { text-align:right }
  tbody td { padding:8px 10px; border-bottom:1px solid #e5e7eb }
  tbody tr:last-child td { border-bottom:none }
  tbody tr:nth-child(even):not(.item-note-row) { background:#f9fafb }
  .item-note-row td { border-bottom:1px solid #e5e7eb; background:#fff !important; padding-top:0 }
  .r { text-align:right }

  /* Totals */
  .totals { display:flex; justify-content:flex-end; margin-bottom:22px }
  .totals-in { width:250px }
  .trow { display:flex; justify-content:space-between; padding:4px 0; font-size:13px }
  .trow.grand { border-top:2px solid #111; margin-top:6px; padding-top:8px; font-weight:700; font-size:16px }

  /* Validity banner */
  .validity { background:#eff6ff; border:1px solid #bfdbfe; border-radius:6px; padding:10px 14px; font-size:12px; margin-bottom:18px; color:#1d4ed8 }

  /* Note / Terms */
  .note-box  { background:#fffbeb; border:1px solid #fde68a; border-radius:6px; padding:10px 14px; font-size:12px; margin-bottom:14px }
  .terms-box { background:#f8f9fb; border:1px solid #e5e7eb; border-radius:6px; padding:10px 14px; font-size:12px; margin-bottom:14px }
  .terms-box h5, .note-box h5 { font-size:10px; text-transform:uppercase; letter-spacing:.07em; color:#999; margin-bottom:5px }

  /* Stamp */
  .stamp { position:absolute; top:60px; right:28px; opacity:.1; transform:rotate(-20deg); font-size:54px; font-weight:900; text-transform:uppercase; letter-spacing:4px; pointer-events:none }

  /* Signature */
  .sign-area { display:grid; grid-template-columns:1fr 1fr; gap:30px; margin-top:32px; padding-top:16px; border-top:1px solid #e5e7eb }
  .sign-box  { text-align:center }
  .sign-line { border-top:1px solid #aaa; margin-top:36px; padding-top:6px; font-size:11px; color:#888 }

  /* Footer */
  .footer { margin-top:28px; text-align:center; font-size:11px; color:#bbb; border-top:1px solid #eee; padding-top:12px }

  @media print {
    .no-print { display:none !important }
    body { font-size:11px }
  }
</style>
</head>
<body>
<div class="page">

  <?php if ($stamp_text): ?>
    <div class="stamp" style="color:<?= $stamp_color ?>"><?= $stamp_text ?></div>
  <?php endif; ?>

  <!-- Toolbar -->
  <div class="no-print" style="display:flex;gap:10px;margin-bottom:20px">
    <button onclick="window.print()" style="padding:7px 18px;background:#1d4ed8;color:#fff;border:none;border-radius:6px;cursor:pointer;font-size:13px">🖨 Print / Save PDF</button>
    <button onclick="history.back()" style="padding:7px 18px;background:#f3f4f6;border:1px solid #d1d5db;border-radius:6px;cursor:pointer;font-size:13px">← Back</button>
  </div>

  <!-- Header -->
  <div class="qh">
    <div class="brand">
      <?php if ($logo): ?>
        <img src="<?= $logo ?>" alt="Logo">
      <?php endif; ?>
      <h2><?= htmlspecialchars($profile['company_name'] ?? 'My Company') ?></h2>
      <p>
        <?php if ($profile['address']) echo nl2br(htmlspecialchars($profile['address'])).'<br>'; ?>
        <?php if ($profile['mobile'])  echo 'Tel: '.htmlspecialchars($profile['mobile']).'<br>'; ?>
        <?php if ($profile['email'])   echo htmlspecialchars($profile['email']); ?>
      </p>
    </div>
    <div class="qmeta">
      <div class="label">Quotation</div>
      <div class="qno"><?= htmlspecialchars($q['quote_no']) ?></div>
      <p>
        Date: <strong><?= htmlspecialchars($q['quote_date']) ?></strong><br>
        <?php if ($q['valid_until']): ?>
          Valid Until: <strong><?= htmlspecialchars($q['valid_until']) ?></strong>
        <?php endif; ?>
      </p>
    </div>
  </div>

  <!-- Addresses -->
  <div class="addrs">
    <div class="addr">
      <h4>Prepared For</h4>
      <strong><?= htmlspecialchars($q['company']) ?></strong>
      <?php if ($q['co_address']): ?><p><?= nl2br(htmlspecialchars($q['co_address'])) ?></p><?php endif; ?>
      <?php if ($q['co_mobile']):  ?><p>📞 <?= htmlspecialchars($q['co_mobile']) ?></p><?php endif; ?>
    </div>
    <div class="addr">
      <h4>Prepared By</h4>
      <strong><?= htmlspecialchars($profile['company_name'] ?? '') ?></strong>
      <?php if ($profile['address']): ?><p><?= nl2br(htmlspecialchars($profile['address'])) ?></p><?php endif; ?>
    </div>
  </div>

  <!-- Validity notice -->
  <?php if ($q['valid_until']): ?>
    <div class="validity">
      ⏳ This quotation is valid until <strong><?= htmlspecialchars($q['valid_until']) ?></strong>.
      Please confirm your acceptance before this date.
    </div>
  <?php endif; ?>

  <!-- Line Items -->
  <table>
    <thead>
      <tr>
        <th style="width:36px">#</th>
        <th>Description</th>
        <th class="r" style="width:80px">Qty</th>
        <th style="width:70px">Unit</th>
        <th class="r" style="width:110px">Unit Price</th>
        <th class="r" style="width:110px">Amount</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($items as $k => $it): ?>
        <tr>
          <td><?= $k+1 ?></td>
          <td><?= htmlspecialchars($it['description']) ?></td>
          <td class="r"><?= rtrim(rtrim(number_format((float)$it['qty'],3),'0'),'.') ?></td>
          <td><?= htmlspecialchars($it['unit']??'') ?></td>
          <td class="r"><?= number_format((float)$it['unit_price'],2) ?></td>
          <td class="r"><strong><?= number_format((float)$it['line_total'],2) ?></strong></td>
        </tr>
        <?php if (!empty($it['note'])): ?>
        <tr class="item-note-row">
          <td></td>
          <td colspan="5" style="padding:2px 10px 8px;font-size:11px;color:#6b7280;font-style:italic"><?= nl2br(htmlspecialchars($it['note'])) ?></td>
        </tr>
        <?php endif; ?>
      <?php endforeach; ?>
    </tbody>
  </table>

  <!-- Totals -->
  <div class="totals">
    <div class="totals-in">
      <div class="trow"><span>Subtotal</span><span><?= number_format((float)$q['subtotal'],2) ?></span></div>
      <?php if ((float)$q['discount'] > 0): ?>
        <div class="trow"><span>Discount</span><span>-<?= number_format((float)$q['discount'],2) ?></span></div>
      <?php endif; ?>
      <?php if ((float)$q['tax_pct'] > 0): ?>
        <div class="trow"><span>Tax (<?= $q['tax_pct'] ?>%)</span><span><?= number_format((float)$q['tax_amount'],2) ?></span></div>
      <?php endif; ?>
      <div class="trow grand"><span>Total</span><span style="color:#1d4ed8"><?= number_format((float)$q['total'],2) ?></span></div>
    </div>
  </div>

  <!-- Note -->
  <?php if ($q['note']): ?>
    <div class="note-box"><h5>Note</h5><?= nl2br(htmlspecialchars($q['note'])) ?></div>
  <?php endif; ?>

  <!-- Terms -->
  <?php if ($q['terms']): ?>
    <div class="terms-box"><h5>Terms &amp; Conditions</h5><?= nl2br(htmlspecialchars($q['terms'])) ?></div>
  <?php endif; ?>

  <!-- Signatures -->
  <div class="sign-area">
    <div class="sign-box">
      <div class="sign-line">Authorized Signature — <?= htmlspecialchars($profile['company_name'] ?? '') ?></div>
    </div>
    <div class="sign-box">
      <div class="sign-line">Accepted By — <?= htmlspecialchars($q['company']) ?></div>
    </div>
  </div>

  <div class="footer">
    <?= htmlspecialchars($profile['company_name'] ?? '') ?> &bull;
    Quotation <?= htmlspecialchars($q['quote_no']) ?> &bull;
    Generated <?= date('d M Y') ?>
  </div>
</div>
</body>
</html>
