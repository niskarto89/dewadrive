<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/db.php';

function storage_path(){
    return realpath(__DIR__ . '/../storage');
}

function storage_driver(){
    global $STORAGE_DRIVER; return $STORAGE_DRIVER;
}

function storage_upload_local($tmp, $stored){
    $dest = storage_path()."/".$stored;
    return move_uploaded_file($tmp,$dest);
}

function storage_delete_local($stored){
    $path = storage_path()."/".$stored;
    if (is_file($path)) return @unlink($path);
    return true;
}

function storage_stream_local($stored){
    $path = storage_path()."/".$stored;
    if (!is_file($path)) return false;
    readfile($path);
    return true;
}

# S3 via AWS SDK (composer require aws/aws-sdk-php)
function s3_client(){
    global $S3_KEY,$S3_SECRET,$S3_REGION,$S3_ENDPOINT,$S3_PATH_STYLE;
    static $client;
    if ($client) return $client;
    require_once __DIR__ . '/../vendor/autoload.php';
    $options = [
        'version' => 'latest',
        'region'  => $S3_REGION,
        'credentials' => ['key'=>$S3_KEY,'secret'=>$S3_SECRET],
        'use_path_style_endpoint' => $S3_PATH_STYLE,
    ];
    if ($S3_ENDPOINT) $options['endpoint'] = $S3_ENDPOINT;
    $client = new Aws\S3\S3Client($options);
    return $client;
}

function storage_upload_s3($tmp, $stored, $mime){
    // Multipart for file > 15MB
    global $S3_BUCKET;
    $client = s3_client();
    if (filesize($tmp) > 15*1024*1024){
        $uploader = new Aws\S3\MultipartUploader(s3_client(), $tmp, [
            'bucket'=>$S3_BUCKET,
            'key'=>$stored,
            'before_initiate'=>function($command) use($mime){ $command['ContentType']=$mime; },
        ]);
        $uploader->upload();
    } else {
        $client->putObject([
        'Bucket'=>$S3_BUCKET,
        'Key'=>$stored,
        'SourceFile'=>$tmp,
        'ContentType'=>$mime,
        'ACL'=>'private'
    ]);
    }
    return true;
}

function storage_delete_s3($stored){
    global $S3_BUCKET;
    $client = s3_client();
    $client->deleteObject(['Bucket'=>$S3_BUCKET,'Key'=>$stored]);
    }
    return true;
}

function storage_signed_url_s3($stored, $expires='+10 minutes', $inline=true, $downloadName=null, $mime=null){
    global $S3_BUCKET;
    $client = s3_client();
    $cmd = $client->getCommand('GetObject', [
        'Bucket'=>$S3_BUCKET,
        'Key'=>$stored,
        'ResponseContentDisposition' => ($inline?'inline':'attachment') . ($downloadName?'; filename="'+basename($downloadName)+'"':''),
        'ResponseContentType' => $mime ?: 'application/octet-stream'
    ]);
    $req = $client->createPresignedRequest($cmd, $expires);
    return (string)$req->getUri();
}

function storage_upload($tmp, $stored, $mime){
    return storage_driver()==='s3' ? storage_upload_s3($tmp,$stored,$mime) : storage_upload_local($tmp,$stored);
}

function storage_delete($stored){
    return storage_driver()==='s3' ? storage_delete_s3($stored) : storage_delete_local($stored);
}

function storage_stream($stored){
    return storage_driver()==='s3' ? false : storage_stream_local($stored);
}
