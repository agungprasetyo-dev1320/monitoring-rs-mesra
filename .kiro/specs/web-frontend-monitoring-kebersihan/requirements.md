# Requirements Document

## Introduction

Aplikasi_Web ini adalah frontend web server-rendered (Laravel Blade + Tailwind CSS) untuk Sistem Monitoring Pelayanan Kebersihan RS Mesra, yang menghadirkan seluruh halaman untuk tiga peran (Petugas, Supervisor, Manajemen) di atas backend Laravel yang sudah berjalan. Aplikasi_Mobile Flutter tetap menjadi acuan desain utama: warna, tipografi, ikon, kartu statistik, tabel, navigasi, dan struktur halaman dipertahankan, termasuk Tema_Peran yang sudah terdefinisi di stylesheet proyek (Petugas teal, Supervisor biru, Manajemen ungu).

Aplikasi_Web menggunakan autentikasi sesi web (bukan Token API) dan membaca serta menulis data melalui model Eloquent dan aturan bisnis backend yang sama dengan API. Seluruh rute `/api`, token Sanctum, skema database, dan file foto yang sudah ada tetap berfungsi tanpa perubahan sehingga Aplikasi_Mobile dan koleksi Postman tidak terdampak. Halaman klien SPA yang ada saat ini di `resources/views/app.blade.php` (login token di localStorage) digantikan oleh halaman Blade server-rendered dengan Sesi_Web.

Lingkup halaman disesuaikan dengan fitur yang benar-benar tersedia pada backend: Penjadwalan petugas bulanan disediakan sebagai tampilan kalender bulanan yang diturunkan dari data Penugasan yang ada (tidak ada entitas jadwal baru). Laporan_Kekurangan termasuk dalam lingkup karena endpoint backend-nya sudah tersedia.

Pengerjaan dilakukan bertahap: (1) autentikasi sesi dan Layout_Utama, (2) dasbor ketiga peran, (3) halaman fitur per peran, dengan pengujian setiap tahap. Pengujian pada tiap tahap mencakup menjalankan kembali seluruh feature test backend untuk memastikan API tidak rusak.

---

## Glossary

- **Aplikasi_Web**: Frontend web server-rendered berbasis Laravel Blade + Tailwind CSS yang dibangun pada fitur ini, diakses pengguna melalui peramban.
- **API**: Backend REST API Laravel yang sudah ada pada prefiks rute `/api` dengan autentikasi token Sanctum.
- **Aplikasi_Mobile**: Aplikasi Flutter/Dart yang sudah ada, berperan sebagai acuan desain dan tetap berjalan di atas API yang sama.
- **Sesi_Web**: Sesi autentikasi berbasis cookie sesi Laravel pada rute web (`routes/web.php`), bukan Token API.
- **Halaman_Login**: Halaman Blade untuk memasukkan email dan password guna membuat Sesi_Web.
- **Halaman**: Satu tampilan Blade server-rendered pada Aplikasi_Web yang diakses melalui satu rute web.
- **Halaman_Dasbor**: Halaman pertama setelah login yang menampilkan ringkasan sesuai peran pengguna.
- **Layout_Utama**: Kerangka halaman setelah login, terdiri dari sidebar navigasi, topbar dengan judul halaman dan lencana peran, area konten, serta tombol keluar.
- **Tema_Peran**: Skema warna per peran yang sudah terdefinisi pada stylesheet proyek: Petugas (teal `#0f766e`), Supervisor (biru `#1e40af`), Manajemen (ungu `#4c1d95`).
- **Kartu_Statistik**: Komponen kartu ringkasan berisi label dan satu nilai numerik agregat (misal jumlah Penugasan `selesai` hari ini).
- **Notifikasi_Flash**: Pesan sukses/gagal sekali tampil setelah operasi tulis (redirect), maupun toast pada halaman web.
- **Petugas**: Pengguna berperan `petugas` yang melaksanakan dan melaporkan pekerjaan kebersihan.
- **Supervisor**: Pengguna berperan `supervisor` (PIC) yang mengelola petugas, area, penugasan, dan verifikasi.
- **Manajemen**: Pengguna berperan `manajemen` yang melihat ringkasan kinerja, statistik, dan rekapitulasi.
- **Area**: Ruangan atau wilayah RS Mesra dengan `kode_area`, `nama_area`, `jenis_area`, `lokasi`, dan `status_aktif`.
- **QR_Code**: Kode QR unik per Area (`qr_code_data`) yang dirender menjadi gambar QR.
- **Penugasan**: Instruksi kerja untuk satu Petugas pada satu Area dengan `tanggal_tugas`, `jam_mulai_rencana`, `jam_selesai_rencana`, `instruksi`, dan Status_Penugasan.
- **Status_Penugasan**: Enum kondisi Penugasan: `dijadwalkan`, `dikerjakan`, `selesai`.
- **Laporan_Pekerjaan**: Laporan Petugas atas satu Penugasan, berisi `catatan_pekerjaan`, Foto_Dokumentasi, `waktu_lapor`, penanda `terlambat`, dan Status_Laporan.
- **Status_Laporan**: Enum status Laporan_Pekerjaan: `menunggu`, `minta_revisi`, `disetujui`, `ditolak`.
- **Foto_Dokumentasi**: Berkas gambar (JPEG/PNG/WEBP, maksimum 5 MB per berkas) yang disimpan pada disk `public` backend dengan konvensi path yang sudah ada.
- **Laporan_Area_Kotor**: Laporan kondisi Area yang perlu perhatian, berisi Area, `deskripsi_kondisi`, foto, Prioritas, Petugas yang ditugaskan, foto bersih, dan Status_Tindak_Lanjut.
- **Prioritas**: Enum tingkat urgensi Laporan_Area_Kotor: `rendah`, `normal`, `tinggi`, `darurat`.
- **Status_Tindak_Lanjut**: Enum kondisi Laporan_Area_Kotor: `baru`, `diproses`, `selesai`.
- **Laporan_Kekurangan**: Laporan Petugas mengenai kekurangan barang kebersihan, berisi `nama_item`, `jumlah_dibutuhkan`, `satuan`, `catatan`, foto (maksimum 3), dan Status_Kekurangan.
- **Status_Kekurangan**: Enum kondisi Laporan_Kekurangan: `baru`, `diproses`, `selesai`.
- **Verifikasi**: Keputusan Supervisor atas Laporan_Pekerjaan dengan Status_Verifikasi dan `catatan_verifikasi`.
- **Status_Verifikasi**: Enum keputusan Verifikasi: `disetujui`, `minta_revisi`, `ditolak`.
- **Periode**: Rentang tanggal `dari` sampai `sampai` (inklusif) sebagai filter rekapitulasi dan statistik.
- **Kalender_Bulanan**: Tampilan Penugasan satu bulan per Petugas yang diturunkan langsung dari data Penugasan.
- **Timestamp_Server**: Waktu yang dicatat backend (bukan waktu peramban) pada setiap laporan yang diterima.

