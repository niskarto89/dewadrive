<?php
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/helpers.php';
require_once __DIR__ . '/../lib/storage.php';
$token = $_GET['token'] ?? '';
$folder = db_folder_by_token($token);
if (!$folder){ http_response_code(404); exit('Folder tidak ditemukan'); }
$files = db_files_in_folder($folder['id']);
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Folder Publik - <?= htmlspecialchars($folder['name']) ?></title>
<link rel="stylesheet" href="/../assets/styles.css"></head>
<body><div class="container">
  <div class="card header"><strong>Folder Publik:</strong> <?= htmlspecialchars($folder['name']) ?></div>
  <div class="card">
    <table class="table">
      <thead><tr><th>Nama</th><th>Ukuran</th><th>Tipe</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php foreach($files as $f): ?>
        <tr>
          <td><?= htmlspecialchars($f['original_name']) ?></td>
          <td><?= number_format($f['size']/1024,2) ?> KB</td>
          <td><?= htmlspecialchars($f['mime_type']) ?></td>
          <td><a class="btn" href="/download.php?id=<?= $f['id'] ?>&inline=1&token=<?= urlencode($token) ?>">Buka</a></td>
        </tr>
      <?php endforeach; if (!count($files)) echo "<tr><td colspan=4><em>Tidak ada file.</em></td></tr>"; ?>
      </tbody>
    </table>
  </div>
</div></body></html>
