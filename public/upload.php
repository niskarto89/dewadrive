<?php
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/helpers.php';
require_once __DIR__ . '/../lib/storage.php';
require_once __DIR__ . '/../config.php';
require_login(); $u = user();
$folder_id = isset($_GET['folder']) ? (int)$_GET['folder'] : null;
$msg=null; $err=null;

if ($_SERVER['REQUEST_METHOD']==='POST'){
  if (!isset($_FILES['files'])) $err="Tidak ada file.";
  else {
    $used = db_user_usage($u['id']);
    $quota = db_user_quota($u['id']);
    foreach($_FILES['files']['error'] as $i=>$e){
      if ($e===UPLOAD_ERR_OK){
        $tmp = $_FILES['files']['tmp_name'][$i];
        $name = safe_filename($_FILES['files']['name'][$i]);
        $size = (int)$_FILES['files']['size'][$i];
        $mime = mime_content_type($tmp) ?: 'application/octet-stream';
        if ($size > $UPLOAD_MAX_BYTES){ $err="Ukuran file terlalu besar"; break; }
        if ($used + $size > $quota){ $err="Kuota penyimpanan Anda habis. Hapus beberapa file atau minta admin menaikkan kuota."; break; }
        if (!is_allowed_mime($mime)){ $err="Tipe file tidak diizinkan: $mime"; break; }
        $stored = uniqid()."_".$name;
        if (!storage_upload($tmp,$stored,$mime)){ $err="Gagal menyimpan file"; break; }
        db_store_file($u['id'],$folder_id,$name,$stored,$mime,$size);
        $used += $size;
      }
    }
    if (!$err) $msg="Upload selesai.";
  }
}
?>
<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Upload</title><link rel="stylesheet" href="/../assets/styles.css"></head>
<body><div class="container"><div class="card">
  <h3>Upload File</h3>
  <?php if($msg):?><div class="badge"><?= htmlspecialchars($msg)?></div><?php endif; ?>
  <?php if($err):?><div class="badge" style="background:#fee2e2;color:#991b1b"><?= htmlspecialchars($err)?></div><?php endif; ?>
  <form method="post" enctype="multipart/form-data" class="row">
    <input type="file" name="files[]" multiple>
    <button class="btn">Upload</button>
    <a class="btn secondary" href="/<?= $folder_id?('?folder='.$folder_id):'' ?>">Kembali</a>
  </form>
</div></div></body></html>
