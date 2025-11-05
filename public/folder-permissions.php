<?php
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/mailer.php';
require_login(); $u=user();

$id = (int)($_GET['id'] ?? 0);
$folder = db_folder_by_id($id,$u['id']); if (!$folder){ http_response_code(404); exit('Folder tidak ditemukan atau bukan milik Anda'); }

$msg=null; $err=null;
if ($_SERVER['REQUEST_METHOD']==='POST'){
    if (isset($_POST['add_share'])){
        $email = trim($_POST['email'] ?? '');
        if (filter_var($email, FILTER_VALIDATE_EMAIL)){
            $role = $_POST['role'] ?? 'viewer';
            if (db_share_folder_to_email($folder['id'],$u['id'],$email)) $msg='Ditambahkan.';
            // email notif
            $owner = db_user_by_id($u['id']);
            $subject = '[DewaDrive] Akses folder diberikan';
            $html = 'Folder <strong>'.htmlspecialchars($folder['name']).'</strong> telah dibagikan ke <strong>'.htmlspecialchars($email).'</strong>.';
            @send_mail([$email,$owner['email']], $subject, $html); else $err='User tidak ditemukan atau sudah dibagikan.';
        } else $err='Email tidak valid';
    }
    if (isset($_POST['revoke']) && isset($_POST['target_user_id'])){
        db_unshare_folder($folder['id'], (int)$_POST['target_user_id']); $msg='Akses dicabut.';
    } elseif (isset($_POST['change_role']) && isset($_POST['target_user_id'])){
        $nr = $_POST['new_role'] ?? 'viewer'; db_update_folder_share_role($folder['id'], (int)$_POST['target_user_id'], $nr); $msg='Role diperbarui.';
        db_unshare_folder($folder['id'], (int)$_POST['target_user_id']); $msg='Akses dicabut.';
    }
}

$shares = db_list_folder_shares_with_role($folder['id']);
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Permissions - <?= htmlspecialchars($folder['name']) ?></title><link rel="stylesheet" href="/../assets/styles.css"></head>
<body><div class="container">
  <div class="card header"><div><strong>Permissions Folder:</strong> <?= htmlspecialchars($folder['name']) ?></div><div><a class="btn" href="/">Kembali</a></div></div>
  <div class="card">
    <?php if($msg):?><div class="badge" style="background:#dcfce7;color:#166534"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if($err):?><div class="badge" style="background:#fee2e2;color:#991b1b"><?= htmlspecialchars($err) ?></div><?php endif; ?>
    <form method="post" class="row">
      <select name="role" style="max-width:140px"><option value="viewer">viewer</option><option value="editor">editor</option></select>
      <input name="email" placeholder="email user yang akan diberi akses">
      <button class="btn" name="add_share" value="1">Tambah Akses</button>
    <select name="new_role" style="max-width:120px"><option value="viewer" <?= $s['role']==='viewer'?'selected':'' ?>>viewer</option><option value="editor" <?= $s['role']==='editor'?'selected':'' ?>>editor</option></select>
              <button class="btn" name="change_role" value="1">Ubah Role</button>
              </form>
    <h3 style="margin-top:16px">Daftar Akses</h3>
    <table class="table">
      <thead><tr><th>Email</th><th>Role</th><th>Sejak</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php foreach($shares as $s): ?>
          <tr>
            <td><?= htmlspecialchars($s['target_email']) ?></td>
            <td><?= htmlspecialchars($s['role']) ?></td><td><?= $s['created_at'] ?></td>
            <td>
              <form method="post" class="row" style="gap:6px" onsubmit="return confirm('Cabut akses?')">
                <input type="hidden" name="target_user_id" value="<?= $s['target_user_id'] ?>">
                <button class="btn secondary" name="revoke" value="1">Cabut</button>
              </form>
            </td>
          </tr>
        <?php endforeach; if (!count($shares)) echo "<tr><td colspan=3><em>Belum ada akses dibagikan.</em></td></tr>"; ?>
      </tbody>
    </table>
  </div>
</div></body></html>
