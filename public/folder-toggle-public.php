<?php
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/db.php';
require_login(); $u=user();
$id = (int)($_GET['id'] ?? 0);
$folder = db_folder_by_id($id,$u['id']); if (!$folder){ http_response_code(404); exit('Not found'); }
db_set_folder_public($id,$u['id'], !$folder['is_public']);
if (!$folder['is_public']){
  header("Location: /folder-share.php?id=".$id);
} else {
  header("Location: /");
}
