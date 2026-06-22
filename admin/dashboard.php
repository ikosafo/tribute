<?php
$PAGE = 'Overview';
require_once __DIR__ . '/includes/admin_header.php';

$s = all_settings($pdo);
$currency    = $s['currency'] ?? 'GHS';
$totalRaised = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM donations WHERE status='success'")->fetchColumn();
$donorCount  = (int)$pdo->query("SELECT COUNT(*) FROM donations WHERE status='success'")->fetchColumn();
$pendingTrib = (int)$pdo->query("SELECT COUNT(*) FROM tributes WHERE approved=0")->fetchColumn();
$approvedTrib= (int)$pdo->query("SELECT COUNT(*) FROM tributes WHERE approved=1")->fetchColumn();
$photoCount  = (int)$pdo->query("SELECT COUNT(*) FROM gallery")->fetchColumn();
$goal        = (float)($s['donation_goal'] ?? 0);
$pct         = $goal > 0 ? min(100, round($totalRaised / $goal * 100)) : 0;
$recent      = $pdo->query("SELECT * FROM donations WHERE status='success' ORDER BY created_at DESC LIMIT 6")->fetchAll();

// Paystack config check
$pkOk = strpos($s['paystack_public'] ?? '', 'pk_') === 0;
$skOk = strpos($s['paystack_secret'] ?? '', 'sk_') === 0;
?>

<?php if (!$pkOk || !$skOk): ?>
<div class="alert alert--warn">
  ⚠️ Paystack keys are not set yet. Go to <a href="settings.php">Profile &amp; Story → Paystack</a> and add your public &amp; secret keys to enable donations.
</div>
<?php endif; ?>

<div class="stat-grid">
  <div class="stat">
    <span class="stat__label">Total Raised</span>
    <span class="stat__value"><?= money($totalRaised, $currency) ?></span>
    <?php if ($goal > 0): ?><div class="stat__bar"><span style="width:<?= $pct ?>%"></span></div><span class="stat__sub"><?= $pct ?>% of <?= money($goal, $currency) ?></span><?php endif; ?>
  </div>
  <div class="stat">
    <span class="stat__label">Donors</span>
    <span class="stat__value"><?= $donorCount ?></span>
    <span class="stat__sub">kind contributions</span>
  </div>
  <div class="stat">
    <span class="stat__label">Tributes</span>
    <span class="stat__value"><?= $approvedTrib ?></span>
    <span class="stat__sub"><?= $pendingTrib ?> awaiting approval</span>
  </div>
  <div class="stat">
    <span class="stat__label">Gallery Photos</span>
    <span class="stat__value"><?= $photoCount ?></span>
    <span class="stat__sub">images live</span>
  </div>
</div>

<?php if ($pendingTrib > 0): ?>
<div class="alert alert--info">
  📝 You have <strong><?= $pendingTrib ?></strong> tribute<?= $pendingTrib > 1 ? 's' : '' ?> waiting for approval.
  <a href="tributes.php">Review now →</a>
</div>
<?php endif; ?>

<div class="card">
  <h2>Recent Donations</h2>
  <?php if ($recent): ?>
  <table class="table">
    <thead><tr><th>Donor</th><th>Amount</th><th>Message</th><th>Date</th></tr></thead>
    <tbody>
      <?php foreach ($recent as $d): ?>
      <tr>
        <td><?= e($d['name'] ?: 'Anonymous') ?><br><span class="dim"><?= e($d['email']) ?></span></td>
        <td class="amount"><?= money($d['amount'], $d['currency']) ?></td>
        <td><?= e($d['message'] ?: '—') ?></td>
        <td class="dim"><?= date('j M Y', strtotime($d['created_at'])) ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php else: ?>
    <p class="dim">No donations recorded yet.</p>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
