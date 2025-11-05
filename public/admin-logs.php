<?php
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/db.php';
require_login();
if (!is_admin()){ http_response_code(403); exit('Admin only'); }

$action = $_GET['action'] ?? '';
$user = $_GET['user'] ?? '';
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
$export = isset($_GET['export']) ? true : false;

$sql = "SELECT al.*, u.email as user_email, fi.original_name as file_name, fo.name as folder_name
        FROM access_logs al
        LEFT JOIN users u ON u.id=al.user_id
        LEFT JOIN files fi ON fi.id=al.file_id
        LEFT JOIN folders fo ON fo.id=al.folder_id
        WHERE 1=1";
$params = [];

if ($action && in_array($action,['view','download'],true)){ $sql.=" AND al.action=?"; $params[]=$action; }
if ($user){ $sql.=" AND (u.email LIKE ?)"; $params[]='%'.$user.'%'; }
if ($from){ $sql.=" AND al.created_at >= ?"; $params[]=$from.' 00:00:00'; }
if ($to){ $sql.=" AND al.created_at <= ?"; $params[]=$to.' 23:59:59'; }

$sql.=" ORDER BY al.created_at DESC LIMIT 2000";
$st = pdo()->prepare($sql); $st->execute($params); $rows=$st->fetchAll();

if ($export){
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="audit_logs.csv"');
    $out = fopen('php://output','w');
    fputcsv($out, ['time','action','user','file','folder','ip','ua']);
    foreach($rows as $r){
        fputcsv($out, [$r['created_at'],$r['action'],$r['user_email'],$r['file_name'],$r['folder_name'],$r['ip'],$r['user_agent']]);
    }
    fclose($out); exit;
}

?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Audit Logs</title><link rel="stylesheet" href="/../assets/styles.css"></head>
<body><div class="container">
  <div class="card header"><div><strong>Audit Logs</strong></div><div><a class="btn" href="/admin.php">Admin Panel</a></div></div>
  <div class="card">
    <form class="row" method="get">
      <select name="action" style="max-width:160px">
        <option value="">(Semua aksi)</option>
        <option value="view" <?= $action==='view'?'selected':'' ?>>view</option>
        <option value="download" <?= $action==='download'?'selected':'' ?>>download</option>
      </select>
      <input name="user" placeholder="filter user email" value="<?= htmlspecialchars($user) ?>" style="max-width:260px">
      <input type="date" name="from" value="<?= htmlspecialchars($from) ?>">
      <input type="date" name="to" value="<?= htmlspecialchars($to) ?>">
      <button class="btn">Filter</button>
      <button class="btn secondary" name="export" value="1">Export CSV</button>
    </form>
  </div>
  <div class="card">
    <table class="table">
      <thead><tr><th>Waktu</th><th>Aksi</th><th>User</th><th>File</th><th>Folder</th><th>IP</th><th>User-Agent</th></tr></thead>
      <tbody>
        <?php foreach($rows as $r): ?>
          <tr>
            <td><?= $r['created_at'] ?></td>
            <td><?= htmlspecialchars($r['action']) ?></td>
            <td><?= htmlspecialchars($r['user_email'] ?: 'guest/public') ?></td>
            <td><?= htmlspecialchars($r['file_name'] ?: '-') ?></td>
            <td><?= htmlspecialchars($r['folder_name'] ?: '-') ?></td>
            <td><?= htmlspecialchars($r['ip'] ?: '-') ?></td>
            <td><?= htmlspecialchars($r['user_agent'] ?: '-') ?></td>
          </tr>
        <?php endforeach; if (!count($rows)) echo "<tr><td colspan=7><em>Tidak ada data.</em></td></tr>"; ?>
      </tbody>
    </table>
  </div>
</div></body></html>
