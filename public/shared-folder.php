<?php
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/helpers.php';
require_login(); $u=user();
$id = (int)($_GET['id'] ?? 0);
$folder = db_folder_by_id($id, $u['id']); // owner?
if (!$folder){
  // not owner: check shared
  $st = pdo()->prepare("SELECT * FROM folders WHERE id=?");
  $st->execute([$id]); $folder = $st->fetch();
  if (!$folder || !db_folder_is_shared_with_recursive($id,$u['id'])){ http_response_code(403); exit('Tidak ada akses ke folder ini'); }
}
$files = db_files_in_folder($id);
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Folder: <?= htmlspecialchars($folder['name']) ?></title><link rel="stylesheet" href="/../assets/styles.css"></head>
<body><div class="container">
  <div class="card header"><div><strong>Folder:</strong> <?= htmlspecialchars($folder['name']) ?></div><div><a class="btn" href="/shared-with-me.php">Kembali</a></div></div>
  <div class="card">
    <table class="table">
      <thead><tr><th>Nama</th><th>Ukuran</th><th>Tipe</th><th>Aksi</th><th></th></tr></thead>
      <tbody>
      <?php foreach($files as $f): ?>
        <tr>
          <td><?= htmlspecialchars($f['original_name']) ?></td>
          <td><?= number_format($f['size']/1024,2) ?> KB</td>
          <td><?= htmlspecialchars($f['mime_type']) ?></td>
          <td>
            <a class="btn" href="/download.php?id=<?= $f['id'] ?>&inline=1">Buka</a>
            <?php if ($f['mime_type']==='application/pdf'): ?>
              <a class="btn secondary" href="/pdf-viewer.php?id=<?= $f['id'] ?>">PDF.js</a>
            <?php endif; ?>
            <?php if (in_array($f['mime_type'], [
              'application/vnd.ms-excel',
              'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            ])): ?>
              <a class="btn secondary" href="/xlsx-viewer.php?id=<?= $f['id'] ?>">Spreadsheet Viewer</a>
            <?php endif; ?>
          </td>
          <?php if ($can_edit): ?>
            <td><a class="btn secondary" onclick="return confirm('Hapus file ini?')" href="/shared-delete.php?id=<?= $f['id'] ?>">Hapus</a></td>
          <?php endif; ?>
        </tr>
      <?php endforeach; if (!count($files)) echo "<tr><td colspan=4><em>Tidak ada file.</em></td></tr>"; ?>
      </tbody>
    </table>
  </div>
</div></body></html>
<?php
$role = db_effective_role($id,$u['id']);
$can_edit = ($role==='editor');
?>
    </table>
  </div>
  <?php if ($can_edit): ?>
  <div class="card">
    <h3>Upload ke Folder Ini (Editor)</h3>
    <form method="post" action="/shared-upload.php?folder=<?= $id ?>" enctype="multipart/form-data" class="row">
      <input type="file" name="files[]" multiple>
      <button class="btn">Upload</button>
    </form>
  </div>
  <?php endif; ?>
</div></body></html>
