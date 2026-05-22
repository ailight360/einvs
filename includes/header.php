<?php
// includes/header.php  –  Called at the top of every page
// Usage: include_layout_header('Page Title', 'module-key');

function include_layout_header(string $title = '', string $active = ''): void {
    require_once __DIR__ . '/config.php';
    require_once __DIR__ . '/auth.php';

    $theme   = get_setting('theme', 'light');
    $accent  = get_setting('accent_color', '#2563eb');
    $layout  = get_setting('layout', 'auto');
    $profile = db()->query('SELECT * FROM company_profile WHERE id=1')->fetch();
    $appName = $profile['company_name'] ?? APP_NAME;

    $logo = '';
    if (!empty($profile['logo'])) {
        $logo = UPLOAD_URL . htmlspecialchars($profile['logo'], ENT_QUOTES, 'UTF-8');
    }

    $base = APP_BASE; // e.g. '' or '/erp'

    // Compute relative depth from APP_ROOT for asset loading
    $scriptFs  = rtrim(str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME']), '/');
    $appRootFs = rtrim(str_replace('\\', '/', APP_ROOT), '/');
    $scriptDir = dirname($scriptFs);
    $relDepth  = 0;
    $tmp = $scriptDir;
    while (strlen($tmp) > strlen($appRootFs) && $relDepth < 10) {
        $tmp = dirname($tmp);
        $relDepth++;
    }
    $assetBase = str_repeat('../', $relDepth);
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= $theme ?>" data-layout="<?= $layout ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= sanitize($title ?: $appName) ?> — <?= sanitize($appName) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@300;400;500;600;700&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= $assetBase ?>assets/css/app.css">
<style>:root { --accent: <?= htmlspecialchars($accent, ENT_QUOTES) ?> }</style>
<script>window.APP_BASE = <?= json_encode($base) ?>;</script>

<!-- PWA -->
<link rel="manifest" href="<?= $assetBase ?>manifest.json">
<meta name="theme-color" content="#111418">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="<?= sanitize($appName) ?>">
<link rel="apple-touch-icon" href="<?= $assetBase ?>assets/icons/icon-192.png">
<link rel="apple-touch-icon" sizes="152x152" href="<?= $assetBase ?>assets/icons/icon-152.png">
<link rel="apple-touch-icon" sizes="192x192" href="<?= $assetBase ?>assets/icons/icon-192.png">
<link rel="icon" type="image/png" sizes="192x192" href="<?= $assetBase ?>assets/icons/icon-192.png">
<link rel="icon" type="image/png" sizes="96x96"  href="<?= $assetBase ?>assets/icons/icon-96.png">
</head>
<body>

<div class="erp-shell">

<!-- ── SIDEBAR ──────────────────────────────────────────── -->
<nav class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <?php if ($logo): ?>
      <img src="<?= $logo ?>" alt="Logo" class="brand-logo">
    <?php else: ?>
      <div class="brand-icon"><span>E</span></div>
    <?php endif; ?>
    <span class="brand-name"><?= sanitize($appName) ?></span>
  </div>

  <ul class="nav-list">
    <li class="nav-item <?= $active === 'dashboard' ? 'active' : '' ?>">
      <a href="<?= $base ?>/index.php">
        <svg viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        <span>Dashboard</span>
      </a>
    </li>

    <li class="nav-group-label">Transactions</li>

    <li class="nav-item <?= str_starts_with($active,'stock_in') ? 'active' : '' ?>">
      <a href="<?= $base ?>/modules/stock_in/index.php">
        <svg viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
        <span>Stock In</span>
      </a>
    </li>

    <li class="nav-item <?= str_starts_with($active,'stock_out') ? 'active' : '' ?>">
      <a href="<?= $base ?>/modules/stock_out/index.php">
        <svg viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 16 12 21 7 16"/><line x1="12" y1="21" x2="12" y2="9"/></svg>
        <span>Stock Out</span>
      </a>
    </li>

    <li class="nav-group-label">Billing</li>

    <li class="nav-item <?= str_starts_with($active,'quotation') ? 'active' : '' ?>">
      <a href="<?= $base ?>/modules/quotation/index.php">
        <svg viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
        <span>Quotations</span>
      </a>
    </li>

    <li class="nav-item <?= str_starts_with($active,'billing') ? 'active' : '' ?>">
      <a href="<?= $base ?>/modules/billing/index.php">
        <svg viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
        <span>Invoices</span>
      </a>
    </li>

    <li class="nav-item <?= str_starts_with($active,'billing_stmt') ? 'active' : '' ?>">
      <a href="<?= $base ?>/modules/billing/statement.php">
        <svg viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
        <span>Statements</span>
      </a>
    </li>

    <li class="nav-group-label">Management</li>

    <li class="nav-item <?= str_starts_with($active,'inventory') ? 'active' : '' ?>">
      <a href="<?= $base ?>/modules/inventory/index.php">
        <svg viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
        <span>Inventory</span>
      </a>
    </li>

    <li class="nav-item <?= str_starts_with($active,'resin') ? 'active' : '' ?>">
      <a href="<?= $base ?>/modules/resin/index.php">
        <svg viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/></svg>
        <span>Resin</span>
      </a>
    </li>

    <li class="nav-group-label">Config</li>

    <li class="nav-item <?= str_starts_with($active,'settings') ? 'active' : '' ?>">
      <a href="<?= $base ?>/modules/settings/index.php">
        <svg viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06A1.65 1.65 0 004.68 15a1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06A1.65 1.65 0 009 4.68a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06A1.65 1.65 0 0019.4 9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z"/></svg>
        <span>Settings</span>
      </a>
    </li>
  </ul>

  <button class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle sidebar">
    <svg viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.8"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
  </button>
</nav>

<!-- ── MAIN CONTENT ──────────────────────────────────────── -->
<div class="main-wrap">
  <header class="topbar">
    <button class="topbar-menu-btn" id="menuBtn" aria-label="Toggle menu">
      <span class="ham-bar"></span>
      <span class="ham-bar"></span>
      <span class="ham-bar"></span>
    </button>
    <h1 class="topbar-title"><?= sanitize($title) ?></h1>
    <div class="topbar-actions">
      <button class="btn-icon" id="themeToggle" title="Toggle theme">
        <svg class="icon-sun" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.8"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
        <svg class="icon-moon" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.8"><path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/></svg>
      </button>
      <div class="topbar-user">
        <div class="topbar-user-avatar" title="<?= sanitize($_SESSION['full_name'] ?? $_SESSION['username'] ?? '') ?>"><?= htmlspecialchars(strtoupper(substr($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'U', 0, 1)), ENT_QUOTES) ?></div>
        <?php
        $csrf_logout = $_SESSION['csrf_logout'] ?? (bin2hex(random_bytes(16)));
        $_SESSION['csrf_logout'] = $csrf_logout;
        ?>
        <form method="POST" action="<?= $base ?>/logout.php" style="display:contents">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_logout, ENT_QUOTES) ?>">
          <button type="submit" class="btn-icon" title="Logout">
            <svg viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/>
              <polyline points="16 17 21 12 16 7"/>
              <line x1="21" y1="12" x2="9" y2="12"/>
            </svg>
          </button>
        </form>
      </div>
    </div>
  </header>
  <div class="page-content">
<?php
}
