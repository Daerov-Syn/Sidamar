<?php

// Set tanda serverless Vercel
$_SERVER['VERCEL'] = '1';
$_ENV['VERCEL'] = '1';

// Laravel disajikan dari root domain, termasuk untuk rute /api.
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

// Pastikan direktori runtime dan cache di /tmp tersedia
$runtimeDirs = [
    'views',
    'storage/framework/views',
    'storage/framework/cache/data',
    'storage/framework/sessions',
    'storage/logs',
    'storage/app/private',
    'storage/app/public',
];

foreach ($runtimeDirs as $dir) {
    $dir = sys_get_temp_dir().'/'.$dir;
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
}

// Forward request ke public/index.php Laravel
require __DIR__ . '/../public/index.php';
