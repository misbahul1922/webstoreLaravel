<?php

// Prepare writable /tmp directories for Laravel on Vercel's read-only filesystem
$tmpDirs = [
    '/tmp/storage/app/public',
    '/tmp/storage/app/private/livewire-tmp',
    '/tmp/storage/media-library/temp',
    '/tmp/storage/framework/cache/data',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/framework/views',
    '/tmp/storage/logs',
];

foreach ($tmpDirs as $dir) {
    if (! is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
}

// Hydrate pre-seeded SQLite demo database into /tmp on serverless cold start
$dbPath = getenv('DB_DATABASE') ?: '/tmp/database.sqlite';
$seedDb = __DIR__.'/../database/demo.sqlite';
if ((! file_exists($dbPath) || filesize($dbPath) === 0) && file_exists($seedDb)) {
    @copy($seedDb, $dbPath);
}
if (file_exists($dbPath)) {
    @chmod($dbPath, 0666);
}

// Auto-set APP_URL from current Vercel deployment host if not explicitly configured
if (! getenv('APP_URL') && ! empty($_SERVER['HTTP_HOST'])) {
    $appUrl = 'https://'.$_SERVER['HTTP_HOST'];
    putenv('APP_URL='.$appUrl);
    $_ENV['APP_URL'] = $appUrl;
    $_SERVER['APP_URL'] = $appUrl;
}

// Ensure APP_KEY is always present for encrypted cookie sessions & Livewire signatures
if (! getenv('APP_KEY')) {
    $seed = getenv('VERCEL_PROJECT_ID') ?: ($_SERVER['HTTP_HOST'] ?? 'webstore-laravel-portfolio');
    $fallbackKey = 'base64:'.base64_encode(hash('sha256', 'webstore-laravel:'.$seed, true));
    putenv('APP_KEY='.$fallbackKey);
    $_ENV['APP_KEY'] = $fallbackKey;
    $_SERVER['APP_KEY'] = $fallbackKey;
}

require __DIR__.'/../public/index.php';
