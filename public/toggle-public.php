<?php
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/db.php';
require_login(); $u=user();
$id = (int)($_GET['id'] ?? 0);
$file = db_file_by_id($id,$u['id']); if (!$file){ http_response_code(404); exit('Not found'); }
db_set_public($id,$u['id'], !$file['is_public']);
if (!$file['is_public']){
  // now public, show link
  header("Location: /share.php?id=".$id);
} else {
  header("Location: /");
}
