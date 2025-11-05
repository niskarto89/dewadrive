<?php
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/helpers.php';
require_once __DIR__ . '/../lib/storage.php';
require_login(); $u=user();
$id = (int)($_GET['id'] ?? 0);
$file = db_file_by_id($id,$u['id']); if ($file){
  storage_delete($file['stored_name']);
  db_delete_file($id,$u['id']);
}
header('Location: /');
