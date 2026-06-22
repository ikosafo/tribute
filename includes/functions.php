<?php
/* ============================================================
 *  includes/functions.php
 *  Shared helper functions
 * ============================================================ */

/** HTML-escape output */
function e($v) {
    return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');
}

/** Fetch ALL settings as an associative array (cached per request) */
function all_settings(PDO $pdo): array {
    static $cache = null;
    if ($cache !== null) return $cache;
    $cache = [];
    foreach ($pdo->query('SELECT skey, svalue FROM settings') as $row) {
        $cache[$row['skey']] = $row['svalue'];
    }
    return $cache;
}

/** Get a single setting with optional default */
function setting(PDO $pdo, string $key, $default = '') {
    $s = all_settings($pdo);
    return $s[$key] ?? $default;
}

/** Update (or insert) a setting */
function set_setting(PDO $pdo, string $key, $value): void {
    $stmt = $pdo->prepare(
        'INSERT INTO settings (skey, svalue) VALUES (:k, :v)
         ON DUPLICATE KEY UPDATE svalue = :v2'
    );
    $stmt->execute([':k' => $key, ':v' => $value, ':v2' => $value]);
}

/** Format a date like "12 April 1948" */
function pretty_date($date): string {
    if (!$date) return '';
    $ts = strtotime($date);
    return $ts ? date('j F Y', $ts) : e($date);
}

/** Year only */
function year_of($date): string {
    if (!$date) return '';
    $ts = strtotime($date);
    return $ts ? date('Y', $ts) : '';
}

/** Money format */
function money($amount, $currency = 'GHS'): string {
    $symbols = ['GHS' => '₵', 'NGN' => '₦', 'USD' => '$', 'GBP' => '£', 'EUR' => '€', 'KES' => 'KSh', 'ZAR' => 'R'];
    $sym = $symbols[$currency] ?? ($currency . ' ');
    return $sym . number_format((float)$amount, 2);
}

/** Convert newlines in stored text to paragraphs (safely escaped) */
function paragraphs($text): string {
    $blocks = preg_split("/\n\s*\n/", trim($text ?? ''));
    $out = '';
    foreach ($blocks as $b) {
        $b = trim($b);
        if ($b === '') continue;
        $out .= '<p>' . nl2br(e($b)) . '</p>';
    }
    return $out;
}

/** Is an admin currently logged in? */
function is_logged_in(): bool {
    return !empty($_SESSION['admin_id']);
}

/** Require login or redirect to login page */
function require_login(): void {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

/** CSRF token helpers */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}
function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}
function check_csrf(): bool {
    return isset($_POST['csrf']) && hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf']);
}

/**
 * Handle a file upload. Returns the stored relative path or null.
 * $destDir is an absolute filesystem directory.
 */
function handle_upload(array $file, string $destDir, string $publicPrefix): ?string {
    if (empty($file['name']) || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
                'gif' => 'image/gif', 'webp' => 'image/webp'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!isset($allowed[$ext])) return null;
    if ($file['size'] > 8 * 1024 * 1024) return null;          // 8MB cap

    if (!is_dir($destDir)) mkdir($destDir, 0775, true);
    $name = bin2hex(random_bytes(8)) . '.' . $ext;
    $target = rtrim($destDir, '/') . '/' . $name;

    if (!move_uploaded_file($file['tmp_name'], $target)) return null;
    return rtrim($publicPrefix, '/') . '/' . $name;
}

/** Delete an uploaded file given its public path (best-effort) */
function delete_upload(?string $publicPath): void {
    if (!$publicPath) return;
    $abs = __DIR__ . '/../' . ltrim($publicPath, '/');
    if (is_file($abs)) @unlink($abs);
}
