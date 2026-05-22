<?php
// includes/auth.php
// Include this AFTER config.php on every protected page.
// It redirects to login if the user is not authenticated.

if (empty($_SESSION['user_id'])) {
    $redirect = urlencode($_SERVER['REQUEST_URI'] ?? '');
    header('Location: ' . APP_BASE . '/login.php' . ($redirect ? '?redirect=' . $redirect : ''));
    exit;
}

