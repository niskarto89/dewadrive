<?php
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/db.php';
require_login();
if (!is_admin()){ http_response_code(403); exit('Admin only'); }

$msg=null; $err=null;
if ($_SERVER['REQUEST_METHOD']==='POST'){
    $uid = (int)($_POST['user_id'] ?? 0);
    if (isset($_POST['set_quota'])){
        $mb = (int)($_POST['quota_mb'] ?? 0);
        if ($mb>0){ db_set_user_quota_mb($uid,$mb); $msg='Kuota diupdate'; } else { $err='Kuota tidak valid'; }
    }
    if (isset($_POST['set_role'])){
        $role = $_POST['role'] ?? 'user';
        if (in_array($role,['user','admin'],true)){ db_set_user_role($uid,$role); $msg='Role diupdate'; } else { $err='Role tidak valid'; }
    }
}

$users = db_all_users();
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Panel</title><link rel="stylesheet" href="/../assets/styles.css"></head>
<body><div class="container">
  <div class="card header"><div><strong>Admin Panel</strong></div><div class="row"><a class="btn" href="/">Kembali</a> <a class="btn secondary" href="/admin-logs.php">Audit Logs</a></div><div class="row"><a class="btn secondary" href="/admin-analytics.php">Analytics</a></div></div>
  <div class="card">
    <?php if($msg):?><div class="badge" style="background:#dcfce7;color:#166534"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if($err):?><div class="badge" style="background:#fee2e2;color:#991b1b"><?= htmlspecialchars($err) ?></div><?php endif; ?>
    <table class="table">
      <thead><tr><th>Email</th><th>Role</th><th>Kuota (MB)</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php foreach($users as $u): ?>
        <tr>
          <td><?= htmlspecialchars($u['email']) ?></td>
          <td><?= htmlspecialchars($u['role']) ?></td>
          <td><?= number_format($u['quota_bytes']/1024/1024,0) ?></td>
          <td>
            <form method="post" class="row" style="gap:6px">
              <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
              <input style="max-width:120px" name="quota_mb" type="number" min="1" placeholder="MB">
              <button class="btn" name="set_quota" value="1">Set Kuota</button>
              <select name="role" style="max-width:120px">
                <option value="user" <?= $u['role']==='user'?'selected':'' ?>>user</option>
                <option value="admin" <?= $u['role']==='admin'?'selected':'' ?>>admin</option>
              </select>
              <button class="btn secondary" name="set_role" value="1">Set Role</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div></body></html>
