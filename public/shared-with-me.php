<?php
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/db.php';
require_login(); $u=user();
$folders = db_shared_with_me($u['id']);
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Shared With Me</title><link rel="stylesheet" href="/../assets/styles.css"></head>
<body><div class="container">
  <div class="card header"><div><strong>Folder Dibagikan ke Saya</strong></div><div><a class="btn" href="/">Beranda</a></div></div>
  <div class="card">
    <div class="grid">
      <?php foreach($folders as $f): ?>
        <div class="item">
          <div>📁 <a href="/shared-folder.php?id=<?= $f['id'] ?>"><?= htmlspecialchars($f['name']) ?></a></div>
          <div class="badge">dibuat <?= $f['created_at'] ?></div>
        </div>
      <?php endforeach; if (!count($folders)) echo "<em>Belum ada folder yang dibagikan ke Anda.</em>"; ?>
    </div>
  </div>
</div></body></html>
