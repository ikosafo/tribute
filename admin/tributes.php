<?php
$PAGE = 'Tributes';
require_once __DIR__ . '/includes/admin_header.php';

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && check_csrf()) {
    $id = (int)($_POST['id'] ?? 0);
    switch ($_POST['action'] ?? '') {
        case 'approve':
            $pdo->prepare('UPDATE tributes SET approved=1 WHERE id=?')->execute([$id]);
            $msg = 'Tribute approved and now visible.'; break;
        case 'unapprove':
            $pdo->prepare('UPDATE tributes SET approved=0 WHERE id=?')->execute([$id]);
            $msg = 'Tribute hidden.'; break;
        case 'delete':
            $pdo->prepare('DELETE FROM tributes WHERE id=?')->execute([$id]);
            $msg = 'Tribute deleted.'; break;
    }
}

$pending  = $pdo->query('SELECT * FROM tributes WHERE approved=0 ORDER BY created_at DESC')->fetchAll();
$approved = $pdo->query('SELECT * FROM tributes WHERE approved=1 ORDER BY created_at DESC')->fetchAll();

function tribute_row($t) {
    echo '<tr>';
    echo '<td><strong>' . e($t['name']) . '</strong>';
    if ($t['relation']) echo '<br><span class="dim">' . e($t['relation']) . '</span>';
    echo '</td>';
    echo '<td>' . nl2br(e($t['message'])) . '</td>';
    echo '<td class="dim">' . date('j M Y', strtotime($t['created_at'])) . '</td>';
    echo '<td class="row-actions">';
    echo '<form method="post" style="display:inline">' . csrf_field();
    echo '<input type="hidden" name="id" value="' . (int)$t['id'] . '">';
    if ($t['approved']) {
        echo '<input type="hidden" name="action" value="unapprove"><button class="btn-mini">Hide</button></form>';
    } else {
        echo '<input type="hidden" name="action" value="approve"><button class="btn-mini btn-mini--ok">Approve</button></form>';
    }
    echo '<form method="post" style="display:inline" onsubmit="return confirm(\'Delete permanently?\')">' . csrf_field();
    echo '<input type="hidden" name="id" value="' . (int)$t['id'] . '">';
    echo '<input type="hidden" name="action" value="delete"><button class="btn-mini btn-mini--danger">Delete</button></form>';
    echo '</td></tr>';
}
?>
<?php if ($msg): ?><div class="alert alert--ok"><?= e($msg) ?></div><?php endif; ?>

<div class="card">
  <h2>Awaiting Approval (<?= count($pending) ?>)</h2>
  <?php if ($pending): ?>
  <table class="table">
    <thead><tr><th>From</th><th>Message</th><th>Date</th><th></th></tr></thead>
    <tbody><?php foreach ($pending as $t) tribute_row($t); ?></tbody>
  </table>
  <?php else: ?><p class="dim">Nothing pending. 🎉</p><?php endif; ?>
</div>

<div class="card">
  <h2>Published (<?= count($approved) ?>)</h2>
  <?php if ($approved): ?>
  <table class="table">
    <thead><tr><th>From</th><th>Message</th><th>Date</th><th></th></tr></thead>
    <tbody><?php foreach ($approved as $t) tribute_row($t); ?></tbody>
  </table>
  <?php else: ?><p class="dim">No published tributes yet.</p><?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
