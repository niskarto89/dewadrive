<?php
// Gunakan ENV jika tersedia (praktik yang baik di Dewacloud)
$DB_HOST = getenv('DB_HOST') ?: '127.0.0.1';
$DB_NAME = getenv('DB_NAME') ?: 'dewadrive';
$DB_USER = getenv('DB_USER') ?: 'root';
$DB_PASS = getenv('DB_PASS') ?: '';
$APP_BASEURL = rtrim(getenv('APP_BASEURL') ?: '', '/');

$UPLOAD_MAX_BYTES = 10 * 1024 * 1024; // 10 MB
$ALLOWED_MIME = [
    'image/jpeg','image/png','image/gif','image/webp',
    'text/plain','application/pdf','application/zip',
    'application/vnd.ms-excel','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'application/msword','application/vnd.openxmlformats-officedocument.wordprocessingml.document'
];

function pdo() {
    static $pdo;
    if ($pdo) return $pdo;
    global $DB_HOST,$DB_NAME,$DB_USER,$DB_PASS;
    $dsn = "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4";
    $opt = [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC];
    $pdo = new PDO($dsn,$DB_USER,$DB_PASS,$opt);
    return $pdo;
}

# Optional: kuota per user (default 100 MB) — bisa override via ENV USER_QUOTA_MB
$USER_QUOTA_MB = getenv('USER_QUOTA_MB') ? (int)getenv('USER_QUOTA_MB') : 100;

# Storage driver: local (default) atau s3
$STORAGE_DRIVER = getenv('STORAGE_DRIVER') ?: 'local';

# S3-compatible settings (pakai AWS SDK)
$S3_KEY = getenv('S3_KEY') ?: '';
$S3_SECRET = getenv('S3_SECRET') ?: '';
$S3_REGION = getenv('S3_REGION') ?: 'us-east-1';
$S3_BUCKET = getenv('S3_BUCKET') ?: '';
$S3_ENDPOINT = getenv('S3_ENDPOINT') ?: ''; // kosongkan untuk AWS S3 asli
$S3_PATH_STYLE = getenv('S3_PATH_STYLE') ? filter_var(getenv('S3_PATH_STYLE'), FILTER_VALIDATE_BOOLEAN) : true;
