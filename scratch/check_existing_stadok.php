<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\UraianTugas;

$existing = UraianTugas::whereIn('jabatan_id', range(452, 469))->where('tahun', 2026)->get();
echo "Existing UraianTugas for 452-469: " . $existing->count() . "\n";
foreach ($existing as $ut) {
    echo "  UT ID: {$ut->id} | Jabatan ID: {$ut->jabatan_id} | Status: {$ut->status}\n";
}

