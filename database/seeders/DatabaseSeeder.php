<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $users = [
            [
                'name' => 'Administrator SIAA Badilag',
                'nip' => '198001012005011001',
                'satuan_kerja' => 'Direktorat Jenderal Badan Peradilan Agama',
                'jabatan' => 'Administrator Sistem',
                'telepon' => '081122334455',
                'email' => 'admin@badilag.net',
                'password' => \Illuminate\Support\Facades\Hash::make('admin123'),
            ],
            [
                'name' => 'Ahmad Fauzi, S.H., M.H.',
                'nip' => '198501012010121001',
                'satuan_kerja' => 'Direktorat Jenderal Badan Peradilan Agama',
                'jabatan' => 'Analis SDM Aparatur Ahli Muda',
                'telepon' => '081234567890',
                'email' => 'fauzi@badilag.net',
                'password' => \Illuminate\Support\Facades\Hash::make('password123'),
            ],
            [
                'name' => 'Siti Rahmah, S.Kom., M.T.I.',
                'nip' => '199003152015032002',
                'satuan_kerja' => 'Pengadilan Agama Jakarta Pusat Kelas 1A',
                'jabatan' => 'Pranata Komputer Ahli Pertama',
                'telepon' => '081298765432',
                'email' => 'siti.rahmah@pa-jakartapusat.go.id',
                'password' => \Illuminate\Support\Facades\Hash::make('password123'),
            ],
            [
                'name' => 'Drs. H. Mulyadi, S.H., M.H.',
                'nip' => '197208201998031003',
                'satuan_kerja' => 'Pengadilan Tinggi Agama Surabaya',
                'jabatan' => 'Sekretaris',
                'telepon' => '081345678901',
                'email' => 'mulyadi@pta-surabaya.go.id',
                'password' => \Illuminate\Support\Facades\Hash::make('password123'),
            ],
            [
                'name' => 'Cut Mutia, S.Ag., M.S.I.',
                'nip' => '198212102008012004',
                'satuan_kerja' => 'Mahkamah Syar\'iyah Banda Aceh',
                'jabatan' => 'Panitera Muda Hukum',
                'telepon' => '081377889900',
                'email' => 'cutmutia@ms-bandaaceh.go.id',
                'password' => \Illuminate\Support\Facades\Hash::make('password123'),
            ],
        ];

        foreach ($users as $userData) {
            \App\Models\User::updateOrCreate(
                ['nip' => $userData['nip']],
                $userData
            );
        }

        // Dinonaktifkan: JabatanSeeder lama melakukan truncate dan menulis struktur flat lama tanpa unit_id.
        // $this->call(JabatanSeeder::class);

        // Digantikan oleh PetaJabatanSeeder yang membangun relasi hierarki Unit dan Jabatan
        $this->call(PetaJabatanSeeder::class);

        // Seeder Data Pegawai (110 Pegawai Riil Ditjen Badilag)
        $this->call(PegawaiSeeder::class);
    }
}