---

## Requirements

### Requirement 1: Autentikasi Sesi Web

**User Story:** Sebagai pengguna (Petugas, Supervisor, atau Manajemen), saya ingin login dan logout melalui Halaman_Login dengan Sesi_Web, sehingga saya dapat mengakses Aplikasi_Web dari peramban tanpa Token API.

#### Acceptance Criteria

1. WHEN pengguna mengirimkan email dan password yang valid untuk akun aktif pada Halaman_Login, THE Aplikasi_Web SHALL membuat Sesi_Web dan mengalihkan pengguna ke Halaman_Dasbor sesuai peran pengguna tersebut dalam satu respons redirect.
2. WHEN pengguna mengirimkan email atau password yang tidak valid pada Halaman_Login, THE Aplikasi_Web SHALL menampilkan kembali Halaman_Login beserta pesan kesalahan kredensial, dengan nilai email tetap terisi pada kolom input, dan tanpa membuat Sesi_Web.
3. WHEN pengguna dengan `status_aktif` bernilai nonaktif mengirimkan email dan password yang benar pada Halaman_Login, THE Aplikasi_Web SHALL menolak login dengan pesan bahwa akun tidak aktif dan tanpa membuat Sesi_Web.
4. WHEN pengguna yang belum memiliki Sesi_Web mengakses Halaman selain Halaman_Login, THE Aplikasi_Web SHALL mengalihkan pengguna ke Halaman_Login.
5. WHEN pengguna menekan tombol keluar pada Layout_Utama, THE Aplikasi_Web SHALL mengakhiri Sesi_Web dan mengalihkan pengguna ke Halaman_Login.
6. WHEN Sesi_Web telah diakhiri dan pengguna meminta Halaman terlindungi mana pun, THE Aplikasi_Web SHALL mengalihkan permintaan tersebut ke Halaman_Login tanpa menampilkan isi Halaman terlindungi.
7. WHEN permintaan POST dikirim tanpa token CSRF yang valid, THE Aplikasi_Web SHALL menolak permintaan tersebut dengan halaman error token (419) tanpa menjalankan aksi tulis apa pun, dan seluruh formulir POST pada Aplikasi_Web SHALL menyertakan token CSRF Laravel.

### Requirement 2: Kontrol Akses dan Menu Berbasis Peran

**User Story:** Sebagai pengelola sistem, saya ingin setiap peran hanya dapat mengakses Halaman dan operasi yang diizinkan, sehingga data dan operasi sensitif terlindungi di Aplikasi_Web.

#### Acceptance Criteria

1. WHILE Petugas sedang login pada Aplikasi_Web, THE Aplikasi_Web SHALL hanya menyediakan navigasi untuk Halaman milik Petugas dan menolak akses Halaman Supervisor serta Manajemen dengan halaman error 403.
2. WHILE Supervisor sedang login pada Aplikasi_Web, THE Aplikasi_Web SHALL hanya menyediakan navigasi untuk Halaman milik Supervisor dan menolak Halaman Petugas serta Manajemen dengan halaman error 403.
3. WHILE Manajemen sedang login pada Aplikasi_Web, THE Aplikasi_Web SHALL hanya menyediakan navigasi untuk Halaman milik Manajemen dan menolak Halaman Petugas serta Supervisor dengan halaman error 403.
4. WHEN permintaan dengan Sesi_Web satu peran mengarah ke rute web milik peran lain, THE Aplikasi_Web SHALL mengembalikan halaman error 403 tanpa menjalankan aksi tulis apa pun, dengan pemeriksaan peran dilakukan di sisi server pada setiap rute web terlindungi sehingga menyembunyikan tautan saja tidak cukup untuk membuka Halaman peran lain.

### Requirement 3: Layout Utama dan Navigasi dengan Tema Peran

**User Story:** Sebagai pengguna, saya ingin Layout_Utama yang konsisten dengan sidebar, topbar, dan Tema_Peran sesuai peran saya, sehingga navigasi Aplikasi_Web terasa menyatu dengan Aplikasi_Mobile.

#### Acceptance Criteria

1. WHEN login berhasil, THE Aplikasi_Web SHALL menerapkan Tema_Peran sesuai peran pengguna pada seluruh Halaman setelah login (warna sidebar, ikon, tombol utama, dan lencana peran).
2. THE Layout_Utama SHALL menampilkan nama lengkap, inisial nama, dan peran pengguna yang sedang login, serta tombol keluar yang mengakhiri Sesi_Web.
3. THE Layout_Utama SHALL menyoroti item menu aktif sesuai Halaman yang sedang dibuka.
4. WHILE lebar layar berada di bawah 1024 piksel, THE Layout_Utama SHALL menyembunyikan sidebar di balik tombol hamburger beserta overlay dan menampilkan sidebar ketika tombol ditekan.
5. THE Layout_Utama SHALL memuat tipografi Inter sebagai font utama seluruh Halaman.

### Requirement 4: Keselarasan Desain dengan Aplikasi Mobile

**User Story:** Sebagai pemilik produk, saya ingin tampilan Aplikasi_Web mempertahankan warna, tipografi, ikon, kartu statistik, tabel, dan struktur halaman Aplikasi_Mobile, sehingga pengguna tidak perlu belajar ulang.

#### Acceptance Criteria

