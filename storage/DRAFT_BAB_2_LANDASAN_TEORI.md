# BAB II
# LANDASAN TEORI

## 2.1. Konsep Dasar Sistem
Pemahaman komprehensif mengenai perancangan dan evaluasi sistem informasi menuntut penguasaan landasan teoretis yang kokoh mengenai hakikat sistem, hierarki transformasi data menjadi informasi yang bernilai guna, serta siklus pemrosesan data. Rangkaian teori fundamental ini menjadi fondasi analitis dalam membedah kelemahan tata kelola data konvensional serta merumuskan arsitektur sistem informasi yang adaptif terhadap kebutuhan operasional instansi pemerintah (Umam et al., 2026).

### 2.1.1. Pengertian Sistem
Sistem pada dasarnya merupakan tatanan terstruktur yang tersusun dari sekumpulan elemen, komponen, atau subsistem yang saling terhubung secara terkoordinasi, beroperasi bersama-sama, serta berinteraksi secara harmonis dalam suatu jaringan prosedur kerja guna mewujudkan sasaran spesifik yang telah ditetapkan oleh organisasi. Kegagalan atau ketidakterhubungan pada salah satu subsistem, seperti halnya fragmentasi berkas kerja administratif yang tidak terintegrasi, niscaya akan menimbulkan hambatan operasional yang berdampak langsung terhadap performa kinerja keseluruhan rantai birokrasi (Umam et al., 2026).

Suatu kesatuan kerja dapat diidentifikasi dan dikategorikan sebagai sebuah sistem yang andal manakala memiliki karakteristik dan karakteristik dasar pembentuk sistem, yang meliputi:
1. **Komponen Sistem (*Components*)**: Berbagai unsur internal, baik berwujud fisik maupun konseptual, yang menjalankan peran operasional tersendiri namun saling bergantung satu sama lain.
2. **Batasan Sistem (*Boundary*)**: Ruang lingkup atau garis demarkasi yang memisahkan kewenangan operasional suatu sistem dengan sistem lainnya atau dengan lingkungan di luar dirinya.
3. **Lingkungan Luar Sistem (*Environment*)**: Segala entitas atau kondisi eksternal yang berada di luar batasan sistem, yang dapat memberikan pengaruh konstruktif maupun kendala terhadap kesinambungan kerja sistem.
4. **Penghubung Sistem (*Interface*)**: Media perantara atau saluran integrasi yang memungkinkan terjadinya perpindahan sumber daya, aliran data, dan instruksi kendali antarsubsistem.
5. **Masukan Sistem (*Input*)**: Bahan mentah, energi, atau rekaman data awal yang dimasukkan ke dalam mekanisme kerja untuk diproses lebih lanjut.
6. **Pengolahan Sistem (*Processing*)**: Rangkaian aktivitas transformasi logis, perhitungan matematis, atau manipulasi prosedural yang mengonversi masukan mentah menjadi keluaran yang memiliki nilai tambah.
7. **Keluaran Sistem (*Output*)**: Hasil akhir dari aktivitas pengolahan data yang disajikan kepada para pemangku kepentingan dalam format yang informatif dan siap digunakan.
8. **Sasaran dan Tujuan Sistem (*Objective and Goal*)**: Target operasional jangka pendek (*sasaran*) serta visi kelembagaan jangka panjang (*tujuan*) yang menjadi orientasi utama dari eksistensi sistem tersebut (Umam et al., 2026).

Sistem dapat diklasifikasikan ke dalam beberapa sudut pandang fungsional berdasarkan karakteristik operasionalnya, antara lain:
1. **Sistem Abstrak (*Abstract System*) dan Sistem Fisik (*Physical System*)**: Sistem abstrak berupa susunan gagasan, konsep, atau susunan regulasi tertulis yang tidak kasat mata, sedangkan sistem fisik merupakan sekumpulan elemen materiil yang dapat diamati dan disentuh secara nyata, seperti perangkat keras komputer, meja kerja, dan tumpukan lembaran arsip fisik.
2. **Sistem Alamiah (*Natural System*) dan Sistem Buatan Manusia (*Human-Made System*)**: Sistem alamiah terbentuk melalui dinamika ekosistem alam tanpa campur tangan manusia, sedangkan sistem buatan manusia dirancang secara terencana oleh manusia untuk menyelesaikan problem administratif dan operasional tertentu, seperti halnya rancang bangun sistem informasi pengolahan uraian tugas pegawai.
3. **Sistem Tertutup (*Closed System*) dan Sistem Terbuka (*Open System*)**: Sistem tertutup beroperasi secara terisolasi tanpa menerima pengaruh dari lingkungan luar, sedangkan sistem terbuka senantiasa berinteraksi, beradaptasi, dan menerima masukan serta tuntutan perubahan regulasi dari lingkungan eksternal organisasi.
4. **Sistem Deterministik (*Deterministic System*) dan Sistem Probabilistik (*Probabilistic System*)**: Sistem deterministik beroperasi menurut pola logika yang pasti sehingga keluarannya dapat diprediksi secara eksak, sedangkan sistem probabilistik memiliki kemungkinan kondisi yang dipengaruhi oleh ketidakpastian sehingga memerlukan pendekatan estimasi (Umam et al., 2026).

