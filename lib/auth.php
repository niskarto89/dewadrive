<?php
require_once __DIR__ . '/db.php';

session_start();

function user(){
    return $_SESSION['user'] ?? null;
}

function require_login(){
    if (!user()){ header('Location: /login.php'); exit; }
}

function login($email, $password){
    $u = db_user_by_email($email);
    if ($u && password_verify($password, $u['password_hash'])){
        $_SESSION['user']=['id'=>$u['id'],'email'=>$u['email']];
        return true;
    }
    return false;
}

function register($email,$password){
    if (db_user_by_email($email)) return false;
    $id = db_create_user($email,$password);
    $_SESSION['user']=['id'=>$id,'email'=>$email];
    return true;
}

function logout(){
    session_destroy();
}

function is_admin(){
    if (!user()) return false;
    $st = pdo()->prepare("SELECT role FROM users WHERE id=?");
    $st->execute([user()['id']]); $row=$st->fetch();
    return ($row && $row['role']==='admin');
}
