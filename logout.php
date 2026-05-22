<?php
require_once 'includes/config.php';

// CSRF-protected logout: require POST with valid token
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    // Show a small form so direct GET visits still work via one click
    $token = $_SESSION['csrf_logout'] ?? (bin2hex(random_bytes(16)));
    $_SESSION['csrf_logout'] = $token;
    ?><!DOCTYPE html><html><head><meta charset="utf-8"><title>Logging out…</title></head>
    <body onload="document.getElementById('lf').submit()">
      <form id="lf" method="POST" action="logout.php">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
      </form>
      <p>Logging out…</p>
    </body></html>
    <?php
    exit;
}

// Validate CSRF token
$token = $_POST['csrf_token'] ?? '';
if (!isset($_SESSION['csrf_logout']) || !hash_equals($_SESSION['csrf_logout'], $token)) {
    http_response_code(403);
    exit('Invalid CSRF token.');
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

header('Location: ' . APP_BASE . '/login.php');
exit;
