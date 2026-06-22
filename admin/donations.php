<?php
require_once __DIR__ . '/../config/config.php';
require_login();

// ---- CSV export ----
if (isset($_GET['export'])) {
    $rows = $pdo->query("SELECT name,email,phone,amount,currency,reference,message,status,created_at FROM donations ORDER BY created_at DESC")->fetchAll();
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="donations.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Name','Email','Phone','Amount','Currency','Reference','Message','Status','Date']);
    foreach ($rows as $r) fputcsv($out, $r);
    fclose($out);
    exit;
}

$PAGE = 'Donations';
require_once __DIR__ . '/includes/admin_header.php';

$currency    = setting($pdo, 'currency', 'GHS');
$total       = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM donations WHERE status='success'")->fetchColumn();
$count       = (int)$pdo->query("SELECT COUNT(*) FROM donations WHERE status='success'")->fetchColumn();
$avg         = $count ? $total / $count : 0;
$donations   = $pdo->query("SELECT * FROM donations ORDER BY created_at DESC")->fetchAll();
?>
<div class="stat-grid">
  <div class="stat"><span class="stat__label">Total Raised</span><span class="stat__value"><?= money($total,$currency) ?></span></div>
  <div class="stat"><span class="stat__label">Contributions</span><span class="stat__value"><?= $count ?></span></div>
  <div class="stat"><span class="stat__label">Average Gift</span><span class="stat__value"><?= money($avg,$currency) ?></span></div>
</div>

<div class="card">
  <div class="card__head">
    <h2>All Donations</h2>
    <?php if ($donations): ?><a href="donations.php?export=1" class="btn-ghost">Export CSV</a><?php endif; ?>
  </div>
  <?php if ($donations): ?>
  <table class="table">
    <thead><tr><th>Donor</th><th>Phone</th><th>Amount</th><th>Message</th><th>Reference</th><th>Date</th></tr></thead>
    <tbody>
      <?php foreach ($donations as $d): ?>
      <tr>
        <td><?= e($d['name'] ?: 'Anonymous') ?><br><span class="dim"><?= e($d['email']) ?></span></td>
        <td><?= e($d['phone'] ?: '—') ?></td>
        <td class="amount"><?= money($d['amount'], $d['currency']) ?></td>
        <td><?= e($d['message'] ?: '—') ?></td>
        <td class="dim mono"><?= e($d['reference']) ?></td>
        <td class="dim"><?= date('j M Y, g:i a', strtotime($d['created_at'])) ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php else: ?><p class="dim">No donations recorded yet.</p><?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>