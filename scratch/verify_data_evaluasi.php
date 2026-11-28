<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Jabatan;
use App\Models\UraianTugas;
use App\Models\TugasPokok;
use App\Models\HasilKerja;
use App\Models\BahanKerja;
use App\Models\PerangkatKerja;

echo "=== VERIFIKASI 16 JABATAN DATA DAN EVALUASI ===\n";

$targets = range(396, 411);
$missing = 0;
$incomplete = 0;

foreach ($targets as $id) {
    $j = Jabatan::find($id);
    $ut = UraianTugas::where('jabatan_id', $id)->where('tahun', 2026)->first();

    if (!$ut) {
        echo "[MISSING] ID {$id} | " . ($j ? $j->nama_jabatan : 'Unknown') . "\n";
        $missing++;
        continue;
    }

    $tpCount = TugasPokok::where('uraian_tugas_id', $ut->id)->count();
    $hkCount = HasilKerja::where('uraian_tugas_id', $ut->id)->count();
    $bkCount = BahanKerja::where('uraian_tugas_id', $ut->id)->count();
    $pkCount = PerangkatKerja::where('uraian_tugas_id', $ut->id)->count();

    $missingSections = $ut->missing_sections ?? [];
    $isComplete = empty($missingSections) && $tpCount > 0 && $hkCount > 0 && $bkCount > 0 && $pkCount > 0;

    $statusIcon = $isComplete ? "[OK]" : "[INCOMPLETE]";
    if (!$isComplete) $incomplete++;

    echo "{$statusIcon} ID {$id} | {$j->nama_jabatan} | Kode: " . ($ut->kode_jabatan ?: '-') . " | TP: {$tpCount} | HK: {$hkCount} | BK: {$bkCount} | PK: {$pkCount} | Kelas: {$ut->kelas_jabatan}\n";
    if (!empty($missingSections)) {
        echo "     Missing sections: " . implode(', ', $missingSections) . "\n";
    }
}

echo "\nTotal Targets: " . count($targets) . "\n";
echo "Missing: {$missing}\n";
echo "Incomplete: {$incomplete}\n";
echo "Total UraianTugas in DB (tahun 2026): " . UraianTugas::where('tahun', 2026)->count() . "\n";

