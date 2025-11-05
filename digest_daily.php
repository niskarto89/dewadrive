<?php
// Jalankan via cron sekali sehari setelah jam tertentu (ENV DIGEST_HOUR)
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/mailer.php';

$hour = getenv('DIGEST_HOUR') ?: '07'; // 24h
if ((int)date('H') < (int)$hour) { echo "Not time yet\n"; exit; }

$y1 = date('Y-m-d 00:00:00', strtotime('yesterday'));
$y2 = date('Y-m-d 23:59:59', strtotime('yesterday'));

// Ambil owner list (pemilik folder yang punya akses kemarin)
$owners = pdo()->query("SELECT DISTINCT f.user_id as owner_id FROM access_logs al JOIN folders f ON f.id=al.folder_id WHERE al.created_at BETWEEN '$y1' AND '$y2'")->fetchAll();

foreach($owners as $o){
  $owner_id = (int)$o['owner_id'];
  $st = pdo()->prepare("SELECT u.email FROM users u WHERE u.id=?"); $st->execute([$owner_id]); $row=$st->fetch();
  if (!$row || !$row['email']) continue;
  $email = $row['email'];

  $logs = pdo()->query("SELECT al.created_at, al.action, fi.original_name file, u2.email as who FROM access_logs al LEFT JOIN files fi ON fi.id=al.file_id LEFT JOIN users u2 ON u2.id=al.user_id LEFT JOIN folders f ON f.id=al.folder_id WHERE f.user_id=$owner_id AND al.created_at BETWEEN '$y1' AND '$y2' ORDER BY al.created_at DESC")->fetchAll();

  if (!$logs) continue;

  ob_start();
  echo "<h3>Ringkasan Akses Kemarin ($y1 s/d $y2)</h3><ul>";
  foreach($logs as $l){
    $w = $l['who'] ?: 'guest/public';
    echo "<li>[{$l['created_at']}] {$l['action']} — ".htmlspecialchars($l['file'] ?: '-')." oleh ".htmlspecialchars($w)."</li>";
  }
  echo "</ul>";
  $html = ob_get_clean();

  @send_mail_throttled($owner_id, null, 'digest', $email, '[DewaDrive] Daily Digest Akses', $html);
}

echo "Digest sent (if any)\n";