---

### 2.1.2. Pengertian Data dan Informasi
Dalam diskursus ilmu sistem informasi, data dan informasi merupakan dua tingkatan entitas kognitif yang berbeda secara fundamental namun berada dalam satu kesatuan garis pemrosesan yang berkesinambungan (Rahman, Rambe, & Sinaga, 2024).

Data merupakan representasi mentah dari fakta-fakta empiris, catatan peristiwa harian, kuantitas, atau hasil observasi lapangan yang berdiri sendiri serta belum memiliki signifikansi praktis bagi pengambil keputusan karena belum ditata melalui prosedur pemrosesan tertentu. Wujud data dapat berupa barisan karakter teks, angka nominal, kode identitas, maupun rekaman berkas digital yang masih terfragmentasi pada masing-masing meja kerja pengelola administrasi (Rahman, Rambe, & Sinaga, 2024).

Sebaliknya, informasi merupakan kompilasi data yang telah melalui tahapan verifikasi, penyaringan, perhitungan, dan pengorganisasian ke dalam format terstruktur sehingga mengandung makna kontekstual yang dapat dipahami serta memberikan kegunaan substantif bagi penerimanya. Nilai strategis dari sebuah informasi terletak pada kemampuannya untuk mereduksi ketidakpastian, mengonfirmasi status operasional, serta menjadi dasar pertimbangan yang valid dalam penetapan arah kebijakan manajemen kepegawaian (Umam et al., 2026).

Derajat kemanfaatan suatu informasi dalam mendukung tata kelola instansi sangat ditentukan oleh parameter mutu yang melekat padanya. Kualitas informasi tersebut diukur melalui empat dimensi esensial:
1. **Akurat (*Accurate*)**: Informasi harus terbebas dari bias, kesalahan ketik (*typo*), distorsi data, maupun kesalahan kalkulasi formula matematika, sehingga mencerminkan fakta kepegawaian yang sesungguhnya di lapangan.
2. **Tepat Waktu (*Timeliness*)**: Informasi harus dapat diakses dan tersaji kepada pihak pimpinan pada saat dibutuhkan untuk pengambilan keputusan mendesak, sebab informasi yang akurat sekalipun akan kehilangan nilai strategisnya apabila tiba terlambat.
3. **Relevan (*Relevance*)**: Muatan informasi yang disampaikan harus memiliki tautan langsung dengan substansi kebutuhan analisis kerja yang sedang dihadapi oleh penerima informasi.
4. **Lengkap (*Completeness*)**: Informasi disajikan secara menyeluruh dan tidak terpotong-potong, memuat seluruh variabel penting yang dipersyaratkan tanpa menyisakan ruang keraguan bagi pihak pengambil kebijakan (Rahman, Rambe, & Sinaga, 2024).

---

### 2.1.3. Konsep Sistem Informasi
Sistem informasi didefinisikan sebagai sinergi terencana antara komponen teknologi komputasi, infrastruktur jaringan, pangkalan data, dan aktivitas sumber daya manusia yang dirancang secara sistematis untuk menghimpun, mengolah, menyimpan, mengamankan, serta mendistribusikan informasi guna mendukung kelancaran operasional harian, pengendalian manajerial, dan perumusan keputusan strategis dalam suatu organisasi (Eja, Tute, & Mando, 2022).

Keberhasilan implementasi suatu sistem informasi yang handal ditopang oleh enam blok komponen pembangun (*building blocks*) yang saling melengkapi:
1. **Perangkat Keras (*Hardware*)**: Fasilitas fisik komputasi yang berfungsi sebagai sarana input, pemrosesan data, media penyimpanan magnetik/elektronik, dan penampil keluaran, seperti unit komputer kerja, peladen (*server*), pemindai (*scanner*), dan perangkat cetak.
2. **Perangkat Lunak (*Software*)**: Serangkaian instruksi program logika, kerangka kerja aplikasi, dan sistem manajemen basis data (*Database Management System* / DBMS) yang mengendalikan fungsi perangkat keras agar berjalan sesuai alur logika bisnis yang dikehendaki.
3. **Basis Data (*Database*)**: Kumpulan tabel-tabel data relasional yang tersimpan secara terstruktur, terpusat, dan terindeks, sehingga memudahkan penarikan data secara cepat tanpa memicu timbulnya anomali atau duplikasi catatan yang tidak terkontrol.
4. **Jaringan Telekomunikasi (*Network & Communication*)**: Infrastruktur komunikasi lokal (*Local Area Network* / LAN) maupun jaringan publik (*internet*) yang memfasilitasi pertukaran data antarperangkat dan kolaborasi multipengguna secara simultan.
5. **Prosedur Kerja (*Procedures*)**: Kumpulan panduan pelaksanaan teknis, aturan tata kelola, kebijakan operasional standar (*Standard Operating Procedures* / SOP), serta regulasi perundangan yang menjadi pedoman manusia dalam mengoperasikan sistem.
6. **Sumber Daya Manusia (*Brainware*)**: Seluruh personel yang terlibat dalam siklus hidup sistem informasi, mencakup operator penginput data, staf analis sistem, administrator pangkalan data, teknisi jaringan, pimpinan unit kerja selaku verifikator, hingga pengguna akhir (*end-user*) (Eja, Tute, & Mando, 2022).

