<?php
require_once 'includes/config.php';
require_once 'includes/header.php';
include_layout_header('Dashboard', 'dashboard');

// Quick stats
$totalIn  = db()->query('SELECT COUNT(*) FROM stock_in')->fetchColumn();
$totalOut = db()->query('SELECT COUNT(*) FROM stock_out')->fetchColumn();
$totalDd  = db()->query('SELECT COUNT(*) FROM dropdown_values')->fetchColumn();
$totalCo  = db()->query('SELECT COUNT(*) FROM companies')->fetchColumn();
$totalGp  = db()->query('SELECT COUNT(*) FROM group_products')->fetchColumn();
$totalRe  = db()->query('SELECT COUNT(*) FROM resin_records')->fetchColumn();

// Recent stock in
$recentIn = db()->query('
  SELECT s.id, s.date, s.shift, d.value AS mfg
  FROM stock_in s JOIN dropdown_values d ON s.mfg_id=d.id
  ORDER BY s.id DESC LIMIT 5
')->fetchAll();

// Recent stock out
$recentOut = db()->query('
  SELECT s.id, s.date, s.invoice, c.name AS company
  FROM stock_out s JOIN companies c ON s.company_id=c.id
  ORDER BY s.id DESC LIMIT 5
')->fetchAll();
?>

<div class="stats-row">
  <div class="stat-card">
    <div class="stat-label">Stock In</div>
    <div class="stat-value"><?= number_format($totalIn) ?></div>
    <div class="stat-sub">Total entries</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Stock Out</div>
    <div class="stat-value"><?= number_format($totalOut) ?></div>
    <div class="stat-sub">Total entries</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Products</div>
    <div class="stat-value"><?= number_format($totalDd) ?></div>
    <div class="stat-sub">Dropdown values</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Group Products</div>
    <div class="stat-value"><?= number_format($totalGp) ?></div>
    <div class="stat-sub">Defined groups</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Companies</div>
    <div class="stat-value"><?= number_format($totalCo) ?></div>
    <div class="stat-sub">Customers</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Resin Records</div>
    <div class="stat-value"><?= number_format($totalRe) ?></div>
    <div class="stat-sub">Transactions</div>
  </div>
</div>

<div class="grid-2">
  <!-- Recent Stock In -->
  <div class="card">
    <div class="card-header">
      <span class="card-title">Recent Stock In</span>
      <a href="modules/stock_in/index.php" class="btn btn-ghost btn-sm">View All</a>
    </div>
    <?php if ($recentIn): ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>#</th><th>Date</th><th>Shift</th><th>MFG</th></tr></thead>
        <tbody>
          <?php foreach ($recentIn as $r): ?>
          <tr>
            <td><span class="badge badge-gray"><?= (int)$r['id'] ?></span></td>
            <td><?= htmlspecialchars($r['date'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><span class="badge <?= $r['shift']==='day'?'badge-orange':'badge-blue' ?>"><?= ucfirst($r['shift']) ?></span></td>
            <td><?= sanitize($r['mfg']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?>
      <div class="empty-state">
        <svg viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
        <p>No stock in records yet.</p>
      </div>
    <?php endif; ?>
  </div>

  <!-- Recent Stock Out -->
  <div class="card">
    <div class="card-header">
      <span class="card-title">Recent Stock Out</span>
      <a href="modules/stock_out/index.php" class="btn btn-ghost btn-sm">View All</a>
    </div>
    <?php if ($recentOut): ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>#</th><th>Date</th><th>Invoice</th><th>Company</th></tr></thead>
        <tbody>
          <?php foreach ($recentOut as $r): ?>
          <tr>
            <td><span class="badge badge-gray"><?= (int)$r['id'] ?></span></td>
            <td><?= htmlspecialchars($r['date'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><span class="badge badge-green"><?= sanitize($r['invoice'] ?? '—') ?></span></td>
            <td><?= sanitize($r['company']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?>
      <div class="empty-state">
        <svg viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 16 12 21 7 16"/><line x1="12" y1="21" x2="12" y2="9"/></svg>
        <p>No stock out records yet.</p>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- Quick links -->
<div class="card" style="margin-top:20px">
  <div class="card-header"><span class="card-title">Quick Actions</span></div>
  <div style="display:flex;flex-wrap:wrap;gap:10px">
    <a href="modules/stock_in/add.php"    class="btn btn-primary">+ New Stock In</a>
    <a href="modules/stock_out/add.php"   class="btn btn-primary">+ New Stock Out</a>
    <a href="modules/resin/index.php"     class="btn btn-ghost">Resin Entry</a>
    <a href="modules/inventory/index.php" class="btn btn-ghost">View Inventory</a>
    <a href="modules/settings/index.php"  class="btn btn-ghost">Settings</a>
  </div>
</div>

<?php
require_once 'includes/footer.php';
include_layout_footer();
?>
