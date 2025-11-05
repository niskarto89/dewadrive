<?php
require_once __DIR__ . '/../config.php';
function send_mail($to, $subject, $html, $owner_id=null, $file_id=null, $event_type=null){
    $smtpHost = getenv('SMTP_HOST'); $smtpUser = getenv('SMTP_USER'); $smtpPass = getenv('SMTP_PASS');
    $smtpPort = getenv('SMTP_PORT') ?: 587; $smtpSecure = getenv('SMTP_SECURE') ?: 'tls';
    $from = getenv('SMTP_FROM') ?: 'no-reply@example.com'; $fromName = getenv('SMTP_FROM_NAME') ?: 'DewaDrive';
    require_once __DIR__ . '/../vendor/autoload.php';
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    try{
        if ($smtpHost){
            $mail->isSMTP();
            $mail->Host = $smtpHost; $mail->SMTPAuth = true;
            $mail->Username = $smtpUser; $mail->Password = $smtpPass;
            $mail->SMTPSecure = $smtpSecure; $mail->Port = (int)$smtpPort;
        }
        $mail->setFrom($from, $fromName);
        if (is_array($to)){ foreach($to as $addr){ $mail->addAddress($addr); } } else { $mail->addAddress($to); }
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $html;
        $mail->AltBody = strip_tags($html);
        $mail->send(); return true;
    } catch (Exception $e){ return false; }
}

function send_mail_throttled($owner_id, $file_id, $event_type, $to, $subject, $html){
    $gap = getenv('NOTIFY_MIN_GAP_MIN') ? (int)getenv('NOTIFY_MIN_GAP_MIN') : 60;
    if ($gap < 1) $gap = 60;
    $st = pdo()->prepare("SELECT last_sent_at FROM email_events WHERE owner_id=? AND event_type=? AND (file_id <=> ?) ORDER BY last_sent_at DESC LIMIT 1");
    $st->execute([$owner_id,$event_type,$file_id]);
    $row = $st->fetch();
    $allow = true;
    if ($row){
        $last = strtotime($row['last_sent_at']);
        if (time() - $last < $gap*60){ $allow = false; }
    }
    if ($allow){
        $ok = send_mail($to,$subject,$html);
        if ($ok){
            $ins = pdo()->prepare("INSERT INTO email_events(owner_id,file_id,event_type,last_sent_at) VALUES(?,?,?,NOW())");
            $ins->execute([$owner_id,$file_id,$event_type]);
        }
        return $ok;
    }
    return false;
}
