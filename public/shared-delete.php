<?php
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/helpers.php';
require_once __DIR__ . '/../lib/storage.php';
require_login(); $u=user();
$id = (int)($_GET['id'] ?? 0);
$st = pdo()->prepare("SELECT * FROM files WHERE id=?");
$st->execute([$id]); $file=$st->fetch();
if (!$file){ http_response_code(404); exit('File tidak ditemukan'); }
$role = db_effective_role($file['folder_id'],$u['id']);
if ($role!=='editor'){ http_response_code(403); exit('Hanya editor yang boleh menghapus'); }
storage_delete($file['stored_name']);
db_delete_file($id,$file['user_id']);
header("Location: /shared-folder.php?id=".$file['folder_id']);
