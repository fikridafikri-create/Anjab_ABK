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

if (!file_exists($dbPath) && file_exists($sourceDb)) {
    @copy($sourceDb, $dbPath);
}

// Forward ke public/index.php
require __DIR__ . '/../public/index.php';
