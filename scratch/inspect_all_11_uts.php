<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\UraianTugas;

$uts = UraianTugas::with(['jabatan.unit', 'tugasPokok'])->get();
foreach ($uts as $ut) {
    $j = $ut->jabatan;
    $u = $j->unit;
    echo "UT ID: {$ut->id} | Jabatan ID: {$j->id} | Nama: {$j->nama_jabatan} | Unit: {$u->nama} (ID: {$u->id})\n";
    echo "  - TP Count: " . $ut->tugasPokok->count() . "\n";
    foreach ($ut->tugasPokok->take(2) as $tp) {
        echo "    * [{$tp->urutan}] {$tp->uraian} | Hasil: {$tp->hasil_kerja} | Jml: {$tp->jumlah_hasil} | Waktu: {$tp->waktu_jam}\n";
    }
}

