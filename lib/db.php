<?php
require_once __DIR__ . '/../config.php';

function db_user_by_email($email) {
    $st = pdo()->prepare("SELECT * FROM users WHERE email=?");
    $st->execute([$email]);
    return $st->fetch();
}

function db_create_user($email, $password) {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $st = pdo()->prepare("INSERT INTO users(email,password_hash) VALUES(?,?)");
    $st->execute([$email,$hash]);
    return pdo()->lastInsertId();
}

function db_create_folder($user_id, $name, $parent_id=null){
    $st = pdo()->prepare("INSERT INTO folders(user_id,name,parent_id) VALUES(?,?,?)");
    $st->execute([$user_id,$name,$parent_id]);
    return pdo()->lastInsertId();
}

function db_user_folders($user_id, $parent_id=null) {
    if ($parent_id===null){
        $st=pdo()->prepare("SELECT * FROM folders WHERE user_id=? AND parent_id IS NULL ORDER BY name");
        $st->execute([$user_id]);
    } else {
        $st=pdo()->prepare("SELECT * FROM folders WHERE user_id=? AND parent_id=? ORDER BY name");
        $st->execute([$user_id,$parent_id]);
    }
    return $st->fetchAll();
}

function db_store_file($user_id,$folder_id,$orig,$stored,$mime,$size){
    $token = bin2hex(random_bytes(16));
    $st = pdo()->prepare("INSERT INTO files(user_id,folder_id,original_name,stored_name,mime_type,size,public_token) VALUES(?,?,?,?,?,?,?)");
    $st->execute([$user_id,$folder_id,$orig,$stored,$mime,$size,$token]);
    return pdo()->lastInsertId();
}

function db_files($user_id,$folder_id=null,$q=null){
    $sql="SELECT * FROM files WHERE user_id=?";
    $params=[$user_id];
    if ($folder_id!==null){ $sql.=" AND folder_id=?"; $params[]=$folder_id; }
    if ($q){ $sql.=" AND original_name LIKE ?"; $params[]='%'.$q.'%'; }
    $sql.=" ORDER BY created_at DESC";
    $st=pdo()->prepare($sql); $st->execute($params); return $st->fetchAll();
}

function db_file_by_id($id,$user_id){
    $st=pdo()->prepare("SELECT * FROM files WHERE id=? AND user_id=?");
    $st->execute([$id,$user_id]); return $st->fetch();
}

function db_file_by_token($token){
    $st=pdo()->prepare("SELECT * FROM files WHERE public_token=? AND is_public=1");
    $st->execute([$token]); return $st->fetch();
}

function db_set_public($id,$user_id,$is_public){
    $st=pdo()->prepare("UPDATE files SET is_public=? WHERE id=? AND user_id=?");
    return $st->execute([$is_public?1:0,$id,$user_id]);
}

function db_delete_file($id,$user_id){
    $st=pdo()->prepare("DELETE FROM files WHERE id=? AND user_id=?");
    return $st->execute([$id,$user_id]);
}

function db_user_usage($user_id){
    $st = pdo()->prepare("SELECT COALESCE(SUM(size),0) AS used FROM files WHERE user_id=?");
    $st->execute([$user_id]); $row=$st->fetch(); return (int)$row['used'];
}

function db_user_quota($user_id){
    $st = pdo()->prepare("SELECT quota_bytes FROM users WHERE id=?");
    $st->execute([$user_id]); $row=$st->fetch(); return (int)$row['quota_bytes'];
}

function db_set_user_quota_mb($user_id,$mb){
    $st = pdo()->prepare("UPDATE users SET quota_bytes=? WHERE id=?");
    return $st->execute([(int)$mb*1024*1024, $user_id]);
}

function db_set_folder_public($folder_id,$user_id,$is_public){
    if ($is_public){
        $token = bin2hex(random_bytes(16));
        $st = pdo()->prepare("UPDATE folders SET is_public=1, public_token=? WHERE id=? AND user_id=?");
        return $st->execute([$token,$folder_id,$user_id]);
    } else {
        $st = pdo()->prepare("UPDATE folders SET is_public=0, public_token=NULL WHERE id=? AND user_id=?");
        return $st->execute([$folder_id,$user_id]);
    }
}

function db_folder_by_id($id,$user_id){
    $st=pdo()->prepare("SELECT * FROM folders WHERE id=? AND user_id=?");
    $st->execute([$id,$user_id]); return $st->fetch();
}

function db_folder_by_token($token){
    $st=pdo()->prepare("SELECT * FROM folders WHERE public_token=? AND is_public=1");
    $st->execute([$token]); return $st->fetch();
}

function db_files_in_folder($folder_id){
    $st=pdo()->prepare("SELECT * FROM files WHERE folder_id=? ORDER BY created_at DESC");
    $st->execute([$folder_id]); return $st->fetchAll();
}

function db_all_users(){
    $st=pdo()->query("SELECT id,email,role,quota_bytes,created_at FROM users ORDER BY created_at DESC");
    return $st->fetchAll();
}

function db_set_user_role($user_id,$role){
    $st=pdo()->prepare("UPDATE users SET role=? WHERE id=?");
    return $st->execute([$role,$user_id]);
}

function db_user_by_id($id){
    $st = pdo()->prepare("SELECT * FROM users WHERE id=?");
    $st->execute([$id]); return $st->fetch();
}

function db_user_id_by_email($email){
    $st = pdo()->prepare("SELECT id FROM users WHERE email=?");
    $st->execute([$email]); $row=$st->fetch(); return $row ? (int)$row['id'] : null;
}

