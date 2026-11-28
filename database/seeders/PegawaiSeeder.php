<?php

namespace Database\Seeders;

use App\Models\Jabatan;
use App\Models\Pegawai;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;

class PegawaiSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $csvPath = database_path('data/data_pegawai.csv');

        if (!file_exists($csvPath)) {
            $this->command->error("File CSV data pegawai tidak ditemukan di: {$csvPath}");
            return;
        }

        $file = fopen($csvPath, 'r');
        if (!$file) {
            $this->command->error("Gagal membuka file CSV data pegawai.");
            return;
        }

        // Ambil header
        $header = fgetcsv($file);
        $count = 0;

        // Siapkan kamus jabatan untuk mencocokkan jabatan_id jika memungkinkan
        $allJabatans = Jabatan::all(['id', 'nama_jabatan']);

        while (($row = fgetcsv($file)) !== false) {
            if (empty($row) || !isset($row[1]) || trim($row[1]) === '') {
                continue;
            }

            $noRaw = trim($row[0] ?? '');
            $noUrut = is_numeric($noRaw) ? (int)$noRaw : null;
            $nama = trim($row[1] ?? '');
            $nip = trim($row[2] ?? '');
            $nik = trim($row[3] ?? '');
            $tempatLahir = trim($row[4] ?? '');
            $tanggalLahirRaw = trim($row[5] ?? '');
            $jk = strtoupper(trim($row[6] ?? ''));
            $pendidikan = trim($row[7] ?? '');
            $jabatanStr = trim($row[8] ?? '');
            $tmtGolRaw = trim($row[9] ?? '');
            $golongan = trim($row[10] ?? '');
            $tmtMutasiRaw = trim($row[11] ?? '');
            $satker = trim($row[12] ?? '') ?: 'Direktorat Jenderal Badan Peradilan Agama';
            $kls = trim($row[13] ?? '') ?: 'Pusat';
            $wilayah = trim($row[14] ?? '') ?: 'Mahkamah Agung';
            $ket = trim($row[15] ?? '');

            // Konversi tanggal lahir
            $tanggalLahir = null;
            if (!empty($tanggalLahirRaw)) {
                try {
                    $tanggalLahir = Carbon::createFromFormat('d-m-Y', $tanggalLahirRaw)->format('Y-m-d');
                } catch (\Exception $e) {
                    $tanggalLahir = null;
                }
            }

            // Konversi TMT Gol
            $tmtGol = null;
            if (!empty($tmtGolRaw)) {
                try {
                    $tmtGol = Carbon::createFromFormat('d-m-Y', $tmtGolRaw)->format('Y-m-d');
                } catch (\Exception $e) {
                    $tmtGol = null;
                }
            }

            // Konversi TMT Mutasi
            $tmtMutasi = null;
            if (!empty($tmtMutasiRaw)) {
                try {
                    $tmtMutasi = Carbon::createFromFormat('d-m-Y', $tmtMutasiRaw)->format('Y-m-d');
                } catch (\Exception $e) {
                    $tmtMutasi = null;
                }
            }

            // Coba cari kecocokan jabatan_id
            $matchedJabatanId = null;
            if (!empty($jabatanStr)) {
                // Bersihkan string jabatan jika ada koma misalnya "Sekretaris Direktorat Jenderal, Sekretariat" -> "Sekretaris Direktorat Jenderal"
                $firstPart = explode(',', $jabatanStr)[0];
                $cleanName = trim($firstPart);

                $match = $allJabatans->first(function ($j) use ($cleanName, $jabatanStr) {
                    return strcasecmp($j->nama_jabatan, $cleanName) === 0 || strcasecmp($j->nama_jabatan, $jabatanStr) === 0;
                });

                if ($match) {
                    $matchedJabatanId = $match->id;
                }
            }

            // Simpan / Perbarui Pegawai
            Pegawai::updateOrCreate(
                ['nip' => $nip ?: null, 'nama' => $nama],
                [
                    'no_urut' => $noUrut,
                    'nik' => $nik ?: null,
                    'tempat_lahir' => $tempatLahir ?: null,
                    'tanggal_lahir' => $tanggalLahir,
                    'jenis_kelamin' => in_array($jk, ['L', 'P']) ? $jk : null,
                    'pendidikan_terakhir' => $pendidikan ?: null,
                    'jabatan' => $jabatanStr,
                    'jabatan_id' => $matchedJabatanId,
                    'tmt_gol' => $tmtGol,
                    'golongan' => $golongan ?: null,
                    'tmt_mutasi' => $tmtMutasi,
                    'satker' => $satker,
                    'kls' => $kls,
                    'wilayah' => $wilayah,
                    'keterangan' => $ket ?: null,
                ]
            );

            $count++;
        }

        fclose($file);

        $this->command->info("Berhasil mengimpor {$count} data pegawai dari file CSV.");
    }
}

