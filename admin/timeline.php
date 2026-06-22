<?php
$PAGE = 'Life Timeline';
require_once __DIR__ . '/includes/admin_header.php';

$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && check_csrf()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = (int)$_POST['id'];
        $row = $pdo->prepare('SELECT image FROM timeline WHERE id=?'); $row->execute([$id]);
        if ($r = $row->fetch()) delete_upload($r['image']);
        $pdo->prepare('DELETE FROM timeline WHERE id=?')->execute([$id]);
        $msg = 'Entry deleted.';
    }

    if ($action === 'save') {
        $id    = (int)($_POST['id'] ?? 0);
        $year  = trim($_POST['year'] ?? '');
        $title = trim($_POST['title'] ?? '');
        $body  = trim($_POST['body'] ?? '');
        $order = (int)($_POST['sort_order'] ?? 0);

        $image = null;
        if (!empty($_FILES['image']['name'])) {
            $image = handle_upload($_FILES['image'], __DIR__ . '/../assets/uploads/timeline', 'assets/uploads/timeline');
        }

        if ($title === '' || $year === '') {
            $err = 'Year and title are required.';
        } elseif ($id > 0) {
            if ($image) {
                $old = $pdo->prepare('SELECT image FROM timeline WHERE id=?'); $old->execute([$id]);
                if ($o = $old->fetch()) delete_upload($o['image']);
                $pdo->prepare('UPDATE timeline SET year=?,title=?,body=?,sort_order=?,image=? WHERE id=?')
                    ->execute([$year,$title,$body,$order,$image,$id]);
            } else {
                $pdo->prepare('UPDATE timeline SET year=?,title=?,body=?,sort_order=? WHERE id=?')
                    ->execute([$year,$title,$body,$order,$id]);
            }
            $msg = 'Entry updated.';
        } else {
            $pdo->prepare('INSERT INTO timeline (year,title,body,sort_order,image) VALUES (?,?,?,?,?)')
                ->execute([$year,$title,$body,$order,$image]);
            $msg = 'Entry added.';
        }
    }
}

$items = $pdo->query('SELECT * FROM timeline ORDER BY sort_order ASC, year ASC')->fetchAll();
$edit = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM timeline WHERE id=?'); $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch();
}
?>
<?php if ($msg): ?><div class="alert alert--ok"><?= e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert--err"><?= e($err) ?></div><?php endif; ?>

<div class="card">
  <h2><?= $edit ? 'Edit Entry' : 'Add Timeline Entry' ?></h2>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= $edit ? (int)$edit['id'] : 0 ?>">
    <div class="field-grid">
      <label class="fld"><span>Year</span>
        <input type="text" name="year" value="<?= e($edit['year'] ?? '') ?>" required></label>
      <label class="fld"><span>Title</span>
        <input type="text" name="title" value="<?= e($edit['title'] ?? '') ?>" required></label>
      <label class="fld"><span>Sort order</span>
        <input type="number" name="sort_order" value="<?= e($edit['sort_order'] ?? count($items)+1) ?>"></label>
      <label class="fld"><span>Image (optional)</span>
        <input type="file" name="image" accept="image/*"></label>
    </div>
    <label class="fld"><span>Description</span>
      <textarea name="body" rows="3"><?= e($edit['body'] ?? '') ?></textarea></label>
    <button type="submit" class="btn-gold"><?= $edit ? 'Update Entry' : 'Add Entry' ?></button>
    <?php if ($edit): ?><a href="timeline.php" class="btn-ghost">Cancel</a><?php endif; ?>
  </form>
</div>

<div class="card">
  <h2>Timeline (<?= count($items) ?>)</h2>
  <?php if ($items): ?>
  <table class="table">
    <thead><tr><th>Order</th><th>Year</th><th>Title</th><th>Image</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($items as $it): ?>
      <tr>
        <td class="dim"><?= e($it['sort_order']) ?></td>
        <td><strong><?= e($it['year']) ?></strong></td>
        <td><?= e($it['title']) ?><br><span class="dim"><?= e(mb_strimwidth($it['body'],0,70,'…')) ?></span></td>
        <td><?php if ($it['image']): ?><img class="thumb" src="../<?= e($it['image']) ?>"><?php else: ?><span class="dim">—</span><?php endif; ?></td>
        <td class="row-actions">
          <a href="timeline.php?edit=<?= (int)$it['id'] ?>" class="btn-mini">Edit</a>
          <form method="post" onsubmit="return confirm('Delete this entry?')" style="display:inline">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
            <button class="btn-mini btn-mini--danger">Delete</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php else: ?><p class="dim">No entries yet.</p><?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
