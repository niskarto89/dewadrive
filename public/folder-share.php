<?php
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../config.php';
require_login(); $u=user();
$id = (int)($_GET['id'] ?? 0);
$folder = db_folder_by_id($id,$u['id']); if(!$folder){ http_response_code(404); exit('Not found'); }
if (!$folder['is_public']){ header('Location:/'); exit; }
$base = $APP_BASEURL ?: ( (isset($_SERVER['HTTPS'])?'https':'http').'://'.$_SERVER['HTTP_HOST'] );
$link = $base.'/public-folder.php?token='.$folder['public_token'];
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Share Folder</title><link rel="stylesheet" href="/../assets/styles.css"></head>
<body><div class="container"><div class="card">
<h3>Tautan Publik Folder</h3>
<pre style="background:#f1f5f9;padding:10px;border-radius:10px;overflow:auto"><?= htmlspecialchars($link) ?></pre>
<a class="btn" href="/">Selesai</a> <a class="btn secondary" href="/folder-permissions.php?id=<?= $folder['id'] ?>">Permissions</a>
</div></div></body></html>
