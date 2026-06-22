<?php
$PAGE = 'Photo Gallery';
require_once __DIR__ . '/includes/admin_header.php';

$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && check_csrf()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = (int)$_POST['id'];
        $row = $pdo->prepare('SELECT image FROM gallery WHERE id=?'); $row->execute([$id]);
        if ($r = $row->fetch()) delete_upload($r['image']);
        $pdo->prepare('DELETE FROM gallery WHERE id=?')->execute([$id]);
        $msg = 'Photo removed.';
    }

    if ($action === 'caption') {
        $pdo->prepare('UPDATE gallery SET caption=?, sort_order=? WHERE id=?')
            ->execute([trim($_POST['caption'] ?? ''), (int)($_POST['sort_order'] ?? 0), (int)$_POST['id']]);
        $msg = 'Updated.';
    }

    if ($action === 'upload') {
        $count = 0;
        if (!empty($_FILES['images']['name'][0])) {
            foreach ($_FILES['images']['name'] as $i => $name) {
                $single = [
                    'name' => $_FILES['images']['name'][$i],
                    'type' => $_FILES['images']['type'][$i],
                    'tmp_name' => $_FILES['images']['tmp_name'][$i],
                    'error' => $_FILES['images']['error'][$i],
                    'size' => $_FILES['images']['size'][$i],
                ];
                $path = handle_upload($single, __DIR__ . '/../assets/uploads/gallery', 'assets/uploads/gallery');
                if ($path) {
                    $pdo->prepare('INSERT INTO gallery (image, caption, sort_order) VALUES (?,?,?)')
                        ->execute([$path, '', $i]);
                    $count++;
                }
            }
        }
        $msg = $count > 0 ? "$count photo(s) uploaded." : 'No valid images uploaded.';
    }
}

$photos = $pdo->query('SELECT * FROM gallery ORDER BY sort_order ASC, id DESC')->fetchAll();
?>
<?php if ($msg): ?><div class="alert alert--ok"><?= e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert--err"><?= e($err) ?></div><?php endif; ?>

<div class="card">
  <h2>Upload Photos</h2>
  <p class="dim">Select multiple images at once. JPG / PNG / WEBP, up to 8MB each.</p>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="upload">
    <input type="file" name="images[]" accept="image/*" multiple required>
    <button type="submit" class="btn-gold">Upload</button>
  </form>
</div>

<div class="card">
  <h2>Gallery (<?= count($photos) ?>)</h2>
  <?php if ($photos): ?>
  <div class="gallery-admin">
    <?php foreach ($photos as $p): ?>
    <div class="ga-item">
      <img src="../<?= e($p['image']) ?>" alt="">
      <form method="post" class="ga-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="caption">
        <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
        <input type="text" name="caption" value="<?= e($p['caption']) ?>" placeholder="Caption">
        <input type="number" name="sort_order" value="<?= (int)$p['sort_order'] ?>" title="Order" class="ga-order">
        <button class="btn-mini">Save</button>
      </form>
      <form method="post" onsubmit="return confirm('Delete this photo?')">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
        <button class="btn-mini btn-mini--danger">Delete</button>
      </form>
    </div>
    <?php endforeach; ?>
  </div>
  <?php else: ?><p class="dim">No photos yet.</p><?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
