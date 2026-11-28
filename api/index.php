<?php

// Pastikan direktori writeable /tmp tersedia untuk cache & view compiler Laravel di Vercel
$tmpDirs = [
    '/tmp/views',
    '/tmp/cache',
    '/tmp/sessions',
    '/tmp/logs',
];
foreach ($tmpDirs as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
}

// Inisialisasi database SQLite di /tmp untuk lingkungan serverless Vercel
$dbPath = '/tmp/database.sqlite';
$sourceDb = __DIR__ . '/../database/database.sqlite';

if (file_exists($sourceDb)) {
    // Selalu pastikan database di /tmp ter-update jika belum ada atau ukuran berbeda dengan sumber
    if (!file_exists($dbPath) || filesize($dbPath) !== filesize($sourceDb)) {
        @copy($sourceDb, $dbPath);
    }
}

// Set environment variables penting untuk Vercel serverless
$_ENV['DB_CONNECTION'] = 'sqlite';
$_SERVER['DB_CONNECTION'] = 'sqlite';
putenv('DB_CONNECTION=sqlite');

$_ENV['DB_DATABASE'] = $dbPath;
$_SERVER['DB_DATABASE'] = $dbPath;
putenv("DB_DATABASE={$dbPath}");

$_ENV['APP_CONFIG_CACHE'] = '/tmp/config.php';
$_ENV['APP_EVENTS_CACHE'] = '/tmp/events.php';
$_ENV['APP_PACKAGES_CACHE'] = '/tmp/packages.php';
$_ENV['APP_ROUTES_CACHE'] = '/tmp/routes.php';
$_ENV['APP_SERVICES_CACHE'] = '/tmp/services.php';
$_ENV['VIEW_COMPILED_PATH'] = '/tmp/views';
$_ENV['CACHE_DRIVER'] = 'array';
$_ENV['SESSION_DRIVER'] = 'cookie';

// Forward ke public/index.php
require __DIR__ . '/../public/index.php';
