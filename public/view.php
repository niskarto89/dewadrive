<?php
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/helpers.php';
require_login(); $u = user();
$id = (int)($_GET['id'] ?? 0);
$file = db_file_by_id($id,$u['id']);
if (!$file){
  // cek jika folder dibagikan ke user
  $st = pdo()->prepare("SELECT f.* FROM files fi JOIN folders f ON f.id=fi.folder_id WHERE fi.id=?");
  $st->execute([$id]); $fo=$st->fetch();
  if ($fo && db_folder_is_shared_with_recursive($fo['id'],$u['id'])){
    $st = pdo()->prepare("SELECT * FROM files WHERE id=?"); $st->execute([$id]); $file=$st->fetch();
  }
}
if (!$file){ http_response_code(404); exit('Not found'); }
 db_log_access($u['id'],'view',$file['id'],$file['folder_id']);
$path = storage_path()."/".$file['stored_name'];
?>
<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Lihat - <?= htmlspecialchars($file['original_name']) ?></title>
<link rel="stylesheet" href="/../assets/styles.css"></head>
<body><div class="container"><div class="card">
  <h3><?= htmlspecialchars($file['original_name']) ?></h3>
  <div class="row">
    <a class="btn" href="/download.php?id=<?= $file['id'] ?>">Unduh</a>
    <a class="btn secondary" href="/">Kembali</a>
  </div>
  <div style="margin-top:16px">
  <?php if ($file['mime_type']==='application/pdf'): ?>
    <div class="row" style="margin-bottom:8px"><a class="btn" href="/pdf-viewer.php?id=<?= $file['id'] ?>">Buka dengan PDF.js</a></div>
    <iframe src="/download.php?id=<?= $file['id'] ?>&inline=1" style="width:100%;height:75vh;border:1px solid #e2e8f0;border-radius:12px"></iframe>
  <?php elseif (str_starts_with($file['mime_type'],'image/')): ?>
    <img src="/download.php?id=<?= $file['id'] ?>&inline=1" style="max-width:100%;border-radius:12px">
  <?php elseif ($file['mime_type']==='text/plain'): ?>
    <pre style="white-space:pre-wrap;background:#0f172a;color:#e2e8f0;padding:12px;border-radius:12px;"><?php echo htmlspecialchars(file_get_contents($path)); ?></pre>
<?php elseif (in_array($file['mime_type'], [
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'application/vnd.ms-excel',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'application/vnd.ms-powerpoint',
    'application/vnd.openxmlformats-officedocument.presentationml.presentation'
  ])): ?>
  <?php if (!$file['is_public']): ?>
    <div class="badge" style="background:#fff7ed;color:#9a3412">Untuk preview Office online, publikasikan file terlebih dahulu (klik “Publikasikan” di daftar file), lalu buka kembali halaman ini.</div>
  <?php else: ?>
    <?php
      require_once __DIR__ . '/../config.php';
      $base = $APP_BASEURL ?: ( (isset($_SERVER['HTTPS'])?'https':'http').'://'.$_SERVER['HTTP_HOST'] );
      $publicUrl = $base.'/download.php?token='.$file['public_token'].'&inline=1';
      $viewer = 'https://view.officeapps.live.com/op/view.aspx?src='.urlencode($publicUrl);
    ?>
    <iframe src="<?= htmlspecialchars($viewer) ?>" style="width:100%;height:75vh;border:1px solid #e2e8f0;border-radius:12px"></iframe>
  <?php endif; ?>
  <?php else: ?>
    <em>Preview tidak tersedia untuk tipe ini.</em>
  <?php endif; ?>
  </div>
</div></div></body></html>