Di lingkungan lembaga penegak hukum dan peradilan, modernisasi sistem informasi memegang peranan krusial dalam mengakselerasi agenda Reformasi Birokrasi dan penerapan Sistem Pemerintahan Berbasis Elektronik (SPBE). Digitalisasi tata kelola administrasi kepegawaian memastikan bahwa setiap rumusan formasi dan beban tugas aparatur dapat dikelola secara transparan, akuntabel, dan bebas dari kelemahan penanganan manual yang lambat (Mahendra & Farisi, 2026).

---

### 2.1.4. Pengolahan Data
Pengolahan data (*data processing*) merupakan siklus aktivitas bertahap yang dilakukan untuk memanipulasi, mengonversi, dan merestrukturisasi kumpulan fakta mentah menjadi bentuk baru yang lebih komunikatif berupa informasi yang siap pakai (Umam et al., 2026).

Aktivitas pengolahan data pada hakikatnya berputar dalam suatu siklus pemrosesan (*data processing cycle*) yang mencakup lima tahapan utama:
1. **Tahap Penangkapan dan Masukan (*Data Capturing & Input*)**: Proses menghimpun data mentah dari formulir sumber, nota dinas, atau lembaran kerja untuk dimasukkan ke dalam media pemrosesan.
2. **Tahap Manipulasi dan Pemrosesan (*Processing*)**: Rangkaian operasi logis dan aritmetika yang meliputi pengelompokan (*classifying*), pengurutan hierarki (*sorting*), penggabungan catatan (*merging*), serta perhitungan formula beban kerja dan jam efektif kerja.
3. **Tahap Luaran (*Output*)**: Penyajian hasil manipulasi data ke dalam format laporan yang komunikatif, baik dalam wujud tayangan antarmuka layar sistem (*dashboard*), tabel rekapitulasi digital, maupun naskah dokumen siap cetak.
4. **Tahap Penyimpanan (*Storage*)**: Penyimpanan rekaman data transaksi dan informasi hasil olahan ke dalam media arsip terpusat agar integritas berkas tetap terjaga dan dapat diakses kembali sewaktu-waktu saat dibutuhkan.
5. **Tahap Umpan Balik (*Feedback*)**: Evaluasi terhadap kualitas laporan luaran yang dihasilkan untuk mengetahui apakah hasil pengolahan telah memenuhi standar validitas atau memerlukan koreksi pada siklus masukan berikutnya (Umam et al., 2026).

Pada model proses bisnis konvensional yang masih bersifat manual, pengolahan data dikerjakan sepenuhnya menggunakan tenaga manusia dengan sarana dokumen lembar sebar Microsoft Excel yang berdiri sendiri pada masing-masing komputer unit kerja. Pengolahan data manual semacam ini memiliki kerentanan yang sangat tinggi, antara lain mudah terjadinya inkonsistensi penulisan nama atau kode jabatan, kerusakan formula perhitungan matematis akibat kekeliruan penyuntingan sel, lambatnya konsolidasi data ketika pimpinan memerlukan rekapitulasi cepat, serta tidak adanya riwayat pelacakan otorisasi perubahan dokumen yang memadai (Mahendra & Farisi, 2026).

---

## 2.2. Teori Pendukung
Guna mengkaji secara mendalam permasalahan pada proses bisnis pengolahan data uraian jabatan pegawai di Bagian Kepegawaian Ditjen Badilag MA-RI, diperlukan kerangka teori pendukung yang terfokus, meliputi regulasi analisis jabatan aparatur sipil negara, pemodelan grafis proses bisnis dengan *Activity Diagram*, analisis dokumen masukan dan keluaran, evaluasi kelemahan sistem dengan kerangka Analisis PIECES, serta metodologi analisis manfaat sistem usulan (Rahman, Rambe, & Sinaga, 2024).