1. THE Aplikasi_Web SHALL menggunakan Tema_Peran dan komponen gaya yang sudah terdefinisi pada stylesheet proyek (kartu statistik, tabel data, pil status, tombol, formulir) untuk seluruh Halaman.
2. THE Aplikasi_Web SHALL menampilkan setiap nilai Status_Penugasan, Status_Laporan, Status_Verifikasi, Status_Tindak_Lanjut, Status_Kekurangan, dan Prioritas sebagai pil status berwarna dengan label yang sama untuk nilai yang sama di seluruh tabel dan Halaman detail.
3. WHEN suatu Halaman membutuhkan komponen visual yang tidak ada padanannya pada Aplikasi_Mobile, THE Aplikasi_Web SHALL menggunakan gaya komponen proyek yang paling mendekati tanpa memperkenalkan palet warna baru.
4. THE Aplikasi_Web SHALL menampilkan setiap Kartu_Statistik dengan ikon, label, dan satu nilai numerik yang bersumber dari database, dengan nilai 0 tetap dirender sebagai angka 0.

### Requirement 5: Responsivitas Lintas Perangkat

**User Story:** Sebagai pengguna, saya ingin memakai Aplikasi_Web pada desktop, laptop, tablet, dan ponsel, sehingga saya dapat bekerja dari perangkat apa pun.

#### Acceptance Criteria

1. THE Aplikasi_Web SHALL menyertakan tag viewport dan kelas layout responsif Tailwind CSS pada setiap Halaman.
2. WHILE Halaman berisi tabel data ditampilkan pada layar sempit, THE Aplikasi_Web SHALL membuat tabel dapat digulir horizontal di dalam wadahnya tanpa menggeser seluruh Halaman secara horizontal.
3. WHILE Halaman berisi formulir multi-kolom ditampilkan pada tablet atau ponsel, THE Aplikasi_Web SHALL menyusun field formulir menjadi satu kolom dengan ukuran teks input tidak kurang dari 16 piksel sehingga dapat diisi dan dikirim tanpa zoom otomatis.
4. THE Aplikasi_Web SHALL menampilkan Foto_Dokumentasi dengan rasio aspek yang dipertahankan serta tautan yang membuka berkas aslinya pada ukuran penuh.

### Requirement 6: Dasbor Petugas

**User Story:** Sebagai Petugas, saya ingin dasbor yang merangkum tugas hari ini dan status laporan saya, sehingga saya tahu pekerjaan yang harus segera dikerjakan.

#### Acceptance Criteria

1. WHEN Petugas membuka Halaman_Dasbor, THE Aplikasi_Web SHALL menampilkan Kartu_Statistik jumlah Penugasan milik Petugas tersebut untuk hari ini (menurut tanggal server) yang dikelompokkan per Status_Penugasan, serta Kartu_Statistik jumlah Laporan_Pekerjaan miliknya per Status_Laporan, dengan setiap kartu tetap dirender meski nilainya 0.
2. WHEN Petugas membuka Halaman_Dasbor, THE Aplikasi_Web SHALL menampilkan daftar Penugasan miliknya untuk hari ini beserta Status_Penugasan dan tautan menuju Halaman detail tugas.
3. WHEN Petugas tidak memiliki Penugasan pada hari itu, THE Aplikasi_Web SHALL menampilkan keadaan kosong (empty state) pada bagian daftar tugas.
4. THE Aplikasi_Web SHALL menghitung seluruh nilai Kartu_Statistik dasbor Petugas dari database dengan pembatasan `id_petugas` sama dengan pengguna yang login.

### Requirement 7: Dasbor Supervisor

**User Story:** Sebagai Supervisor, saya ingin dasbor yang merangkum pelaksanaan penugasan hari ini dan kondisi laporan area kotor, sehingga saya dapat segera menindaklanjuti hal yang perlu perhatian.

#### Acceptance Criteria

1. WHEN Supervisor membuka Halaman_Dasbor, THE Aplikasi_Web SHALL menampilkan Kartu_Statistik jumlah Penugasan hari ini (menurut tanggal server) untuk setiap Status_Penugasan (`dijadwalkan`, `dikerjakan`, `selesai`) beserta jumlah totalnya, dengan kartu bernilai 0 tetap dirender.
2. WHEN Supervisor membuka Halaman_Dasbor, THE Aplikasi_Web SHALL menampilkan Kartu_Statistik jumlah Laporan_Area_Kotor untuk setiap Status_Tindak_Lanjut beserta jumlah totalnya, dengan kartu bernilai 0 tetap dirender.
3. WHEN Supervisor membuka Halaman_Dasbor, THE Aplikasi_Web SHALL menampilkan jumlah Laporan_Pekerjaan berstatus `menunggu` beserta tautan menuju Halaman verifikasi.
4. THE Aplikasi_Web SHALL menghitung seluruh nilai Kartu_Statistik dasbor Supervisor dengan memanggil fungsi agregasi backend yang sama dengan yang dipakai endpoint dasbor API, sehingga perubahan logika agregasi backend otomatis konsisten di kedua antarmuka.

### Requirement 8: Dasbor Manajemen

**User Story:** Sebagai Manajemen, saya ingin dasbor ringkasan kondisi layanan kebersihan hari ini, sehingga saya dapat menilai kinerja operasional secara cepat.

#### Acceptance Criteria

1. WHEN Manajemen membuka Halaman_Dasbor, THE Aplikasi_Web SHALL menampilkan Kartu_Statistik jumlah Petugas aktif dan total Petugas.
2. WHEN Manajemen membuka Halaman_Dasbor, THE Aplikasi_Web SHALL menampilkan Kartu_Statistik jumlah Penugasan hari ini per Status_Penugasan beserta jumlah Penugasan yang belum selesai (jumlah `dijadwalkan` ditambah `dikerjakan`).
3. WHEN Manajemen membuka Halaman_Dasbor, THE Aplikasi_Web SHALL menampilkan Kartu_Statistik jumlah Laporan_Pekerjaan `menunggu` verifikasi serta ringkasan kondisi kebersihan berupa jumlah Laporan_Area_Kotor per Status_Tindak_Lanjut.
4. THE Aplikasi_Web SHALL menghitung seluruh nilai Kartu_Statistik dasbor Manajemen dari database dengan agregasi yang identik dengan logika backend dasbor manajemen yang sudah ada.

### Requirement 9: Daftar dan Detail Tugas Petugas

**User Story:** Sebagai Petugas, saya ingin melihat daftar seluruh tugas saya beserta detailnya, sehingga saya tahu jadwal dan instruksi setiap pekerjaan.