function db_share_folder_to_email($folder_id, $owner_id, $email){
    $tid = db_user_id_by_email($email);
    if (!$tid) return false;
    // prevent duplicate
    $st = pdo()->prepare("SELECT id FROM folder_shares WHERE folder_id=? AND target_user_id=?");
    $st->execute([$folder_id,$tid]); if ($st->fetch()) return true;
    $st = pdo()->prepare("INSERT INTO folder_shares(folder_id,owner_id,target_user_id) VALUES(?,?,?)");
    return $st->execute([$folder_id,$owner_id,$tid]);
}

function db_unshare_folder($folder_id,$target_user_id){
    $st = pdo()->prepare("DELETE FROM folder_shares WHERE folder_id=? AND target_user_id=?");
    return $st->execute([$folder_id,$target_user_id]);
}

function db_folder_is_shared_with($folder_id,$user_id){
    $st = pdo()->prepare("SELECT 1 FROM folder_shares WHERE folder_id=? AND target_user_id=?");
    $st->execute([$folder_id,$user_id]); return (bool)$st->fetch();
}

function db_list_folder_shares($folder_id){
    $st = pdo()->prepare("SELECT fs.*, u.email as target_email FROM folder_shares fs JOIN users u ON u.id=fs.target_user_id WHERE folder_id=? ORDER BY fs.created_at DESC");
    $st->execute([$folder_id]); return $st->fetchAll();
}

function db_shared_with_me($user_id){
    $st = pdo()->prepare("SELECT f.* FROM folder_shares fs JOIN folders f ON f.id=fs.folder_id WHERE fs.target_user_id=? ORDER BY f.created_at DESC");
    $st->execute([$user_id]); return $st->fetchAll();
}

function db_log_access($user_id, $action, $file_id=null, $folder_id=null){
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? null;
    $st = pdo()->prepare("INSERT INTO access_logs(user_id,action,file_id,folder_id,ip,user_agent) VALUES(?,?,?,?,?,?)");
    $st->execute([$user_id, $action, $file_id, $folder_id, $ip, $ua]);
}

function db_folder_parent($folder_id){
    $st=pdo()->prepare("SELECT parent_id FROM folders WHERE id=?");
    $st->execute([$folder_id]); $row=$st->fetch(); return $row ? $row['parent_id'] : null;
}

function db_folder_role_for_user($folder_id,$user_id){
    // direct
    $st = pdo()->prepare("SELECT role FROM folder_shares WHERE folder_id=? AND target_user_id=?");
    $st->execute([$folder_id,$user_id]); $row=$st->fetch();
    if ($row) return $row['role'];
    // ancestors
    $pid = db_folder_parent($folder_id);
    while ($pid){
        $st = pdo()->prepare("SELECT role FROM folder_shares WHERE folder_id=? AND target_user_id=?");
        $st->execute([$pid,$user_id]); $row=$st->fetch();
        if ($row) return $row['role'];
        $pid = db_folder_parent($pid);
    }
    return null;
}

function db_folder_is_shared_with_recursive($folder_id,$user_id){
    return db_folder_role_for_user($folder_id,$user_id) !== null;
}

function db_list_folder_shares_with_role($folder_id){
    $st = pdo()->prepare("SELECT fs.*, u.email as target_email FROM folder_shares fs JOIN users u ON u.id=fs.target_user_id WHERE folder_id=? ORDER BY fs.created_at DESC");
    $st->execute([$folder_id]); return $st->fetchAll();
}

function db_update_folder_share_role($folder_id,$target_user_id,$role){
    $st = pdo()->prepare("UPDATE folder_shares SET role=? WHERE folder_id=? AND target_user_id=?");
    return $st->execute([$role,$folder_id,$target_user_id]);
}

function db_share_folder_to_email_with_role($folder_id, $owner_id, $email, $role){
    $tid = db_user_id_by_email($email);
    if (!$tid) return false;
    $st = pdo()->prepare("SELECT id FROM folder_shares WHERE folder_id=? AND target_user_id=?");
    $st->execute([$folder_id,$tid]); if ($st->fetch()) { db_update_folder_share_role($folder_id,$tid,$role); return true; }
    $st = pdo()->prepare("INSERT INTO folder_shares(folder_id,owner_id,target_user_id,role) VALUES(?,?,?,?)");
    return $st->execute([$folder_id,$owner_id,$tid,$role]);
}

function db_folder_owner($folder_id){
    $st = pdo()->prepare("SELECT user_id FROM folders WHERE id=?");
    $st->execute([$folder_id]); $row=$st->fetch(); return $row ? (int)$row['user_id'] : null;
}

function db_acl_override_for_user($folder_id,$user_id){
    $st = pdo()->prepare("SELECT effect, role FROM folder_acl_overrides WHERE folder_id=? AND user_id=?");
    $st->execute([$folder_id,$user_id]); return $st->fetch();
}

function db_acl_set($folder_id,$user_id,$effect,$role='viewer'){
    // upsert
    $st = pdo()->prepare("INSERT INTO folder_acl_overrides(folder_id,user_id,effect,role) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE effect=VALUES(effect), role=VALUES(role)");
    return $st->execute([$folder_id,$user_id,$effect,$role]);
}

function db_acl_list($folder_id){
    $st = pdo()->prepare("SELECT a.*, u.email FROM folder_acl_overrides a JOIN users u ON u.id=a.user_id WHERE a.folder_id=? ORDER BY a.created_at DESC");
    $st->execute([$folder_id]); return $st->fetchAll();
}

function db_effective_role($folder_id,$user_id){
    // Walk from current folder up to root: nearest override wins
    $fid = $folder_id;
    while ($fid){
        $ov = db_acl_override_for_user($fid,$user_id);
        if ($ov){ return $ov['effect']==='deny' ? null : $ov['role']; }
        $fid = db_folder_parent($fid);
    }
    // fallback to share-based inheritance
    return db_folder_role_for_user($folder_id,$user_id);
}
