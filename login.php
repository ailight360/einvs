<?php
require_once 'includes/config.php';

// If already logged in, redirect to dashboard
if (!empty($_SESSION['user_id'])) {
    header('Location: ' . APP_BASE . '/index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please enter username and password.';
    } else {
        $stmt = db()->prepare('SELECT id, username, password_hash, full_name, role FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role']      = $user['role'];

            // Safe redirect: only allow relative paths on this app (prevent open redirect)
            $redirect = $_GET['redirect'] ?? '';
            $base = ltrim(APP_BASE, '/');
            $path = ltrim($redirect, '/');
            // Reject: empty, external URLs (http/https), protocol-relative (//), or paths not under APP_BASE
            if ($redirect === ''
                || preg_match('#^https?://#i', $redirect)
                || str_starts_with($redirect, '//')
                || ($base !== '' && !str_starts_with($path, $base . '/') && $path !== $base)
            ) {
                $redirect = APP_BASE . '/index.php';
            }
            header('Location: ' . $redirect);
            exit;
        } else {
            $error = 'Invalid username or password.';
        }
    }
}

// Try to get app name / logo from DB (graceful fallback if DB not yet set up)
$appName = APP_NAME;
$logo    = '';
try {
    $profile = db()->query('SELECT company_name, logo FROM company_profile WHERE id=1')->fetch();
    if ($profile) {
        $appName = $profile['company_name'] ?: APP_NAME;
        if (!empty($profile['logo'])) {
            $logo = UPLOAD_URL . htmlspecialchars($profile['logo'], ENT_QUOTES, 'UTF-8');
        }
    }
} catch (Exception $e) { /* ignore – DB may not be set up yet */ }
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — <?= sanitize($appName) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@300;400;500;600;700&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/app.css">
<style>
  body { display:flex; align-items:center; justify-content:center; min-height:100vh; background:var(--bg); }
  .login-wrap {
    width: 100%; max-width: 400px; padding: 24px 16px;
  }
  .login-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-lg);
    padding: 40px 36px 36px;
  }
  .login-brand {
    display: flex; flex-direction: column; align-items: center; gap: 12px;
    margin-bottom: 32px; text-align: center;
  }
  .login-logo {
    width: 56px; height: 56px; border-radius: 14px; object-fit: contain;
    background: var(--sidebar-bg); padding: 8px;
  }
  .login-icon {
    width: 56px; height: 56px; border-radius: 14px;
    background: var(--sidebar-bg); display: flex; align-items: center; justify-content: center;
    color: #fff; font-size: 24px; font-weight: 700; letter-spacing: -1px;
  }
  .login-brand h1 { font-size: 1.35rem; font-weight: 600; color: var(--text); margin: 0; }
  .login-brand p  { font-size: .82rem; color: var(--text-3); margin: 0; }
  .form-group { margin-bottom: 18px; }
  .form-group label { display:block; font-size:.82rem; font-weight:500; color:var(--text-2); margin-bottom:6px; }
  .form-group input {
    width:100%; padding:9px 12px; border:1px solid var(--border);
    border-radius: var(--radius); background: var(--surface-2); color: var(--text);
    font-size:.92rem; transition: border-color .15s, box-shadow .15s;
    outline: none;
  }
  .form-group input:focus {
    border-color: var(--accent); box-shadow: 0 0 0 3px var(--accent-subtle);
  }
  .login-btn {
    width:100%; padding:10px; background: var(--accent); color:#fff; border:none;
    border-radius: var(--radius); font-size:.95rem; font-weight:600; cursor:pointer;
    transition: background .15s, transform .1s; margin-top: 8px;
  }
  .login-btn:hover  { background: var(--accent-hover); }
  .login-btn:active { transform: scale(.98); }
  .login-error {
    background: color-mix(in srgb, var(--danger) 10%, transparent);
    border: 1px solid color-mix(in srgb, var(--danger) 30%, transparent);
    color: var(--danger); border-radius: var(--radius);
    padding: 10px 14px; font-size: .85rem; margin-bottom: 18px; text-align: center;
  }
  .login-footer { text-align:center; margin-top:20px; font-size:.78rem; color:var(--text-3); }
</style>
</head>
<body>
<div class="login-wrap">
  <div class="login-card">
    <div class="login-brand">
      <?php if ($logo): ?>
        <img src="<?= $logo ?>" alt="Logo" class="login-logo">
      <?php else: ?>
        <div class="login-icon"><span>E</span></div>
      <?php endif; ?>
      <h1><?= sanitize($appName) ?></h1>
      <p>Sign in to your account</p>
    </div>

    <?php if ($error): ?>
      <div class="login-error"><?= sanitize($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="">
      <div class="form-group">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" autocomplete="username"
               value="<?= sanitize($_POST['username'] ?? '') ?>" required autofocus>
      </div>
      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" autocomplete="current-password" required>
      </div>
      <button type="submit" class="login-btn">Sign In</button>
    </form>
  </div>
  <div class="login-footer"><?= sanitize($appName) ?> &copy; <?= date('Y') ?></div>
</div>
</body>
</html>