#### Acceptance Criteria

1. WHEN Petugas membuka Halaman daftar tugas, THE Aplikasi_Web SHALL menampilkan hanya Penugasan dengan `id_petugas` sama dengan Petugas yang login, diurutkan berdasarkan `tanggal_tugas` terbaru.
2. WHEN Petugas menerapkan filter Status_Penugasan atau pencarian nama Area pada Halaman daftar tugas, THE Aplikasi_Web SHALL menampilkan hanya baris Penugasan miliknya yang cocok dengan filter tersebut.
3. WHEN Petugas membuka Halaman detail satu Penugasan miliknya, THE Aplikasi_Web SHALL menampilkan nama Area, kode Area, tanggal tugas, jam mulai dan jam selesai rencana, instruksi, Status_Penugasan, serta daftar Laporan_Pekerjaan terkait beserta Status_Laporan-nya.
4. WHEN Petugas membuka Halaman detail Penugasan milik Petugas lain, THE Aplikasi_Web SHALL menampilkan halaman error 403.
5. WHEN Petugas menekan tombol mulai kerja pada Penugasan miliknya berstatus `dijadwalkan`, memindai atau memasukkan QR_Code yang sesuai dengan Area Penugasan tersebut, dan waktu server telah mencapai `jam_mulai_rencana`, THE Aplikasi_Web SHALL mengubah Status_Penugasan menjadi `dikerjakan` dan menampilkan Notifikasi_Flash sukses.
6. IF QR_Code yang dipindai tidak sesuai dengan Area Penugasan, THEN THE Aplikasi_Web SHALL menampilkan pesan bahwa QR tersebut bukan untuk Area Penugasan bersangkutan tanpa mengubah Status_Penugasan.
7. IF tombol mulai kerja ditekan sebelum `jam_mulai_rencana` atau pada Penugasan yang sudah berstatus `dikerjakan` atau `selesai`, THEN THE Aplikasi_Web SHALL menampilkan pesan bahwa sesi belum dimulai atau tugas sudah dimulai/selesai tanpa mengubah Status_Penugasan.

### Requirement 10: Pelaporan Pekerjaan dan Unggah Dokumentasi

**User Story:** Sebagai Petugas, saya ingin mengirim, memperbaiki, dan menghapus laporan pekerjaan beserta foto dokumentasi melalui formulir web, sehingga Supervisor dapat memverifikasi pekerjaan saya.

#### Acceptance Criteria

1. WHEN Petugas mengirimkan formulir Laporan_Pekerjaan untuk Penugasan miliknya yang berstatus `dikerjakan`, dengan catatan pekerjaan dan minimal satu Foto_Dokumentasi valid, pada waktu server yang telah mencapai `jam_mulai_rencana`, THE Aplikasi_Web SHALL menyimpan laporan berstatus `menunggu` dengan Timestamp_Server, menyimpan foto pada konvensi path disk `public` backend, mengubah Status_Penugasan menjadi `selesai`, dan menampilkan Notifikasi_Flash sukses.
2. WHEN Petugas mengirimkan formulir Laporan_Pekerjaan tanpa foto, THE Aplikasi_Web SHALL menampilkan pesan validasi bahwa foto dokumentasi wajib disertakan tanpa menyimpan laporan dan tanpa mengubah Status_Penugasan.
3. WHEN Petugas mengunggah foto dengan tipe selain JPEG, PNG, atau WEBP atau ukuran melebihi 5 MB per berkas, THE Aplikasi_Web SHALL menampilkan pesan validasi format dan batas ukuran tanpa menyimpan berkas dan tanpa menyimpan laporan.
4. WHEN Status_Laporan satu Laporan_Pekerjaan milik Petugas bernilai `minta_revisi`, THE Halaman detail tugas SHALL menampilkan catatan Verifikasi Supervisor dan menyediakan formulir kirim ulang laporan (perbaikan catatan, penambahan foto, penghapusan foto) yang dikirimkan melalui aturan backend yang sudah ada.
5. WHEN Petugas mengirimkan formulir kirim ulang atau permintaan hapus untuk Laporan_Pekerjaan yang sudah diverifikasi, THE Aplikasi_Web SHALL menampilkan pesan bahwa laporan tidak dapat diubah atau dihapus karena sudah diverifikasi, tanpa mengubah data laporan.
6. WHEN Petugas menghapus Laporan_Pekerjaan miliknya yang berstatus `menunggu`, THE Aplikasi_Web SHALL menghapus baris laporan beserta seluruh berkas fotonya dari disk `public`, mengembalikan Status_Penugasan menjadi `dijadwalkan` bila Penugasan tersebut tidak memiliki laporan lain, dan menampilkan Notifikasi_Flash sukses.
7. WHEN Petugas mengirimkan formulir Laporan_Pekerjaan untuk Penugasan yang bukan miliknya, THE Aplikasi_Web SHALL menampilkan halaman error 403 tanpa menyimpan laporan.
8. IF formulir Laporan_Pekerjaan dikirim untuk Penugasan yang belum berstatus `dikerjakan` atau sebelum `jam_mulai_rencana`, THEN THE Aplikasi_Web SHALL menampilkan pesan bahwa tugas harus dimulai terlebih dahulu atau sesi belum dimulai tanpa menyimpan laporan.

### Requirement 11: Pelaporan Area Kotor dan Tindak Lanjut Petugas

**User Story:** Sebagai Petugas atau Supervisor, saya ingin membuat laporan kondisi Area kotor serta menindaklanjuti laporan yang ditugaskan kepada saya, sehingga kondisi Area yang perlu perhatian segera tertangani.

#### Acceptance Criteria

