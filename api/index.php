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

$setEnv = static function (string $key, string $value): void {
    putenv($key.'='.$value);
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
};

// Automatically use persistent PostgreSQL (Neon / Vercel Postgres) when DATABASE_URL or POSTGRES_URL is configured
$pgUrl = getenv('DATABASE_URL') ?: getenv('POSTGRES_URL') ?: getenv('DB_URL');
if ($pgUrl && (str_starts_with($pgUrl, 'postgres://') || str_starts_with($pgUrl, 'postgresql://'))) {
    $setEnv('DB_CONNECTION', 'pgsql');
    $setEnv('DB_URL', $pgUrl);
    $setEnv('PUBLIC_DISK_DRIVER', 'database');
    $setEnv('LIVEWIRE_TEMP_DISK', 'database');
} else {
    // Fallback to pre-seeded SQLite demo database in /tmp when no external Postgres is attached
    $dbPath = getenv('DB_DATABASE') ?: '/tmp/database.sqlite';
    $setEnv('DB_CONNECTION', 'sqlite');
    $setEnv('DB_DATABASE', $dbPath);
    $seedDb = __DIR__.'/../database/demo.sqlite';
    if ((! file_exists($dbPath) || filesize($dbPath) === 0) && file_exists($seedDb)) {
        @copy($seedDb, $dbPath);
    }
    if (file_exists($dbPath)) {
        @chmod($dbPath, 0666);
    }
}

// Auto-set APP_URL from current Vercel deployment host if not explicitly configured
if (! getenv('APP_URL') && ! empty($_SERVER['HTTP_HOST'])) {
    $setEnv('APP_URL', 'https://'.$_SERVER['HTTP_HOST']);
}

// Ensure APP_KEY is always present for encrypted cookie sessions & Livewire signatures
if (! getenv('APP_KEY')) {
    $seed = getenv('VERCEL_PROJECT_ID') ?: ($_SERVER['HTTP_HOST'] ?? 'webstore-laravel-portfolio');
    $setEnv('APP_KEY', 'base64:'.base64_encode(hash('sha256', 'webstore-laravel:'.$seed, true)));
}

require __DIR__.'/../public/index.php';