### 2.2.1. Analisis Jabatan dan Uraian Tugas Pegawai
Manajemen kepegawaian pada sektor publik menempatkan analisis jabatan dan analisis beban kerja sebagai pilar penentu dalam penataan kelembagaan, pembagian wewenang yang proporsional, serta penetapan formasi pegawai yang akuntabel (Tonapa & Malik, 2023).

Berdasarkan ketentuan hukum yang tertuang dalam Peraturan Menteri Pendayagunaan Aparatur Negara dan Reformasi Birokrasi Republik Indonesia Nomor 1 Tahun 2020 tentang Pedoman Analisis Jabatan dan Analisis Beban Kerja, Analisis Jabatan didefinisikan sebagai tata cara pengumpulan, pencatatan, pengolahan, dan penyusunan fakta-fakta tugas jabatan menjadi informasi jabatan yang sistematis. Sementara itu, Analisis Beban Kerja adalah metodologi penelaahan manajemen yang dilaksanakan untuk memperoleh data mengenai tingkat efektivitas dan efisiensi kerja unit organisasi berdasarkan volume penugasan yang wajib diselesaikan dalam kurun waktu satu tahun kalender (Kementerian Pendayagunaan Aparatur Negara dan Reformasi Birokrasi, 2020).

Penyusunan analisis jabatan yang komprehensif pada instansi peradilan memberikan kontribusi strategis bagi penataan sumber daya manusia aparatur sipil negara, yaitu:
1. Menyediakan peta jabatan yang menggambarkan susunan penempatan nama jabatan, jenjang jabatan pimpinan, fungsional keahlian/keterampilan, serta jabatan pelaksana secara berjenjang.
2. Menjadi acuan baku dalam menetapkan syarat kualifikasi formal pendidikan, pelatihan fungsional, dan kompetensi manajerial yang wajib dimiliki oleh setiap pemangku jabatan.
3. Menghitung kebutuhan riil kuota pegawai pada tiap-tiap subbagian, sehingga mencegah terjadinya penumpukan beban tugas (*overload*) maupun ketimpangan penempatan pegawai (*underload*).
4. Menjadi tolok ukur obyektif dalam penilaian kinerja aparatur, penyusunan Sasaran Kinerja Pegawai (SKP), serta perencanaan pola karier dan mutasi penugasan pegawai (Tonapa & Malik, 2023).

Produk utama dari pelaksanaan analisis jabatan adalah dokumen informasi jabatan yang di dalamnya memuat rumusan uraian jabatan (*job description*). Mengacu pada pedoman standar instansi pemerintah, struktur uraian jabatan pegawai aparatur negara tersusun atas sebelas komponen wajib:
1. **Identitas Jabatan**: Memuat nama jabatan resmi, kode jabatan, unit kerja eselon penempatan, serta kedudukan posisi dalam bagan struktur organisasi.
2. **Ikhtisar Jabatan**: Uraian ringkas yang mencerminkan fungsi pokok, tujuan keberadaan jabatan, dan esensi peranan posisi tersebut dalam mendukung kinerja unit.
3. **Kualifikasi Jabatan**: Kriteria formal yang dipersyaratkan bagi pemangku jabatan, meliputi jenjang pendidikan minimal, rumpun jurusan, sertifikasi pelatihan penjenjangan/teknis, serta pengalaman kerja empiris.
4. **Tugas Pokok dan Uraian Tugas**: Inventarisasi rincian langkah kerja operasional harian, mingguan, maupun tahunan yang dilengkapi dengan satuan hasil kerja, jumlah volume kerja tahunan, norma waktu penyelesaian per output (dalam hitungan menit atau jam), serta kalkulasi jam kerja efektif tahunan berdasarkan norma Waktu Kerja Efektif (WKE) sebesar 1.250 jam atau 75.000 menit per tahun.
5. **Bahan Kerja**: Dokumen acuan, disposisi naskah dinas, peraturan perundangan, berkas perkara, atau surat permohonan yang digunakan sebagai dasar dalam menjalankan tugas.
6. **Perangkat Kerja**: Sarana komputer, printer, perlengkapan ATK, jaringan telekomunikasi, dan aplikasi pendukung yang dipergunakan untuk memproses bahan kerja.
7. **Hasil Kerja**: Luaran fisik maupun jasa administratif yang dihasilkan, seperti tersusunnya konsep nota dinas, diterbitkannya SK mutasi, laporan rekapitulasi data, atau terselesaikannya layanan bantuan hukum peradilan.
8. **Tanggung Jawab dan Wewenang**: Batasan kewajiban formal yang harus dipertanggungjawabkan kepada atasan langsung serta ruang wewenang legal dalam menetapkan tindakan administratif.
9. **Korelasi Jabatan**: Rantai interaksi koordinasi kerja vertikal dengan atasan, horizontal dengan rekan sejawat pada unit setingkat, maupun hubungan kemitraan dengan instansi eksternal.
10. **Kondisi Lingkungan dan Risiko Bahaya Kerja**: Deskripsi kondisi fisik tempat pelaksanaan tugas (suhu, ventilasi udara, tingkat kebisingan perkantoran) serta antisipasi terhadap potensi risiko fisik maupun tekanan psikologis kerja.
11. **Syarat Jabatan**: Profil atribut psikologis dan kompetensi kerja yang mencakup bakat kerja (*aptitudes*), temperamen kepribadian (*temperaments*), minat kerja (*interests*), serta kesiapan kondisi jasmani yang memadai (Kementerian Pendayagunaan Aparatur Negara dan Reformasi Birokrasi, 2020).