1. WHEN Petugas atau Supervisor mengirimkan formulir Laporan_Area_Kotor dengan Area aktif, deskripsi sepanjang 10 sampai 500 karakter, satu foto bukti JPEG/PNG/WEBP maksimum 5 MB, dan Prioritas valid — dengan Supervisor boleh menyertakan penugasan Petugas secara opsional, THE Aplikasi_Web SHALL menyimpan laporan berstatus `baru` dengan Timestamp_Server, menyimpan foto mengikuti konvensi path disk `public` backend, dan menampilkan Notifikasi_Flash sukses.
2. IF formulir Laporan_Area_Kotor dikirim dengan Prioritas di luar `rendah`, `normal`, `tinggi`, atau `darurat`, deskripsi kurang dari 10 karakter, berkas foto tidak valid, atau pengguna yang ditugaskan bukan berperan Petugas, THEN THE Aplikasi_Web SHALL menampilkan pesan validasi pada kolom terkait tanpa menyimpan laporan.
3. WHEN Petugas membuka Halaman daftar laporan area kotor miliknya, THE Aplikasi_Web SHALL menampilkan laporan yang dibuatnya sendiri dan laporan yang ditugaskan kepadanya, diurutkan dari waktu lapor terbaru, beserta foto, Prioritas, dan Status_Tindak_Lanjut, serta tetap merender daftar kosong secara normal ketika tidak ada laporan yang memenuhi kriteria tersebut.
4. WHEN Petugas yang ditugaskan mengunggah foto bersih yang valid untuk Laporan_Area_Kotor yang belum berstatus `selesai`, THE Aplikasi_Web SHALL menyimpan foto bersih beserta waktunya (mengganti berkas foto bersih lama bila ada), mengubah Status_Tindak_Lanjut menjadi `selesai`, dan menampilkan Notifikasi_Flash sukses.
5. WHEN Petugas mengunggah foto bersih untuk laporan yang tidak ditugaskan kepadanya, THE Aplikasi_Web SHALL menampilkan halaman error 403 tanpa mengubah laporan.
6. IF foto bersih dikirim untuk laporan yang sudah berstatus `selesai` atau berkasnya tidak valid, THEN THE Aplikasi_Web SHALL menampilkan pesan bahwa laporan sudah selesai atau pesan validasi berkas tanpa mengubah laporan.

### Requirement 12: Pelaporan Kekurangan Barang Kebersihan

**User Story:** Sebagai Petugas, saya ingin melaporkan kekurangan barang kebersihan beserta foto, sehingga Supervisor dapat memproses pengadaan atau penambahan barang.

#### Acceptance Criteria

1. WHEN Petugas mengirimkan formulir Laporan_Kekurangan dengan nama item maksimum 200 karakter, jumlah dibutuhkan antara 1 sampai 9999, satuan maksimum 50 karakter, catatan opsional maksimum 1000 karakter, dan paling banyak 3 foto valid, THE Aplikasi_Web SHALL menyimpan laporan berstatus `baru` dengan Timestamp_Server, menyimpan foto mengikuti konvensi path disk `public` backend, dan menampilkan Notifikasi_Flash sukses.
2. IF formulir Laporan_Kekurangan dikirim dengan jumlah dibutuhkan kosong, bernilai 0, melebihi 9999, dengan foto melebihi 3 berkas, atau dengan foto yang tidak valid (tipe selain JPEG/PNG/WEBP atau ukuran melebihi 5 MB per berkas), THEN THE Aplikasi_Web SHALL menampilkan pesan validasi pada kolom terkait tanpa menyimpan laporan.
3. WHEN Petugas membuka Halaman daftar laporan kekurangan miliknya, THE Aplikasi_Web SHALL menampilkan hanya laporan dengan `id_petugas` sama dengan Petugas yang login, diurutkan dari waktu lapor terbaru, beserta Status_Kekurangan.
4. WHEN Petugas menghapus Laporan_Kekurangan miliknya yang berstatus `baru`, THE Aplikasi_Web SHALL menghapus baris laporan beserta seluruh baris foto dan berkas fotonya dari disk `public`, lalu menampilkan Notifikasi_Flash sukses.
5. WHEN Petugas mengirimkan permintaan hapus Laporan_Kekurangan yang bukan miliknya, THE Aplikasi_Web SHALL menampilkan halaman error 403 tanpa menghapus laporan.
6. WHEN Petugas menghapus Laporan_Kekurangan miliknya yang sudah berstatus `diproses` atau `selesai`, THE Aplikasi_Web SHALL menampilkan pesan bahwa laporan tidak dapat dihapus karena sudah diproses tanpa menghapus laporan.

### Requirement 13: Riwayat dan Profil Pengguna

**User Story:** Sebagai pengguna, saya ingin melihat riwayat pekerjaan saya sendiri serta data profil akun saya, sehingga saya dapat menelusuri hasil kerja dan identitas saya di sistem.

#### Acceptance Criteria

1. WHEN Petugas membuka Halaman riwayat laporan pekerjaan, THE Aplikasi_Web SHALL menampilkan hanya Laporan_Pekerjaan miliknya, diurutkan dari Timestamp_Server terbaru, beserta Status_Laporan, catatan Verifikasi terkini, dan foto.
2. WHEN Supervisor membuka Halaman riwayat verifikasi tanpa filter, THE Aplikasi_Web SHALL menampilkan Laporan_Pekerjaan berstatus `disetujui`, `minta_revisi`, atau `ditolak` yang dilaporkan hari ini (menurut tanggal server), beserta Status_Verifikasi, catatan Verifikasi, nama Petugas, dan Timestamp_Server.
3. WHEN Supervisor menerapkan filter tanggal atau filter bulan dan tahun pada Halaman riwayat verifikasi, THE Aplikasi_Web SHALL menampilkan hanya Laporan_Pekerjaan terverifikasi yang Timestamp_Server-nya jatuh pada tanggal atau bulan dan tahun tersebut.
4. WHEN pengguna membuka Halaman profil, THE Aplikasi_Web SHALL menampilkan nama lengkap, email, peran, nomor telepon, dan status aktif akun pengguna yang sedang login dalam kondisi hanya-baca, tanpa kontrol pengubahan data akun di luar kemampuan backend yang hanya menyediakan pembacaan profil.

### Requirement 14: Pengelolaan Petugas oleh Supervisor

**User Story:** Sebagai Supervisor, saya ingin menambah, mengubah, menonaktifkan, mengaktifkan kembali, mereset password, dan menghapus akun Petugas, sehingga susunan personel kebersihan selalu mutakhir.

#### Acceptance Criteria

