<?php
$PAGE = 'Profile & Story';
require_once __DIR__ . '/includes/admin_header.php';

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && check_csrf()) {

    // ---- Change password ----
    if (isset($_POST['change_password'])) {
        $cur = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $stmt = $pdo->prepare('SELECT * FROM admins WHERE id = ?');
        $stmt->execute([$_SESSION['admin_id']]);
        $admin = $stmt->fetch();
        if (!$admin || !password_verify($cur, $admin['password'])) {
            $err = 'Current password is incorrect.';
        } elseif (strlen($new) < 6) {
            $err = 'New password must be at least 6 characters.';
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $pdo->prepare('UPDATE admins SET password = ? WHERE id = ?')->execute([$hash, $admin['id']]);
            $msg = 'Password updated successfully.';
        }
    }

    // ---- Save all settings ----
    else {
        $keys = [
            'full_name','title','epitaph','hero_quote','birth_date','death_date','obituary',
            'service_date','service_time','service_venue','service_address','service_map','burial_note',
            'donation_title','donation_text','donation_goal','currency',
            'paystack_public','paystack_secret','site_url','contact_phone','contact_email'
        ];
        foreach ($keys as $k) {
            if (isset($_POST[$k])) set_setting($pdo, $k, trim($_POST[$k]));
        }

        // Portrait upload
        if (!empty($_FILES['portrait']['name'])) {
            $path = handle_upload($_FILES['portrait'],
                __DIR__ . '/../assets/uploads/portrait',
                'assets/uploads/portrait');
            if ($path) {
                delete_upload(setting($pdo, 'portrait'));
                set_setting($pdo, 'portrait', $path);
            } else {
                $err = 'Portrait upload failed (use JPG/PNG/WEBP up to 8MB).';
            }
        }
        if (!$err) $msg = 'Changes saved.';
    }
    // refresh cache
    $reload = $pdo->query('SELECT skey, svalue FROM settings');
}

$s = [];
foreach ($pdo->query('SELECT skey, svalue FROM settings') as $row) $s[$row['skey']] = $row['svalue'];
function v($s, $k){ return e($s[$k] ?? ''); }
?>

<?php if ($msg): ?><div class="alert alert--ok"><?= e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert--err"><?= e($err) ?></div><?php endif; ?>

<form method="post" enctype="multipart/form-data" class="editor">
  <?= csrf_field() ?>

  <div class="card">
    <h2>The Profile</h2>
    <div class="field-grid">
      <label class="fld"><span>Full name</span>
        <input type="text" name="full_name" value="<?= v($s,'full_name') ?>"></label>
      <label class="fld"><span>Title / subtitle</span>
        <input type="text" name="title" value="<?= v($s,'title') ?>"></label>
      <label class="fld"><span>Birth date</span>
        <input type="date" name="birth_date" value="<?= v($s,'birth_date') ?>"></label>
      <label class="fld"><span>Date of passing</span>
        <input type="date" name="death_date" value="<?= v($s,'death_date') ?>"></label>
      <label class="fld"><span>Hero quote (small, above portrait)</span>
        <input type="text" name="hero_quote" value="<?= v($s,'hero_quote') ?>"></label>
      <label class="fld"><span>Epitaph (italic line under dates)</span>
        <input type="text" name="epitaph" value="<?= v($s,'epitaph') ?>"></label>
    </div>
    <label class="fld"><span>Portrait photo</span>
      <input type="file" name="portrait" accept="image/*"></label>
    <?php if (!empty($s['portrait'])): ?>
      <div class="preview"><img src="../<?= v($s,'portrait') ?>" alt="portrait"></div>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2>Obituary / Life Story</h2>
    <p class="dim">Separate paragraphs with a blank line.</p>
    <label class="fld fld--full"><textarea name="obituary" rows="12"><?= v($s,'obituary') ?></textarea></label>
  </div>

  <div class="card">
    <h2>Funeral Service Details</h2>
    <div class="field-grid">
      <label class="fld"><span>Service date</span>
        <input type="date" name="service_date" value="<?= v($s,'service_date') ?>"></label>
      <label class="fld"><span>Service time</span>
        <input type="text" name="service_time" value="<?= v($s,'service_time') ?>" placeholder="9:00 AM"></label>
      <label class="fld"><span>Venue</span>
        <input type="text" name="service_venue" value="<?= v($s,'service_venue') ?>"></label>
      <label class="fld"><span>Address</span>
        <input type="text" name="service_address" value="<?= v($s,'service_address') ?>"></label>
      <label class="fld"><span>Google Maps link</span>
        <input type="url" name="service_map" value="<?= v($s,'service_map') ?>"></label>
      <label class="fld"><span>Burial / reception note</span>
        <input type="text" name="burial_note" value="<?= v($s,'burial_note') ?>"></label>
    </div>
  </div>

  <div class="card">
    <h2>Donation Section</h2>
    <div class="field-grid">
      <label class="fld"><span>Donation heading</span>
        <input type="text" name="donation_title" value="<?= v($s,'donation_title') ?>"></label>
      <label class="fld"><span>Currency</span>
        <select name="currency">
          <?php foreach (['GHS','NGN','USD','GBP','EUR','KES','ZAR'] as $c): ?>
            <option value="<?= $c ?>" <?= ($s['currency'] ?? '')===$c?'selected':'' ?>><?= $c ?></option>
          <?php endforeach; ?>
        </select></label>
      <label class="fld"><span>Fundraising goal</span>
        <input type="number" name="donation_goal" value="<?= v($s,'donation_goal') ?>" step="1"></label>
    </div>
    <label class="fld"><span>Donation message</span>
      <textarea name="donation_text" rows="3"><?= v($s,'donation_text') ?></textarea></label>
  </div>

  <div class="card">
    <h2>Paystack Keys</h2>
    <p class="dim">From your Paystack dashboard → Settings → API Keys &amp; Webhooks.</p>
    <label class="fld"><span>Public key (pk_…)</span>
      <input type="text" name="paystack_public" value="<?= v($s,'paystack_public') ?>"></label>
    <label class="fld"><span>Secret key (sk_…) — kept on the server</span>
      <input type="text" name="paystack_secret" value="<?= v($s,'paystack_secret') ?>"></label>
    <label class="fld"><span>Public site URL (used by the QR code)</span>
      <input type="url" name="site_url" value="<?= v($s,'site_url') ?>" placeholder="https://yourdomain.com/tribute/"></label>
  </div>

  <div class="card">
    <h2>Contact (shown in footer)</h2>
    <div class="field-grid">
      <label class="fld"><span>Phone</span>
        <input type="text" name="contact_phone" value="<?= v($s,'contact_phone') ?>"></label>
      <label class="fld"><span>Email</span>
        <input type="email" name="contact_email" value="<?= v($s,'contact_email') ?>"></label>
    </div>
  </div>

  <div class="save-bar">
    <button type="submit" class="btn-gold">Save All Changes</button>
  </div>
</form>

<form method="post" class="card">
  <?= csrf_field() ?>
  <input type="hidden" name="change_password" value="1">
  <h2>Change Password</h2>
  <div class="field-grid">
    <label class="fld"><span>Current password</span>
      <input type="password" name="current_password" required></label>
    <label class="fld"><span>New password</span>
      <input type="password" name="new_password" required></label>
  </div>
  <button type="submit" class="btn-ghost">Update Password</button>
</form>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>