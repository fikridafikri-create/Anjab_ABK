<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\UraianTugas;
use App\Models\Jabatan;

$targetIds = array_merge(range(369, 395), range(412, 416));

echo "=== VERIFIKASI 32 JABATAN PENGEMBANGAN & TATA USAHA ===\n";
$missingCount = 0;
$incompleteCount = 0;

foreach ($targetIds as $id) {
    $jab = Jabatan::find($id);
    $ut = UraianTugas::where('jabatan_id', $id)->where('tahun', 2026)->first();

    if (!$ut) {
        echo "[MISSING] Jabatan ID {$id}: {$jab->nama_jabatan} has NO UraianTugas record!\n";
        $missingCount++;
        continue;
    }

    $tpCount = $ut->tugasPokok()->count();
    $hkCount = $ut->hasilKerja()->count();
    $bkCount = $ut->bahanKerja()->count();
    $pkCount = $ut->perangkatKerja()->count();

    // Check missing sections
    $missingSections = method_exists($ut, 'getMissingSectionsAttribute') ? $ut->missing_sections : [];
    $isLengkap = ($ut->status === 'lengkap') && empty($missingSections);

    if (!$isLengkap) {
        $incompleteCount++;
        echo "[INCOMPLETE] ID {$id} ({$jab->nama_jabatan}): Status={$ut->status}, Missing=" . json_encode($missingSections) . "\n";
    } else {
        $kodeStr = $ut->kode_jabatan ?? '-';
        echo "[OK] ID {$id} | {$jab->nama_jabatan} | Kode: {$kodeStr} | TP: {$tpCount} | HK: {$hkCount} | BK: {$bkCount} | PK: {$pkCount} | Kelas: {$ut->kelas_jabatan}\n";
    }
}

echo "\nTotal Targets: " . count($targetIds) . "\n";
echo "Missing: $missingCount\n";
echo "Incomplete: $incompleteCount\n";

$totalAllUt = UraianTugas::where('tahun', 2026)->count();
echo "Total UraianTugas in DB (tahun 2026): $totalAllUt\n";