---

### 2.2.2. Pemodelan Proses Bisnis dan Activity Diagram
Analisis rekayasa sistem informasi membutuhkan instrumen visualisasi grafis yang berkemampuan memetakan alur interaksi aktivitas manusia dan dokumen secara terstruktur guna mengidentifikasi titik kemacetan kerja (*bottleneck*) pada alur kerja konvensional (Rahman, Rambe, & Sinaga, 2024).

Proses bisnis dapat dimaknai sebagai jalinan rangkaian aktivitas operasional yang terkoordinasi dan terikat pada aturan kerja tertentu, yang melibatkan partisipasi berbagai peran staf, pemanfaatan sumber daya peralatan, serta peredaran dokumen naskah dinas untuk mencapai target kinerja yang bernilai tambah bagi pemangku kepentingan organisasi (Fahlevi, Zuhri, & Hasan, 2024).

Untuk mendokumentasikan dan memodelkan logika proses bisnis tersebut secara terstandarisasi, dipergunakan *Unified Modeling Language* (UML) sebagai bahasa grafis pemodelan berorientasi objek yang diakui secara luas. UML menyediakan ragam diagram visual yang dapat menggambarkan aspek statis struktural maupun perilaku dinamis (*behavioral*) dari interaksi sistem (Fahlevi, Zuhri, & Hasan, 2024).

Salah satu diagram perilaku yang sangat representatif untuk memodelkan proses bisnis berjalan maupun usulan adalah *Activity Diagram*. Diagram ini berfungsi memvisualisasikan dinamika aliran langkah aktivitas kerja (*workflow*), urutan eksekusi penugasan dari status awal (*initial state*), percabangan kondisi keputusan (*decision*), penyatuan jalur kerja (*merge*), konkurensi paralel (*fork/join*), hingga mencapai status penghentian akhir (*final state*) (Rahman, Rambe, & Sinaga, 2024).

Keunggulan utama *Activity Diagram* dalam menganalisis prosedur manual terletak pada kemampuannya mengintegrasikan partisi pembagi peran atau jalur renang (*swimlanes*). *Swimlane* membagi kanvas diagram ke dalam kolom-kolom unit penanggung jawab secara visual, sehingga batas pembagian wewenang antara staf pengelola kepegawaian, verifikator data, pimpinan subbagian, hingga Kepala Bagian Kepegawaian dapat terlihat secara transparan dan mudah dipahami (Rahman, Rambe, & Sinaga, 2024).

Simbol-simbol baku yang dipergunakan dalam merancang *Activity Diagram* disajikan secara terperinci pada Tabel II.1 sebagai berikut:

**Tabel II.1.**
**Simbol-Simbol Standar Pemodelan Activity Diagram**

| No | Nama Simbol | Bentuk Notasi Visual | Fungsi dan Makna Notasi |
| :---: | :--- | :---: | :--- |
| 1 | *Initial Node* (Titik Mulai) | Lingkaran hitam pejal padat | Menandai titik pemicu awal dimulainya suatu aliran proses bisnis atau siklus aktivitas kerja. |
| 2 | *Action State* / *Activity* (Aktivitas) | Kotak persegi panjang dengan sudut membulat | Menggambarkan tindakan operasional, instruksi kerja, atau eksekusi fungsi yang dikerjakan aktor atau sistem. |
| 3 | *Control Flow* (Garis Aliran) | Garis panah berarah tunggal | Menunjukkan runtutan arah perpindahan kendali tindakan dari satu aktivitas ke aktivitas selanjutnya. |
| 4 | *Decision Node* (Percabangan Logika) | Belah ketupat (*diamond*) tunggal | Menunjukkan titik evaluasi logika kondisi dengan beberapa alternatif aliran berdasarkan syarat tertentu (*guard condition*). |
| 5 | *Merge Node* (Penggabungan Jalur) | Belah ketupat (*diamond*) jamak | Menyatukan kembali berbagai jalur aliran percabangan alternatif menuju ke dalam satu aliran utama yang sama. |
| 6 | *Fork Node* (Percabangan Simultan) | Batang garis horizontal tebal terbuka | Memecah satu aliran proses tunggal menjadi dua atau lebih aktivitas paralel yang dikerjakan secara bersamaan. |
| 7 | *Join Node* (Sinkronisasi Simultan) | Batang garis horizontal tebal tertutup | Menyatukan kembali beberapa rantai aktivitas paralel yang seluruhnya wajib tuntas sebelum aliran dilanjutkan. |
| 8 | *Activity Final Node* (Titik Akhir) | Lingkaran dengan lingkaran luar konsentris | Menandai titik pemberhentian tuntas dari keseluruhan rangkaian proses dalam suatu siklus aktivitas. |
| 9 | *Swimlane* (Partisi Peran Aktor) | Garis kolom vertikal atau horizontal | Memetakan dan mengelompokkan tindakan berdasarkan peran entitas, jabatan, atau divisi yang berwenang melaksanakannya. |

