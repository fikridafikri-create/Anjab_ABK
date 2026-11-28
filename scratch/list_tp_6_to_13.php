<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\TugasPokok;

for ($utId = 6; $utId <= 13; $utId++) {
    $tps = TugasPokok::where('uraian_tugas_id', $utId)->orderBy('urutan')->get();
    echo "\n=== UT ID: {$utId} (Count: {$tps->count()}) ===\n";
    foreach ($tps as $tp) {
        echo "  [{$tp->urutan}] {$tp->uraian} ({$tp->hasil_kerja})\n";
    }
}

