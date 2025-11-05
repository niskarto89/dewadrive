<?php
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/helpers.php';
require_once __DIR__ . '/../lib/storage.php';
require_once __DIR__ . '/../config.php';
require_login(); $u=user();

$folder_id = (int)($_GET['folder'] ?? 0);
$role = db_effective_role($folder_id,$u['id']);
if ($role!=='editor'){ http_response_code(403); exit('Hanya editor yang boleh upload'); }

$owner_id = db_folder_owner($folder_id);
if (!$owner_id){ http_response_code(404); exit('Folder tidak ditemukan'); }

$msg=null; $err=null;
if ($_SERVER['REQUEST_METHOD']==='POST'){
  if (!isset($_FILES['files'])) $err="Tidak ada file.";
  else {
    $used = db_user_usage($owner_id);
    $quota = db_user_quota($owner_id);
    foreach($_FILES['files']['error'] as $i=>$e){
      if ($e===UPLOAD_ERR_OK){
        $tmp = $_FILES['files']['tmp_name'][$i];
        $name = safe_filename($_FILES['files']['name'][$i]);
        $size = (int)$_FILES['files']['size'][$i];
        $mime = mime_content_type($tmp) ?: 'application/octet-stream';
        if ($size > $UPLOAD_MAX_BYTES){ $err="Ukuran file terlalu besar"; break; }
        if ($used + $size > $quota){ $err="Kuota pemilik folder habis"; break; }
        if (!is_allowed_mime($mime)){ $err="Tipe file tidak diizinkan: $mime"; break; }
        $stored = uniqid()."_".$name;
        if (!storage_upload($tmp,$stored,$mime)){ $err="Gagal menyimpan file"; break; }
        db_store_file($owner_id,$folder_id,$name,$stored,$mime,$size);
        $used += $size;
      }
    }
    if (!$err){ $msg="Upload selesai."; }
  }
}
header("Location: /shared-folder.php?id=".$folder_id.($err?("&err=".urlencode($err)):''));