*Sumber: Diadaptasi dari Fahlevi, Zuhri, & Hasan (2024) dan Rahman, Rambe, & Sinaga (2024).*

---

### 2.2.3. Analisis Dokumen Masukan dan Dokumen Keluaran
Pada telaah analisis sistem terhadap proses bisnis yang masih bersifat manual dan konvensional, dokumen tertulis memegang peran sentral sebagai pembawa data transaksi (*data carrier*) yang mengalirkan fakta pekerjaan antarentitas birokrasi (Rahman, Rambe, & Sinaga, 2024).

Dokumen masukan (*input document*) merupakan berkas, formulir, atau data acuan mentah yang dihimpun dan dimasukkan ke dalam mekanisme sistem untuk diverifikasi, direkonsiliasi, dan diolah oleh petugas kepegawaian. Dalam konteks pengolahan uraian tugas di Ditjen Badilag MA-RI, dokumen masukan mencakup lembar kerja formulir pengajuan usulan informasi jabatan dari unit kerja, Surat Keputusan (SK) mutasi dan pengangkatan pegawai, serta arsip data riwayat jabatan lama (Rahman, Rambe, & Sinaga, 2024).

Sementara itu, dokumen keluaran (*output document*) adalah naskah dokumen final yang diterbitkan oleh sistem sebagai hasil akhir dari serangkaian tahapan manipulasi dan rekapitulasi data, yang diserahkan kepada pimpinan instansi maupun pihak eksternal sebagai bahan penetapan keputusan resmi. Dokumen keluaran dalam lingkup kajian ini meliputi Naskah Uraian Jabatan Pegawai yang telah divalidasi dan disahkan, Laporan Rekapitulasi Analisis Beban Kerja Tahunan, serta Peta Formasi Kebutuhan Pegawai Ditjen Badilag MA-RI (Eja, Tute, & Mando, 2022).

Untuk menyajikan tinjauan spesifikasi dokumen secara sistematis pada bab pembahasan, setiap dokumen masukan dan dokumen keluaran dibedah berdasarkan delapan parameter karakteristik standar:
1. **Nama Dokumen**: Nomenklatur resmi naskah dinas atau formulir kerja yang beredar.
2. **Fungsi Dokumen**: Peranan utama dari dokumen tersebut dalam mendukung rantai proses bisnis kepegawaian.
3. **Sumber Dokumen**: Unit kerja, subbagian, atau pejabat asal yang menerbitkan dokumen untuk pertama kali.
4. **Distribusi Dokumen**: Pejabat atau unit kerja tujuan yang menerima penyerahan berkas.
5. **Media Dokumen**: Media fisik atau elektronik yang dipergunakan, seperti kertas HVS berkop dinas atau berkas lembar sebar digital (*spreadsheet*).
6. **Jumlah Rangkap**: Kuantitas lembaran arsip fisik yang dicetak dalam satu siklus pengolahan berkas.
7. **Frekuensi Dokumen**: Intensitas peredaran dokumen dalam periode waktu tertentu (insidental mutasi, bulanan, atau reguler tahunan).
8. **Format/Bentuk Dokumen**: Penjelasan mengenai struktur kolom, nomor lampiran kedinasan, dan tata letak naskah dokumen yang berlaku (Rahman, Rambe, & Sinaga, 2024).

---

### 2.2.4. Kerangka Analisis Masalah Sistem Konvensional (Analisis PIECES)
Dalam rangka mengevaluasi efektivitas kinerja sistem berjalan secara menyeluruh dan mengidentifikasi akar kelemahan yang timbul dari praktik kerja manual, digunakan kerangka kerja evaluasi sistem yang dikenal sebagai Analisis PIECES (*Performance, Information, Economy, Control, Efficiency, Service*). Kerangka kerja ini membedah operasional organisasi ke dalam enam dimensi evaluasi kritis (Nasution, Safitri, & Adittra, 2025):

