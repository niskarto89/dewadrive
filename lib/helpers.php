<?php
require_once __DIR__ . '/../config.php';

function storage_path(){
    return realpath(__DIR__ . '/../storage');
}

function safe_filename($name){
    // remove path traversal
    $name = basename($name);
    // replace spaces
    return preg_replace('/[^A-Za-z0-9._-]/','_', $name);
}

function is_allowed_mime($mime){
    global $ALLOWED_MIME;
    return in_array($mime,$ALLOWED_MIME,true);
}
