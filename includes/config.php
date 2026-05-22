<?php
// ============================================================
//  config.php  –  Database & App Configuration
//  Set DB_* as environment variables in cPanel or .env.
//  Never hardcode credentials in source files.
// ====
define('DB_HOST', 'localhost');
define('DB_USER', 'rmpolybd_einv');
define('DB_PASS', 'r&sM#SJw(lIR3?0b');
define('DB_NAME', 'rmpolybd_einv');
define('DB_CHARSET', 'utf8mb4');

define('APP_NAME', 'Inventory ERP');
define('APP_VERSION', '1.0.0');

// ── Dynamic base path (works in any subdirectory on cPanel) ──
// APP_ROOT  = absolute filesystem path to the erp/ folder
// APP_BASE  = URL prefix e.g. '' if at domain root, '/erp' if at domain.com/erp
define('APP_ROOT', dirname(__DIR__));   // one level up from includes/

(function () {
    // Detect the web root of this app by finding the script path
    // relative to DOCUMENT_ROOT, then strip the file portion.
    $docRoot  = rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', '/');
    $appRoot  = rtrim(APP_ROOT, '/');
    $base     = str_replace($docRoot, '', $appRoot);
    $base     = rtrim($base, '/');
    define('APP_BASE', $base);          // e.g. '' or '/erp' or '/public_html/erp'
})();

define('UPLOAD_DIR', APP_ROOT . '/uploads/logos/');
define('UPLOAD_URL', APP_BASE . '/uploads/logos/');

// ──────────────────────────────────────────────
//  PDO Connection (singleton)
// ──────────────────────────────────────────────
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            http_response_code(500);
            die(json_encode(['success' => false, 'error' => 'Database connection failed: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}

// ──────────────────────────────────────────────
//  Helpers
// ──────────────────────────────────────────────
function json_response(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function sanitize(string $str): string {
    return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
}

function get_setting(string $key, string $default = ''): string {
    static $cache = [];
    if (!isset($cache[$key])) {
        $stmt = db()->prepare('SELECT key_value FROM app_settings WHERE key_name = ?');
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        $cache[$key] = $row ? $row['key_value'] : $default;
    }
    return $cache[$key];
}

function set_setting(string $key, string $value): void {
    $stmt = db()->prepare('INSERT INTO app_settings (key_name, key_value) VALUES (?,?)
                           ON DUPLICATE KEY UPDATE key_value = VALUES(key_value)');
    $stmt->execute([$key, $value]);
}

function get_dropdown(string $type): array {
    $stmt = db()->prepare('SELECT id, value FROM dropdown_values WHERE type = ? ORDER BY value ASC');
    $stmt->execute([$type]);
    return $stmt->fetchAll();
}

function auto_invoice(): string {
    $stmt = db()->query('SELECT MAX(id) AS max_id FROM stock_out');
    $row  = $stmt->fetch();
    $next = ($row['max_id'] ?? 0) + 1;
    return 'INV-' . str_pad($next, 6, '0', STR_PAD_LEFT);
}

// ── PHP 7.4 polyfills ────────────────────────────────────────
if (!function_exists('str_starts_with')) {
    function str_starts_with(string $haystack, string $needle): bool {
        return strncmp($haystack, $needle, strlen($needle)) === 0;
    }
}
if (!function_exists('str_ends_with')) {
    function str_ends_with(string $haystack, string $needle): bool {
        return $needle === '' || substr($haystack, -strlen($needle)) === $needle;
    }
}

// ── Session (guard against double-start in AJAX calls) ────────
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ── Auth helpers (available everywhere after config is loaded) ─
if (!function_exists('current_user')) {
    function current_user(): array {
        return [
            'id'        => $_SESSION['user_id'] ?? null,
            'username'  => $_SESSION['username'] ?? '',
            'full_name' => $_SESSION['full_name'] ?? '',
            'role'      => $_SESSION['role'] ?? '',
        ];
    }
}

if (!function_exists('is_admin')) {
    function is_admin(): bool {
        return ($_SESSION['role'] ?? '') === 'admin';
    }
}