1. WHEN Supervisor membuka Halaman kelola petugas, THE Aplikasi_Web SHALL menampilkan seluruh pengguna berperan `petugas` (aktif maupun nonaktif) beserta nama lengkap, email, nomor telepon, dan status aktif, serta pencarian nama yang memfilter baris yang ditampilkan.
2. WHEN Supervisor mengirimkan formulir petugas baru dengan nama maksimum 100 karakter, email belum terdaftar, dan password minimal 8 karakter, THE Aplikasi_Web SHALL menyimpan akun berperan `petugas` dengan status aktif dan menampilkan Notifikasi_Flash sukses.
3. IF formulir petugas dikirim dengan email yang sudah terdaftar atau password kurang dari 8 karakter, THEN THE Aplikasi_Web SHALL menampilkan pesan validasi email sudah digunakan atau password terlalu pendek tanpa menyimpan akun.
4. WHEN Supervisor mengubah data satu Petugas (nama lengkap, email, atau nomor telepon) dengan email yang belum dipakai pengguna lain, THE Aplikasi_Web SHALL menyimpan perubahan tersebut dan menampilkan Notifikasi_Flash sukses.
5. WHEN Supervisor menekan tombol nonaktifkan atau aktifkan pada satu Petugas, THE Aplikasi_Web SHALL memperbarui `status_aktif` petugas tersebut, menampilkan status terbaru pada baris tabel, dan menampilkan Notifikasi_Flash sukses yang menyebut aksi yang dilakukan.
6. WHEN Supervisor menekan tombol reset password satu Petugas dan mengisi password baru minimal 8 karakter beserta konfirmasi yang sama, THE Aplikasi_Web SHALL menyimpan password baru tersebut sesuai aturan backend dan menampilkan Notifikasi_Flash sukses.
7. IF password baru kurang dari 8 karakter atau konfirmasinya tidak sama, THEN THE Aplikasi_Web SHALL menampilkan pesan validasi tanpa mengubah password petugas.
8. WHEN Supervisor menekan tombol hapus satu Petugas, THE Aplikasi_Web SHALL menampilkan dialog konfirmasi sebelum penghapusan dieksekusi dan menampilkan Notifikasi_Flash hasil penghapusan (sukses atau gagal); penghapusan tidak terjadi sebelum dialog dikonfirmasi.

### Requirement 15: Pengelolaan Area dan QR Code

**User Story:** Sebagai Supervisor, saya ingin mengelola Area kebersihan beserta QR_Code-nya, sehingga setiap Area terdaftar dan dapat diidentifikasi saat pelaporan.

#### Acceptance Criteria

1. WHEN Supervisor membuka Halaman kelola area, THE Aplikasi_Web SHALL menampilkan seluruh Area beserta kode, nama, jenis, lokasi, dan status aktif, serta pencarian nama dan kode Area yang memfilter baris yang ditampilkan.
2. WHEN Supervisor mengirimkan formulir Area baru dengan kode unik maksimum 50 karakter, nama unik sepanjang 3 sampai 150 karakter, jenis maksimum 100 karakter, dan lokasi opsional, THE Aplikasi_Web SHALL menyimpan Area berstatus aktif dengan QR_Code unik hasil generate backend dan menampilkan Notifikasi_Flash sukses.
3. IF formulir Area dikirim dengan nama atau kode yang sudah terdaftar atau nama kurang dari 3 karakter, THEN THE Aplikasi_Web SHALL menampilkan pesan validasi bahwa nama atau kode sudah digunakan atau nama terlalu pendek tanpa menyimpan Area.
4. WHEN Supervisor mengubah data satu Area (kode, nama, jenis, atau lokasi) dengan kode dan nama yang tidak dipakai Area lain, THE Aplikasi_Web SHALL menyimpan perubahan tersebut dan menampilkan Notifikasi_Flash sukses.
5. WHEN Supervisor membuka detail satu Area, THE Aplikasi_Web SHALL menampilkan data Area, gambar QR_Code yang dirender dari `qr_code_data`, serta tombol unduh gambar QR dan cetak QR.
6. WHEN Supervisor menekan tombol ubah status satu Area, THE Aplikasi_Web SHALL memperbarui `status_aktif` Area tersebut menjadi nilainya yang berlawanan dan hanya menyediakan Area aktif pada pilihan Area di formulir Penugasan baru.

### Requirement 16: Pengelolaan Penugasan oleh Supervisor

**User Story:** Sebagai Supervisor, saya ingin membuat, mengubah, menghapus, dan memantau Penugasan, sehingga seluruh pekerjaan kebersihan terencana dan terpantau statusnya.

#### Acceptance Criteria

1. WHEN Supervisor membuka Halaman kelola penugasan, THE Aplikasi_Web SHALL menampilkan seluruh Penugasan beserta nama Petugas, nama Area, tanggal, jam rencana, dan Status_Penugasan, diurutkan dari tanggal terbaru.
2. WHEN Supervisor menerapkan filter Status_Penugasan atau tanggal pada Halaman penugasan, THE Aplikasi_Web SHALL menampilkan hanya Penugasan yang cocok dengan filter tersebut.
3. WHEN Supervisor mengirimkan formulir Penugasan baru dengan Petugas berperan petugas, Area aktif, tanggal, jam mulai dan jam selesai berformat jam-menit, dan instruksi opsional maksimum 1000 karakter, THE Aplikasi_Web SHALL menyimpan Penugasan berstatus `dijadwalkan` dan menampilkan Notifikasi_Flash sukses.
4. IF formulir Penugasan dikirim dengan Area nonaktif, pengguna yang bukan Petugas, format jam tidak valid, atau kombinasi Petugas-Area-tanggal-jam mulai yang sama dengan Penugasan yang sudah ada, THEN THE Aplikasi_Web SHALL menampilkan pesan validasi yang sesuai (termasuk pesan duplikat) tanpa menyimpan Penugasan.
5. WHEN Supervisor mengubah jam mulai dan jam selesai rencana satu Penugasan berstatus `dijadwalkan`, THE Aplikasi_Web SHALL menyimpan perubahan tersebut dan menampilkan Notifikasi_Flash sukses.
6. IF Supervisor mengubah atau menghapus Penugasan yang sudah berstatus `dikerjakan` atau `selesai`, THEN THE Aplikasi_Web SHALL menampilkan pesan bahwa Penugasan tidak dapat diubah atau dihapus karena sudah dikerjakan atau selesai, tanpa mengubah atau menghapus Penugasan.
7. WHEN Supervisor menekan tombol hapus satu Penugasan berstatus `dijadwalkan`, THE Aplikasi_Web SHALL menampilkan dialog konfirmasi eksplisit dan hanya menghapus Penugasan setelah dialog dikonfirmasi, lalu menampilkan Notifikasi_Flash sukses.

