<?php
require_once __DIR__ . '/../lib/auth.php';

$error = null;
if ($_SERVER['REQUEST_METHOD']==='POST'){
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    if (isset($_POST['action']) && $_POST['action']==='register'){
        if (!filter_var($email,FILTER_VALIDATE_EMAIL)) $error="Email tidak valid";
        elseif (strlen($pass)<6) $error="Password minimal 6 karakter";
        elseif (!register($email,$pass)) $error="Email sudah terdaftar";
        else { header('Location: /'); exit; }
    } else {
        if (login($email,$pass)){ header('Location: /'); exit; }
        else $error="Email atau password salah";
    }
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk - DewaDrive</title>
<link rel="stylesheet" href="/../assets/styles.css">
</head>
<body>
<div class="container">
  <div class="card">
    <h2>Selamat datang di DewaDrive</h2>
    <?php if($error): ?><div class="badge" style="background:#fee2e2;color:#991b1b"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="post" class="row">
      <div class="col"><input name="email" placeholder="Email"></div>
      <div class="col"><input type="password" name="password" placeholder="Password"></div>
      <div class="col"><button class="btn" name="action" value="login">Login</button></div>
      <div class="col"><button class="btn secondary" name="action" value="register">Register</button></div>
    </form>
  </div>
</div>
</body>
</html>