1. **Kinerja (*Performance*)**: Mengevaluasi kemampuan throughput sistem dalam menuntaskan volume pekerjaan serta mengukur waktu respon (*response time*) yang dibutuhkan saat memproses data. Pada sistem manual berbasis file Excel, kelemahan kinerja tampak dari lambatnya waktu kompilasi data formasi jabatan dan panjangnya antrean pemeriksaan fisik berkas di meja verifikator (Mahendra & Farisi, 2026).
2. **Informasi (*Information*)**: Menilai mutu informasi yang dihasilkan sistem yang sedang berjalan. Pada sistem berbasis lembar sebar manual, data uraian tugas rentan mengalami distorsi akibat salah ketik, tidak seragamnya rumusan tugas antar-subbagian, serta risiko kerusakan formula hitung beban kerja yang mengakibatkan laporan yang diterima pimpinan menjadi tidak akurat (Nasution, Safitri, & Adittra, 2025).
3. **Ekonomi (*Economy*)**: Menelaah implikasi biaya operasional dan pemanfaatan sumber daya anggaran. Pengelolaan dokumen manual menimbulkan pemborosan pengeluaran untuk pengadaan kertas (*paper-based*), biaya cetak tinta printer berkali-kali akibat revisi draf berulang, serta kebutuhan ruang perkantoran yang luas untuk menampung lemari-lemari arsip berkas fisik (Mahendra & Farisi, 2026).
4. **Pengendalian (*Control*)**: Memeriksa keandalan mekanisme proteksi, integritas data, dan keamanan berkas. Ketiadaan pembatasan hak akses berbasis peran (*role-based access control*) pada file Excel menyebabkan data sangat rentan diubah atau terhapus oleh pihak yang tidak berwenang tanpa meninggalkan jejak audit (*audit trail*) yang jelas (Nasution, Safitri, & Adittra, 2025).
5. **Efisiensi (*Efficiency*)**: Mengamati apakah tenaga kerja aparatur dan sarana operasional telah dimanfaatkan secara optimal. Sistem konvensional menuntut staf kepegawaian melakukan input ulang data yang sama berulang kali (*redundant data entry*) ke berbagai berkas terpisah, yang menghabiskan waktu produktif pegawai untuk pekerjaan administratif klerikal yang tidak bernilai tambah (Mahendra & Farisi, 2026).
6. **Pelayanan (*Service*)**: Mengukur tingkat kepuasan dan kualitas layanan administratif yang dirasakan oleh pegawai maupun unit kerja pemangku kepentingan. Kelambatan dalam penuntasan penetapan uraian jabatan dan formasi kebutuhan pegawai berakibat pada ketidakpastian pembagian beban tugas serta terhambatnya proses pengusulan promosi dan mutasi aparatur di lingkungan peradilan (Nasution, Safitri, & Adittra, 2025).

---

### 2.2.5. Analisis Manfaat Sistem Usulan
Perumusan rekomendasi proses bisnis baru berbasis sistem informasi harus selalu disertai dengan pembuktian kelayakan melalui analisis manfaat sistem (*benefit analysis*). Analisis ini bertujuan memperlihatkan secara objektif bahwa transformasi digital dari mekanisme manual menuju sistem otomatisasi mampu mendatangkan nilai tambah nyata dan efisiensi jangka panjang bagi instansi (Umam et al., 2026).

Nilai kemanfaatan dari sistem usulan diklasifikasikan ke dalam dua dimensi utama:

#### 1. Manfaat Berwujud (*Tangible Benefits*)
Manfaat berwujud adalah keuntungan operasional langsung yang dapat diukur dan dikuantifikasi ke dalam satuan nilai nominal atau angka matematis yang jelas, antara lain:
1. **Pengurangan Biaya Belanja ATK**: Meniadakan kebutuhan pencetakan draf berkas Anjab dan ABK berulang kali di atas kertas fisik, sehingga menghemat anggaran belanja kertas, tinta printer, dan map arsip perkantoran secara signifikan.
2. **Efisiensi Jam Kerja Staf Kepegawaian**: Terpangkasnya durasi kerja staf yang semula terbuang berhari-hari hanya untuk mengumpulkan, mencocokkan, dan menggabungkan puluhan berkas lembar sebar Excel dari berbagai subbagian. Waktu kerja yang berhasil dihemat dapat dialihkan untuk penuntasan tugas-tugas pembinaan aparatur lainnya.
3. **Penghematan Ruang Penyimpanan Fisik Kantor**: Mengurangi kebutuhan terhadap deretan lemari kabinet arsip berukuran besar di ruangan Bagian Kepegawaian, karena seluruh dokumen informasi jabatan telah terarsip secara elektronik di dalam pangkalan data terpusat (Umam et al., 2026).

