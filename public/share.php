<?php
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../config.php';
require_login(); $u=user();
$id = (int)($_GET['id'] ?? 0);
$file = db_file_by_id($id,$u['id']); if (!$file){ http_response_code(404); exit('Not found'); }
if (!$file['is_public']) { header('Location:/'); exit; }
$base = $APP_BASEURL ?: ( (isset($_SERVER['HTTPS'])?'https':'http').'://'.$_SERVER['HTTP_HOST'] );
$link = $base.'/download.php?token='.$file['public_token'].'&inline=1';
?>
<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Share Link</title><link rel="stylesheet" href="/../assets/styles.css"></head>
<body><div class="container"><div class="card">
<h3>Tautan Publik</h3>
<p>Salin tautan di bawah ini untuk berbagi file:</p>
<pre style="background:#f1f5f9;padding:10px;border-radius:10px;overflow:auto"><?= htmlspecialchars($link) ?></pre>
<a class="btn" href="/">Selesai</a>
</div></div></body></html>
