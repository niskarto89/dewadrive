<?php
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/helpers.php';
require_once __DIR__ . '/../lib/storage.php';
require_once __DIR__ . '/../lib/mailer.php';

$u = user();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$inline = isset($_GET['inline']);
$file = null;

if ($u){
  $file = db_file_by_id($id,$u['id']);
}
if (!$file && isset($_GET['token'])){
  // akses publik via token file ATAU folder
  $file = db_file_by_token($_GET['token']);
  if (!$file){
    $folder = db_folder_by_token($_GET['token']);
    if ($folder){
      // Pastikan file berada di folder tsb
      $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
      $st = pdo()->prepare('SELECT * FROM files WHERE id=? AND folder_id=?');
      $st->execute([$id,$folder['id']]);
      $file = $st->fetch();
    }
  }
}

$user_id = $u ? $u['id'] : null;
if ($u && !$file){
  // try allow via share if user has access to the folder
  if (isset($_GET['id'])){
    $id = (int)$_GET['id'];
    $st = pdo()->prepare("SELECT f.* FROM files fi JOIN folders f ON f.id=fi.folder_id WHERE fi.id=?");
    $st->execute([$id]); $fo = $st->fetch();
    if ($fo && db_folder_is_shared_with_recursive($fo['id'],$u['id'])){
      $st = pdo()->prepare("SELECT * FROM files WHERE id=?");
      $st->execute([$id]); $file = $st->fetch();
    }
  }
}
if (!$file){ http_response_code(404); exit('Not found'); }
db_log_access($user_id, $inline?'view':'download', $file['id'], $file['folder_id']);
// email owner notif (best-effort)
$st_own = pdo()->prepare('SELECT u.email, f.name FROM users u JOIN folders f ON f.user_id=u.id WHERE f.id=?');
$st_own->execute([$file['folder_id']]); $ow=$st_own->fetch();
if ($ow){ $who = $user_id ? db_user_by_id($user_id)['email'] : 'guest/public'; $sub='[DewaDrive] File diakses'; $html='File <strong>'.htmlspecialchars($file['original_name']).'</strong> diakses oleh <em>'.htmlspecialchars($who).'</em>.'; @send_mail_throttled(db_folder_owner($file['folder_id']), $file['id'], $inline?'view':'download', $ow['email'], $sub, $html); }

$path = storage_path()."/".$file['stored_name'];
if (!is_file($path)){ http_response_code(404); exit('Missing file'); }

$isS3 = storage_driver()==='s3';
if ($isS3){
  $url = storage_signed_url_s3($file['stored_name'], '+10 minutes', $inline, $file['original_name'], $file['mime_type']);
  header('Location: '.$url); exit;
}
header('Content-Type: '.$file['mime_type']);
$disposition = $inline ? 'inline' : 'attachment';
header('Content-Disposition: '.$disposition.'; filename="'.basename($file['original_name']).'"');
header('Content-Length: '.filesize($path));
readfile($path);
