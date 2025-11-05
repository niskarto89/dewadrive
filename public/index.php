<?php
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/helpers.php';

require_login();
$u = user();
$folder_id = isset($_GET['folder']) ? (int)$_GET['folder'] : null;
$q = isset($_GET['q']) ? trim($_GET['q']) : null;

$folders = db_user_folders($u['id'], $folder_id);
$files = db_files($u['id'], $folder_id, $q);
$used = db_user_usage($u['id']);
$quota = db_user_quota($u['id']);
$percent = $quota>0 ? (int)floor(($used/$quota)*100) : 0;
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>DewaDrive</title>
<link rel="stylesheet" href="/../assets/styles.css">
</head>
<body>
<div class="container">
  <div class="card header">
    <div class="nav">
      <strong>DewaDrive</strong>
      <a class="badge" href="index.php">Home</a>
    </div>
    <div class="nav">
      <form method="get" class="row">
        <input type="hidden" name="folder" value="<?= htmlspecialchars((string)$folder_id) ?>">
        <input name="q" placeholder="Cari file/folder..." value="<?= htmlspecialchars((string)$q) ?>">
        <button class="btn">Cari</button>
      </form>
      <a class="btn secondary" href="/upload.php">Upload</a>
      <a class="btn secondary" href="/folder-new.php<?= $folder_id?('?parent='.$folder_id):'' ?>">Folder Baru</a>
      <a class="btn" href="/logout.php">Logout (<?= htmlspecialchars($u['email']) ?>)</a>
    </div>
    <a class="btn secondary" href="/shared-with-me.php">Shared With Me</a>
    <?php if (is_admin()): ?><a class="btn" href="/admin.php">Admin Panel</a><?php endif; ?>
  </div>

      <div class="card">
      <h3>Penggunaan Penyimpanan</h3>
      <div class="row">
        <div style="flex:1;background:#e2e8f0;border-radius:10px;overflow:hidden">
          <div style="width: <?= $percent ?>%; background:#2563eb; color:#fff; padding:6px 8px; text-align:right">
            <?= $percent ?>%
                      <a class="btn secondary" href="/folder-permissions.php?id=<?= $f['id'] ?>">Permissions</a>
          </div>
        </div>
        <div><span class="badge"><?= number_format($used/1024/1024,2) ?> MB / <?= number_format($quota/1024/1024,0) ?> MB</span></div>
      </div>
    </div>

<div class="card">
    <h3>Folder</h3>
    <div class="grid">
      <?php foreach($folders as $f): ?>
        <div class="item">
          <div>📁 <a href="?folder=<?= $f['id'] ?>"><?= htmlspecialchars($f['name']) ?></a></div>
          <div class="row" style="margin-top:6px;gap:8px">
            <span class="badge">dibuat <?= $f['created_at'] ?></span>
            <?php if ($f['is_public']): ?>
              <span class="badge" style="background:#dcfce7;color:#166534">Publik</span>
              <a class="btn secondary" href="/folder-share.php?id=<?= $f['id'] ?>">Lihat Link</a>
              <a class="btn secondary" href="/folder-toggle-public.php?id=<?= $f['id'] ?>">Privatkan Folder</a>
            <?php else: ?>
              <a class="btn secondary" href="/folder-toggle-public.php?id=<?= $f['id'] ?>">Publikasikan Folder</a>
            <?php endif; ?>
                      <a class="btn secondary" href="/folder-permissions.php?id=<?= $f['id'] ?>">Permissions</a>
          </div>
        </div>
      <?php endforeach; if (!count($folders)) echo "<em>Tidak ada folder.</em>"; ?>
    </div>
    <a class="btn secondary" href="/shared-with-me.php">Shared With Me</a>
    <?php if (is_admin()): ?><a class="btn" href="/admin.php">Admin Panel</a><?php endif; ?>
  </div>

  <div class="card">
    <h3>File</h3>
    <table class="table">
      <thead><tr><th>Nama</th><th>Ukuran</th><th>Tipe</th><th>Publik</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php foreach($files as $file): ?>
        <tr>
          <td><?= htmlspecialchars($file['original_name']) ?></td>
          <td><?= number_format($file['size']/1024,2) ?> KB</td>
          <td><?= htmlspecialchars($file['mime_type']) ?></td>
          <td><?= $file['is_public']?'Ya':'Tidak' ?></td>
          <td>
            <a class="btn secondary" href="/view.php?id=<?= $file['id'] ?>">Lihat</a>
            <a class="btn secondary" href="/download.php?id=<?= $file['id'] ?>">Unduh</a>
            <a class="btn secondary" href="/toggle-public.php?id=<?= $file['id'] ?>"><?= $file['is_public']?'Privatkan':'Publikasikan' ?></a>
            <a class="btn secondary" href="/delete.php?id=<?= $file['id'] ?>" onclick="return confirm('Hapus file?')">Hapus</a>
          </td>
        </tr>
      <?php endforeach; if (!count($files)) echo "<tr><td colspan=5><em>Tidak ada file.</em></td></tr>"; ?>
      </tbody>
    </table>
  </div>
</div>
</body>
</html>