#### 2. Manfaat Tidak Berwujud (*Intangible Benefits*)
Manfaat tidak berwujud adalah nilai tambah kualitatif yang dirasakan oleh aparatur dan organisasi yang tidak dapat dinilai secara instan dengan angka finansial, namun memiliki dampak fundamental terhadap keberhasilan reformasi birokrasi, antara lain:
1. **Peningkatan Akurasi dan Validitas Data Jabatan**: Perhitungan beban kerja, jam kerja efektif tahunan, dan kebutuhan formasi aparatur dikalkulasi secara presisi oleh sistem (*system-calculated*) tanpa risiko kesalahan rumus manual di lembar Excel.
2. **Kemudahan Akses dan Monitoring Real-Time**: Kepala Bagian Kepegawaian dan pimpinan unit dapat memantau progres pengisian uraian tugas di seluruh subbagian secara langsung dan transparan melalui layar dasbor tanpa perlu menunggu laporan manual.
3. **Peningkatan Kejelasan Peran dan Akuntabilitas Penugasan**: Setiap aparatur sipil negara di lingkungan Ditjen Badilag MA-RI memiliki rincian tugas pokok, bahan kerja, wewenang, dan tanggung jawab yang tegas, sehingga mencegah terjadinya tumpang tindih penugasan (*overlapping*) antarbawahan.
4. **Dukungan Terhadap Pengambilan Kebijakan Strategis**: Tersedianya data peta jabatan dan formasi kebutuhan pegawai yang mutakhir memungkinkan pimpinan merumuskan formasi seleksi CASN/PPPK dan mutasi pegawai berbasis data yang riil dan objektif.
5. **Peningkatan Kepuasan Kerja Pegawai**: Terwujudnya iklim kerja birokrasi yang modern, tertib, dan bebas dari kebingungan pembagian beban kerja berkat standardisasi sistem informasi yang terintegrasi (Nasution, Safitri, & Adittra, 2025; Umam et al., 2026).

---

## DAFTAR PUSTAKA (Kutipan Khusus Bab 2)

Eja, E., Tute, K. J., & Mando, L. B. F. (2022). Sistem Informasi Kepegawaian pada Kantor Dinas Transmigrasi dan Tenaga Kerja Kabupaten Ende Berbasis Web. *SATESI: Jurnal Sains Teknologi dan Sistem Informasi*, 2(2), 101–107. https://doi.org/10.54259/satesi.v2i2.1122

Fahlevi, R., Zuhri, M., & Hasan, F. (2024). Pemodelan Sistem Informasi Pelayanan Administrasi Menggunakan Unified Modeling Language. *J-SAKTI: Jurnal Sains Komputer dan Informatika*, 8(1), 112–121.

Kementerian Pendayagunaan Aparatur Negara dan Reformasi Birokrasi. (2020). *Peraturan Menteri Pendayagunaan Aparatur Negara dan Reformasi Birokrasi Republik Indonesia Nomor 1 Tahun 2020 tentang Pedoman Analisis Jabatan dan Analisis Beban Kerja*. Jakarta: KemenPANRB.

Mahendra, D. L., & Farisi, A. (2026). Perancangan dan Implementasi Sistem Informasi Kepegawaian pada PT. Rezeki Bersama Energi. *SATESI: Jurnal Sains Teknologi dan Sistem Informasi*, 6(1), 1–10. https://doi.org/10.54259/satesi.v6i1.6876

Nasution, A. B., Safitri, P., & Adittra, N. (2025). Rancang Bangun Sistem Pengaduan Masyarakat Berbasis Web di Kesbangpol Tebing Tinggi. *SATESI: Jurnal Sains Teknologi dan Sistem Informasi*, 5(1), 99–104. https://doi.org/10.54259/satesi.v5i1.4143

Rahman, O. F., Rambe, A. P., & Sinaga, I. A. (2024). Perancangan Sistem Informasi Absensi Pegawai di Kantor Pengacara. *SATESI: Jurnal Sains Teknologi dan Sistem Informasi*, 4(1), 78–83. https://doi.org/10.54259/satesi.v4i1.2639

Tonapa, J. F., & Malik, R. A. (2023). Penyusunan Analisis Jabatan dan Analisis Beban Kerja pada Seksi Penanganan Fakir Miskin Pedesaan di Dinas Sosial Provinsi Sulawesi Selatan. *ADMIT: Jurnal Administrasi Terapan*, 1(1), 1–10. https://doi.org/10.33509/admit.v1i1.1892

Umam, C., Kaluku, A. L., Man’narsyah, A., Lubis, B. O., & Sulthon, B. M. (2026). Perancangan Sistem Informasi Inventory Berbasis Web Menggunakan Metode Agile pada PT. Sun Kertas Prima. *SATESI: Jurnal Sains Teknologi dan Sistem Informasi*, 6(2), 80–86. https://doi.org/10.54259/satesi.v6i2.8704
