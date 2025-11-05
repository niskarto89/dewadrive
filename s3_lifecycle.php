<?php
// CLI: php s3_lifecycle.php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/storage.php';

$client = s3_client();
global $S3_BUCKET;

$rules = [
    [
        'ID' => 'transition-archive',
        'Status' => 'Enabled',
        'Filter' => ['Prefix' => 'archive/'],
        'Transitions' => [
            ['Days' => 30, 'StorageClass' => 'STANDARD_IA'],
            ['Days' => 90, 'StorageClass' => 'GLACIER']
        ],
        'Expiration' => ['Days' => 3650]
    ]
];

$result = $client->putBucketLifecycleConfiguration([
    'Bucket' => $S3_BUCKET,
    'LifecycleConfiguration' => [ 'Rules' => $rules ]
]);

echo "Lifecycle applied: OK
";