### Requirement 17: Penjadwalan Petugas Bulanan

**User Story:** Sebagai Supervisor, saya ingin melihat Kalender_Bulanan Penugasan setiap Petugas, sehingga saya dapat merencanakan dan menyeimbangkan beban kerja bulanan.

#### Acceptance Criteria

1. WHEN Supervisor membuka Halaman penjadwalan bulanan tanpa memilih Petugas, THE Aplikasi_Web SHALL menampilkan Kalender_Bulanan bulan berjalan (menurut tanggal server) yang memuat seluruh Penugasan bulan tersebut beserta Status_Penugasan pada tanggal `tanggal_tugas` masing-masing.
2. WHEN Supervisor memilih satu Petugas pada Halaman penjadwalan, THE Aplikasi_Web SHALL menampilkan pada Kalender_Bulanan hanya Penugasan dengan `id_petugas` Petugas terpilih untuk bulan yang ditampilkan.
3. WHEN Supervisor berpindah ke bulan sebelumnya atau berikutnya pada Halaman penjadwalan, THE Aplikasi_Web SHALL menampilkan Kalender_Bulanan bulan tersebut tanpa membuat data jadwal tambahan di luar tabel Penugasan.
4. WHEN Supervisor menekan Penugasan pada Kalender_Bulanan, THE Aplikasi_Web SHALL mengarahkan ke Halaman detail Penugasan tersebut.
5. THE Halaman penjadwalan SHALL menyediakan pintasan menuju formulir Penugasan baru sehingga penambahan jadwal tetap melalui alur Penugasan.

### Requirement 18: Verifikasi Laporan Pekerjaan oleh Supervisor

**User Story:** Sebagai Supervisor, saya ingin meninjau Laporan_Pekerjaan yang menunggu beserta foto dan catatannya, lalu memberi keputusan verifikasi, sehingga kualitas pekerjaan kebersihan terkendali.

#### Acceptance Criteria

1. WHEN Supervisor membuka Halaman verifikasi, THE Aplikasi_Web SHALL menampilkan daftar Laporan_Pekerjaan berstatus `menunggu`, diurutkan dari waktu lapor paling lama, beserta nama Petugas, nama Area, catatan pekerjaan, penanda terlambat, Timestamp_Server, dan galeri foto dokumentasi.
2. WHEN Supervisor memilih keputusan `disetujui` pada satu laporan berstatus `menunggu`, THE Aplikasi_Web SHALL menyimpan Verifikasi tersebut, memperbarui Status_Laporan menjadi `disetujui`, mengubah Status_Penugasan terkait menjadi `selesai`, dan menampilkan Notifikasi_Flash sukses.
3. WHEN Supervisor memilih keputusan `minta_revisi` atau `ditolak` pada satu laporan dengan catatan tidak kosong maksimum 500 karakter, THE Aplikasi_Web SHALL menyimpan Verifikasi beserta catatannya, memperbarui Status_Laporan menjadi nilai keputusan tersebut, dan menampilkan Notifikasi_Flash sukses.
4. IF Supervisor memilih keputusan `minta_revisi` atau `ditolak` dengan catatan kosong, THEN THE Aplikasi_Web SHALL menampilkan pesan validasi bahwa catatan wajib diisi tanpa menyimpan Verifikasi dan tanpa mengubah Status_Laporan.
5. WHEN Supervisor membuka kembali laporan yang sudah berstatus `disetujui`, THE Aplikasi_Web SHALL menampilkan pesan bahwa laporan sudah final dan tidak menyediakan kontrol keputusan pada baris laporan tersebut.

### Requirement 19: Monitoring Pekerjaan dan Tindak Lanjut oleh Supervisor

**User Story:** Sebagai Supervisor, saya ingin memantau Laporan_Area_Kotor dan Laporan_Kekurangan beserta status tindak lanjutnya, sehingga setiap laporan mendapat penanganan sampai selesai.

#### Acceptance Criteria

1. WHEN Supervisor membuka Halaman monitoring laporan area kotor, THE Aplikasi_Web SHALL menampilkan seluruh Laporan_Area_Kotor, diurutkan dari waktu lapor terbaru, beserta nama Area, pelapor, Petugas yang ditugaskan, Prioritas, foto, Status_Tindak_Lanjut, dan Timestamp_Server.
2. WHEN Supervisor menugaskan satu pengguna berperan petugas pada Laporan_Area_Kotor, THE Aplikasi_Web SHALL menyimpan petugas tersebut, mengubah Status_Tindak_Lanjut menjadi `diproses` beserta waktu perubahan, dan menampilkan Notifikasi_Flash sukses.
3. IF Supervisor menugaskan pengguna yang bukan berperan petugas pada Laporan_Area_Kotor, THEN THE Aplikasi_Web SHALL menampilkan pesan validasi bahwa pengguna yang dipilih harus berperan petugas tanpa mengubah laporan.
4. WHEN Supervisor mengubah Status_Tindak_Lanjut dengan transisi valid (`baru` ke `diproses`, `diproses` ke `selesai`), THE Aplikasi_Web SHALL menyimpan status baru beserta waktu perubahan dan menampilkan Notifikasi_Flash sukses.
5. IF Supervisor mengubah Status_Tindak_Lanjut dengan transisi tidak valid, THEN THE Aplikasi_Web SHALL menampilkan pesan bahwa transisi status tidak diizinkan beserta transisi yang sah, tanpa mengubah laporan.
6. WHEN Supervisor membuka Halaman monitoring laporan kekurangan, THE Aplikasi_Web SHALL menampilkan seluruh Laporan_Kekurangan beserta foto dan Status_Kekurangan, menyediakan filter status, serta kontrol memperbarui status yang hanya mengizinkan transisi `baru` → `diproses` → `selesai` beserta kolom catatan respons; transisi tidak valid ditolak dengan pesan tanpa mengubah laporan.

### Requirement 20: Monitoring, Statistik, dan Rekapitulasi untuk Manajemen

