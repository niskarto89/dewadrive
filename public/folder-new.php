<?php
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/db.php';
require_login(); $u = user();
$parent = isset($_GET['parent']) ? (int)$_GET['parent'] : null;

if ($_SERVER['REQUEST_METHOD']==='POST'){
  $name = trim($_POST['name'] ?? '');
  if ($name!==''){
    db_create_folder($u['id'],$name,$parent);
    header('Location: /?folder=' . ($parent?:''));
    exit;
  }
}
?>
<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Folder Baru</title><link rel="stylesheet" href="/../assets/styles.css"></head>
<body><div class="container"><div class="card">
<h3>Folder Baru</h3>
<form method="post" class="row">
  <input name="name" placeholder="Nama folder">
  <button class="btn">Buat</button>
</form>
</div></div></body></html>
