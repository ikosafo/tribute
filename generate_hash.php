<?php
/* ============================================================
 *  generate_hash.php  —  UTILITY (DELETE AFTER USE)
 *  Open in browser to create a bcrypt hash, or reset the
 *  admin password directly.
 * ============================================================ */
require_once __DIR__ . '/config/config.php';

$hash = ''; $done = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pw = $_POST['password'] ?? '';
    $hash = password_hash($pw, PASSWORD_DEFAULT);
    if (!empty($_POST['reset_admin'])) {
        $pdo->prepare('UPDATE admins SET password=? WHERE username=?')
            ->execute([$hash, $_POST['username'] ?: 'admin']);
        $done = 'Password for "' . e($_POST['username'] ?: 'admin') . '" has been reset.';
    }
}
?>
<!DOCTYPE html><html><head><meta charset="utf-8">
<title>Password Hash Utility</title>
<style>body{font-family:system-ui;background:#11141d;color:#ece7dc;display:flex;justify-content:center;padding:60px}
.box{max-width:520px;width:100%}input{width:100%;padding:11px;margin:6px 0 16px;border-radius:6px;border:1px solid #c9a86a55;background:#0b0d13;color:#ece7dc}
button{padding:11px 22px;border:0;border-radius:6px;background:#c9a86a;color:#1a1408;cursor:pointer;font-weight:600}
code{display:block;word-break:break-all;background:#0b0d13;padding:14px;border-radius:6px;margin-top:14px;color:#e4d3a8}
.warn{color:#e4c878;margin-top:24px}a{color:#c9a86a}</style></head><body>
<div class="box">
<h2>🔐 Password Hash Utility</h2>
<form method="post">
  <label>Username (for reset)</label>
  <input name="username" value="admin">
  <label>New password</label>
  <input name="password" required>
  <label><input type="checkbox" name="reset_admin" value="1" style="width:auto"> Reset this admin's password now</label><br><br>
  <button type="submit">Generate / Reset</button>
</form>
<?php if ($done): ?><p style="color:#7ee0a8"><?= $done ?></p><?php endif; ?>
<?php if ($hash): ?><strong>Hash:</strong><code><?= e($hash) ?></code><?php endif; ?>
<p class="warn">⚠️ Delete this file (generate_hash.php) once you are done. Then go to <a href="admin/login.php">the admin login</a>.</p>
</div></body></html>