**User Story:** Sebagai Manajemen, saya ingin melihat monitoring kondisi kebersihan, statistik kinerja Petugas, rekapitulasi, dan riwayat pekerjaan dalam Periode tertentu, sehingga saya dapat mengevaluasi kualitas layanan kebersihan rumah sakit.

#### Acceptance Criteria

1. WHEN Manajemen membuka Halaman monitoring kebersihan tanpa memilih Periode, THE Aplikasi_Web SHALL menampilkan ringkasan jumlah Laporan_Area_Kotor per Status_Tindak_Lanjut, daftar lima Area yang paling sering dilaporkan beserta jumlah laporannya, dan daftar laporan pada Periode 30 hari terakhir sampai hari ini.
2. WHEN Manajemen menerapkan filter status atau Periode pada Halaman monitoring kebersihan, THE Aplikasi_Web SHALL menampilkan hanya data yang cocok dengan filter tersebut.
3. WHEN Manajemen membuka Halaman statistik petugas dengan filter Periode, THE Aplikasi_Web SHALL menampilkan tabel satu baris per Petugas (termasuk Petugas nonaktif) berisi jumlah tugas diberikan, tugas selesai, laporan perlu diperbaiki, dan persentase penyelesaian dengan satu angka di belakang koma.
4. WHEN Manajemen menerapkan filter satu Petugas pada Halaman rekap, THE Aplikasi_Web SHALL membatasi seluruh nilai ringkasan, rekap per Area, dan riwayat hanya pada data Petugas tersebut.
5. WHEN Manajemen membuka Halaman rekap dengan Periode valid, THE Aplikasi_Web SHALL menampilkan Kartu_Statistik rekap Penugasan per Status_Penugasan dalam Periode (kartu bernilai 0 tetap dirender), tabel rekap per Area (total Penugasan, Penugasan selesai, jumlah Laporan_Area_Kotor), serta tabel riwayat Laporan_Pekerjaan `disetujui` diurutkan dari yang terbaru.
6. IF Manajemen mengirimkan Periode dengan tanggal `dari` lebih besar dari tanggal `sampai` atau tanpa mengisi salah satu tanggalnya pada Halaman monitoring kebersihan, statistik petugas, atau rekap, THEN THE Aplikasi_Web SHALL menampilkan pesan bahwa rentang tanggal tidak valid atau tanggal wajib diisi tanpa menjalankan kueri pada Halaman tersebut.

### Requirement 21: Validasi Formulir dan Notifikasi Operasi

**User Story:** Sebagai pengguna, saya ingin setiap formulir menampilkan kesalahan validasi per kolom dan setiap operasi tulis menampilkan Notifikasi_Flash hasilnya, sehingga saya selalu tahu status tindakan saya.

#### Acceptance Criteria

1. WHEN satu operasi tulis berhasil disimpan, THE Aplikasi_Web SHALL menampilkan Notifikasi_Flash sukses berisi pesan Indonesia yang menyebut entitas yang tersimpan.
2. WHEN backend mengembalikan kesalahan validasi pada satu operasi tulis, THE Aplikasi_Web SHALL menampilkan kembali formulir dengan nilai input yang sudah diisi serta pesan kesalahan pada kolom terkait.
3. WHEN backend mengembalikan kesalahan lain selain validasi, THE Aplikasi_Web SHALL menampilkan Notifikasi_Flash gagal berisi pesan kesalahan generik tanpa mengekspos detail teknis.
4. THE Aplikasi_Web SHALL menerapkan atribut validasi HTML (wajib diisi, tipe berkas, ukuran) pada input formulir sebagai lapisan pertama, dengan validasi server tetap menjadi penentu akhir.

### Requirement 22: Kompatibilitas API dan Integritas Data Tunggal

**User Story:** Sebagai pengelola sistem, saya ingin Aplikasi_Web berbagi backend dan database yang sama dengan API tanpa mengubah keduanya, sehingga Aplikasi_Mobile dan konsumen API lain tetap berfungsi dan tidak ada data ganda.

#### Acceptance Criteria

1. THE Aplikasi_Web SHALL menempatkan seluruh rutenya pada `routes/web.php` dengan Sesi_Web sehingga tidak ada satu pun rute `/api` yang berubah alamat, metode, atau aturan perannya.
2. THE Aplikasi_Web SHALL membaca dan menulis data melalui model Eloquent dan aturan bisnis backend yang sama dengan API, tanpa membuat tabel, kolom, atau sumber data baru untuk fitur yang sudah tersedia.
3. WHEN satu data dibuat atau diubah melalui Aplikasi_Web, THE data tersebut SHALL terlihat identik melalui endpoint `/api` terkait bagi pengguna berwenang, dan sebaliknya.
4. WHEN pengguna hanya membuka Halaman apa pun pada Aplikasi_Web, THE database SHALL tidak menambah, mengubah, atau menghapus baris pada tabel Area, Penugasan, Laporan_Pekerjaan, Verifikasi, Laporan_Area_Kotor, dan Laporan_Kekurangan.
5. WHEN Aplikasi_Web mengunggah Foto_Dokumentasi, THE berkas SHALL tersimpan pada disk `public` mengikuti konvensi path backend yang sudah ada sehingga URL foto tetap dapat diakses oleh API maupun web.

### Requirement 23: Pertahankan Artefak Lama dan Build Aset

**User Story:** Sebagai pengembang, saya ingin berkas proyek lama dan Aplikasi_Mobile tetap ada serta aset frontend tetap ter-build, sehingga referensi desain dan sistem berjalan tetap aman selama transisi.

#### Acceptance Criteria

1. THE Aplikasi_Web SHALL mempertahankan folder dan berkas proyek lama, termasuk berkas referensi Aplikasi_Mobile dan koleksi Postman, tanpa penghapusan sampai seluruh Halaman web lulus pengujian.
2. WHEN halaman SPA lama pada `resources/views/app.blade.php` digantikan oleh Halaman Blade server-rendered, THE Aplikasi_Web SHALL menjaga pipeline Vite tetap berfungsi sehingga perintah build aset frontend berhasil tanpa galat.
3. WHEN seluruh Halaman selesai dibangun pada satu tahap pengerjaan, THE pengembang SHALL menjalankan kembali feature test backend untuk API sebelum melanjutkan ke tahap berikutnya.
