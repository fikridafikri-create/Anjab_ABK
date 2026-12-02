<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Modul Uraian Tugas (SI ANJAB & ABK Ditjen Badilag MA-RI)
    |--------------------------------------------------------------------------
    */

    // Tahun acuan default pengisian uraian tugas
    'tahun_default' => 2026,

    // Jam kerja efektif tahunan default sesuai seluruh berkas Excel resmi (235 hari x 5,5 jam ≈ 1.300 jam / 78.000 menit)
    'waktu_efektif_default' => 1300,

    // Standar WKE yang digunakan pada formulir ABK resmi (1.300 Jam/Tahun)
    'wke' => [
        'hari_jam' => 5.5,
        'hari_menit' => 330,
        'minggu_jam' => 27.5,
        'minggu_menit' => 1650,
        'bulan_jam' => 108.3,
        'bulan_menit' => 6500,
        'tahun_jam' => 1300,
        'tahun_menit' => 78000,
        'hari_kerja_efektif_tahun' => 235,
        'allowance_persen' => 30,
    ],

    // Aturan pembulatan jumlah pegawai:
    // 'standard' = pembulatan matematis biasa (PHP_ROUND_HALF_UP):
    // < 0.50 dibulatkan ke bawah, >= 0.50 dibulatkan ke atas.
    // Contoh: 1.48 -> 1, 1.50 -> 2, 0.23 -> 0.
    'pembulatan' => 'standard',

    /*
    |--------------------------------------------------------------------------
    | Kamus Kode Standar Bagian 15 (Syarat Jabatan Lain) & Bagian 13 (Lingkungan)
    | Sesuai Dokumen Formulir Analisis Jabatan Ditjen Badilag MA-RI
    |--------------------------------------------------------------------------
    */
    'kamus' => [
        // 15.b Bakat Kerja
        'bakat_kerja' => [
            'G' => [
                'kode' => 'G',
                'nama' => 'Intelegensia',
                'keterangan' => 'Kemampuan belajar secara umum.',
            ],
            'V' => [
                'kode' => 'V',
                'nama' => 'Bakat Verbal',
                'keterangan' => 'Kemampuan untuk memahami arti kata-kata dan penggunaannya secara tepat dan efektif.',
            ],
            'N' => [
                'kode' => 'N',
                'nama' => 'Bakat Numerik',
                'keterangan' => 'Kemampuan untuk melakukan operasi aritmetika secara tepat dan cepat.',
            ],
            'S' => [
                'kode' => 'S',
                'nama' => 'Bakat Pandang Ruang',
                'keterangan' => 'Kemampuan berpikir secara visual pada bentuk-bentuk geometris dan memahami bentuk 3 dimensi.',
            ],
            'P' => [
                'kode' => 'P',
                'nama' => 'Bakat Penerapan Bentuk',
                'keterangan' => 'Kemampuan menyerap rincian yang berkaitan dalam objek atau dalam gambar atau bahan grafik.',
            ],
            'Q' => [
                'kode' => 'Q',
                'nama' => 'Bakat Ketelitian',
                'keterangan' => 'Kemampuan menyerap perincian yang berkaitan dalam bahan verbal atau dalam tabel.',
            ],
            'K' => [
                'kode' => 'K',
                'nama' => 'Koordinasi Motorik',
                'keterangan' => 'Kemampuan mengkoordinasikan mata dan tangan secara cepat dan cermat dalam membuat gerakan yang mahir.',
            ],
            'F' => [
                'kode' => 'F',
                'nama' => 'Kecekatan Jari',
                'keterangan' => 'Kemampuan memanipulasi benda-benda kecil dengan jari jemari secara cepat dan teliti.',
            ],
            'M' => [
                'kode' => 'M',
                'nama' => 'Kecekatan Tangan',
                'keterangan' => 'Kemampuan menggerakkan tangan dengan mudah dan terampil.',
            ],
            'E' => [
                'kode' => 'E',
                'nama' => 'Koordinasi Mata, Tangan, Kaki',
                'keterangan' => 'Kemampuan menggerakkan tangan dan kaki secara terkoordinasi dengan penglihatan mata.',
            ],
            'C' => [
                'kode' => 'C',
                'nama' => 'Membedakan Warna',
                'keterangan' => 'Kemampuan memadukan atau membedakan warna-warna dengan jelas.',
            ],
        ],

        // 15.c Temperamen Kerja
        'temperamen_kerja' => [
            'D' => [
                'kode' => 'D',
                'nama' => 'DCP (Directing, Controlling, Planning)',
                'keterangan' => 'Kemampuan menyesuaikan diri menerima tanggung jawab untuk kegiatan memimpin, mengendalikan atau merencanakan.',
            ],
            'F' => [
                'kode' => 'F',
                'nama' => 'FIF (Feeling, Ideas, Facts)',
                'keterangan' => 'Kemampuan menyesuaikan diri dengan kegiatan yang mengandung penafsiran perasaan, gagasan atau fakta dari sudut pandangan pribadi.',
            ],
            'I' => [
                'kode' => 'I',
                'nama' => 'INFLU (Influencing)',
                'keterangan' => 'Kemampuan menyesuaikan diri untuk pekerjaan-pekerjaan mempengaruhi orang lain dalam pendapat, sikap atau pertimbangan mengenai gagasan.',
            ],
            'M' => [
                'kode' => 'M',
                'nama' => 'MVC (Measurable Criteria)',
                'keterangan' => 'Kemampuan menyesuaikan diri dengan pengambilan peraturan, pembuatan pertimbangan, atau pembuatan peraturan berdasarkan kriteria yang dapat diukur atau dapat diuji.',
            ],
            'J' => [
                'kode' => 'J',
                'nama' => 'SJC (Sensory & Judgmental Criteria)',
                'keterangan' => 'Kemampuan menyesuaikan diri pada kegiatan perbuatan kesimpulan penilaian atau pembuatan peraturan/keputusan berdasarkan kriteria rangsangan indera atau atas dasar pertimbangan pribadi.',
            ],
            'P' => [
                'kode' => 'P',
                'nama' => 'DEPL (Dealing with People)',
                'keterangan' => 'Kemampuan menyesuaikan diri dalam berhubungan dengan orang lain lebih dari hanya penerimaan dan pemberian instruksi.',
            ],
            'R' => [
                'kode' => 'R',
                'nama' => 'REPCON (Repetitive and Continuous)',
                'keterangan' => 'Kemampuan menyesuaikan diri dalam kegiatan-kegiatan yang berulang, atau secara terus menerus melakukan kegiatan yang sama, sesuai dengan perangkat prosedur, urutan atau kecepatan yang tertentu.',
            ],
            'S' => [
                'kode' => 'S',
                'nama' => 'PUS (Performing Under Stress)',
                'keterangan' => 'Kemampuan menyesuaikan diri untuk bekerja dengan ketegangan jiwa jika berhadapan dengan keadaan darurat, kritis, tidak biasa atau bahaya, atau bekerja dengan kecepatan kerja dan perhatian terus menerus merupakan keseluruhan atau sebagian aspek pekerjaan.',
            ],
            'T' => [
                'kode' => 'T',
                'nama' => 'STS (Set of Limits, Tolerance and Other Standards)',
                'keterangan' => 'Kemampuan menyesuaikan diri dengan situasi yang menghendaki pencapaian dengan tepat menurut perangkat batas, toleransi atau standar-standar tertentu.',
            ],
            'V' => [
                'kode' => 'V',
                'nama' => 'VARCH (Variety of Duties)',
                'keterangan' => 'Kemampuan menyesuaikan diri untuk melaksanakan berbagai tugas, sering berganti dari tugas yang satu ke tugas yang lainnya yang berbeda sifatnya, tanpa kehilangan efisiensi atau ketenangan diri.',
            ],
        ],

        // 15.d Minat Kerja (Tabel Formulir Dokumen Anjab)
        'minat_kerja' => [
            'R' => [
                'kode' => 'R',
                'keterangan' => 'Pekerjaan yang membutuhkan manipulasi eksplisit, teratur atau sistematik',
            ],
            'I' => [
                'kode' => 'I',
                'keterangan' => 'Pekerjaan yang membutuhkan ketelitian dan ketepatan tinggi',
            ],
            'S' => [
                'kode' => 'S',
                'keterangan' => 'Pekerjaan yang membutuhkan sifat sosial atau berkomunikasi dengan orang lain',
            ],
            'K' => [
                'kode' => 'K',
                'keterangan' => 'Pekerjaan yang bersifat administratif, rutin, dan klerikal',
            ],
            'A' => [
                'kode' => 'A',
                'keterangan' => 'Pekerjaan yang berhubungan dengan kegiatan artistik, kreatif, bebas dan tidak terikat aturan baku',
            ],
            'C' => [
                'kode' => 'C',
                'keterangan' => 'Pekerjaan yang berhubungan dengan kegiatan administrasi, pengarsipan, dan kepatuhan terhadap prosedur sistematis',
            ],
            'E' => [
                'kode' => 'E',
                'keterangan' => 'Pekerjaan yang berhubungan dengan kegiatan kepemimpinan, mempengaruhi atau mengarahkan orang lain untuk mencapai tujuan organisasi',
            ],
        ],

        // 15.g Fungsi Pekerjaan Terhadap Data
        'fungsi_data' => [
            'D0' => ['kode' => 'D0', 'keterangan' => 'Memadukan Data'],
            'D1' => ['kode' => 'D1', 'keterangan' => 'Mengkoordinasi Data'],
            'D2' => ['kode' => 'D2', 'keterangan' => 'Menganalisis Data'],
            'D3' => ['kode' => 'D3', 'keterangan' => 'Menghitung Data'],
            'D4' => ['kode' => 'D4', 'keterangan' => 'Menyalin Data'],
            'D5' => ['kode' => 'D5', 'keterangan' => 'Membandingkan Data'],
        ],

        // 15.g Fungsi Pekerjaan Terhadap Orang
        'fungsi_orang' => [
            'O0' => ['kode' => 'O0', 'keterangan' => 'Menasihati'],
            'O1' => ['kode' => 'O1', 'keterangan' => 'Berunding'],
            'O2' => ['kode' => 'O2', 'keterangan' => 'Mengajar'],
            'O6' => ['kode' => 'O6', 'keterangan' => 'Berbicara/Memberi Tanda'],
            'O7' => ['kode' => 'O7', 'keterangan' => 'Melayani Orang'],
            'O8' => ['kode' => 'O8', 'keterangan' => 'Memberikan Instruksi'],
        ],

        // 13. Aspek Kondisi Lingkungan Kerja (a - i)
        'lingkungan_kerja' => [
            'tempat_kerja' => [
                'label' => 'Tempat kerja',
                'huruf' => 'a',
                'saran' => ['Di dalam dan luar ruangan', 'Di dalam ruangan', 'Di luar ruangan'],
            ],
            'suhu' => [
                'label' => 'Suhu',
                'huruf' => 'b',
                'saran' => ['Dingin', 'Normal/Sedang', 'Panas'],
            ],
            'udara' => [
                'label' => 'Udara',
                'huruf' => 'c',
                'saran' => ['Sejuk', 'Kering', 'Lembab'],
            ],
            'keadaan_ruangan' => [
                'label' => 'Keadaan Ruangan',
                'huruf' => 'd',
                'saran' => ['Memadai', 'Baik', 'Cukup luas', 'Leluasa'],
            ],
            'letak' => [
                'label' => 'Letak',
                'huruf' => 'e',
                'saran' => ['Strategis', 'Rata', 'Di tempat tinggi', 'Lantai 1'],
            ],
            'penerangan' => [
                'label' => 'Penerangan',
                'huruf' => 'f',
                'saran' => ['Cukup', 'Terang', 'Redup'],
            ],
            'suara' => [
                'label' => 'Suara',
                'huruf' => 'g',
                'saran' => ['Tenang/tidak bising', 'Tenang', 'Bising'],
            ],
            'keadaan_tempat_kerja' => [
                'label' => 'Keadaan tempat kerja',
                'huruf' => 'h',
                'saran' => ['Bersih', 'Bersih dan rapi', 'Nyaman'],
            ],
            'getaran' => [
                'label' => 'Getaran',
                'huruf' => 'i',
                'saran' => ['Tidak ada', 'Rendah', 'Sedang'],
            ],
        ],

        // 15.f Komponen Kondisi Fisik
        'kondisi_fisik' => [
            'jenis_kelamin' => 'Jenis Kelamin',
            'umur' => 'Umur',
            'tinggi_badan' => 'Tinggi badan',
            'berat_badan' => 'Berat badan',
            'postur_badan' => 'Postur badan',
            'penampilan' => 'Penampilan',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Template Standar Nilai Default Formulir Bagian 12 - 17 & Penutup
    | (Diisi di memori pada dokumen baru, atau via tombol "Isi dari template standar")
    |--------------------------------------------------------------------------
    */
    'template' => [
        // 12. Korelasi Jabatan (4 baris)
        'korelasi_jabatan' => [
            [
                'jabatan' => 'Pejabat Pimpinan Tinggi Pratama',
                'unit_kerja' => 'Ditjen Badilag',
                'dalam_hal' => 'Dalam rangka konsultasi',
            ],
            [
                'jabatan' => 'Pejabat Administrator',
                'unit_kerja' => 'Ditjen Badilag',
                'dalam_hal' => 'Dalam rangka konsultasi',
            ],
            [
                'jabatan' => 'Pejabat Pengawas',
                'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama',
                'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas',
            ],
            [
                'jabatan' => 'Pejabat Fungsional dan Pelaksana',
                'unit_kerja' => 'Ditjen Badilag, Mahkamah Agung RI, dan Pengadilan di Lingkungan Peradilan Agama',
                'dalam_hal' => 'Dalam rangka koordinasi pelaksanaan tugas',
            ],
        ],

        // 13. Kondisi Lingkungan Kerja (9 aspek)
        'lingkungan_kerja' => [
            'tempat_kerja' => 'Di dalam dan luar ruangan',
            'suhu' => 'Dingin',
            'udara' => 'Sejuk',
            'keadaan_ruangan' => 'Memadai',
            'letak' => 'Strategis',
            'penerangan' => 'Cukup',
            'suara' => 'Tenang/tidak bising',
            'keadaan_tempat_kerja' => 'Bersih',
            'getaran' => 'Tidak ada',
        ],

        // 14. Risiko Bahaya (4 baris)
        'risiko_bahaya' => [
            [
                'bahaya' => 'Stres',
                'penyebab' => 'Tekanan dan volume pekerjaan',
            ],
            [
                'bahaya' => 'Ambeien',
                'penyebab' => 'Terlalu sering duduk',
            ],
            [
                'bahaya' => 'Sakit Kepala',
                'penyebab' => 'Tekanan dan volume pekerjaan',
            ],
            [
                'bahaya' => 'Maag/Gerd',
                'penyebab' => 'Tekanan dan volume pekerjaan',
            ],
        ],

        // 15. Syarat Jabatan Lain
        'syarat_jabatan' => [
            'keterampilan_kerja' => 'Keterampilan mengoperasikan komputer dan menganalisis data kepegawaian',
            'bakat' => ['G', 'V', 'N', 'Q'],
            'temperamen' => ['D', 'F', 'I', 'M', 'J', 'V'],
            'minat' => ['R', 'I', 'S', 'K'],
            'upaya_fisik' => 'Duduk, Berdiri, Berjalan, Melihat, Berbicara, Mendengar, Bekerja dengan jari, Ketajaman jarak dekat, Melihat berbagai warna',
            'kondisi_fisik' => [
                'jenis_kelamin' => 'laki-laki/perempuan',
                'umur' => 'tidak ada persyaratan khusus',
                'tinggi_badan' => 'tidak ada persyaratan khusus',
                'berat_badan' => 'tidak ada persyaratan khusus',
                'postur_badan' => 'tidak ada persyaratan khusus',
                'penampilan' => 'bersih dan rapi',
            ],
            'fungsi_data' => ['D0', 'D1', 'D2', 'D3', 'D4', 'D5'],
            'fungsi_orang' => ['O0', 'O1', 'O2', 'O6', 'O7', 'O8'],
        ],

        // 16. Prestasi Kerja yang Diharapkan
        'prestasi_kerja' => 'Baik/sangat baik.',

        // Penutup (Blok Tanda Tangan)
        'penutup' => [
            'tempat' => 'Jakarta',
            'jabatan' => 'Sekretaris',
            'nama' => 'Arief Hidayat',
        ],
    ],
];
