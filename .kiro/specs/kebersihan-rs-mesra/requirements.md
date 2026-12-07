# Requirements Document

## Introduction

Sistem Monitoring Pelayanan Kebersihan RS Mesra adalah aplikasi mobile berbasis Android (Flutter + Dart) dengan backend Laravel REST API dan MySQL. Sistem ini menggantikan proses pencatatan kebersihan berbasis lembar checklist fisik di Rumah Sakit Mesra menjadi sistem digital terpusat. Sistem memungkinkan petugas kebersihan melaporkan pekerjaan secara real-time dengan bukti foto, supervisor memantau dan memverifikasi seluruh kegiatan kebersihan, serta manajemen melihat rekap kinerja per area dan periode.

---

## Glossary

- **Sistem**: Sistem Monitoring Pelayanan Kebersihan RS Mesra secara keseluruhan, mencakup aplikasi mobile Flutter dan backend Laravel.
- **API**: Backend Laravel REST API yang menerima dan memproses seluruh permintaan dari aplikasi mobile.
- **Aplikasi**: Aplikasi mobile Android yang dibangun dengan Flutter + Dart.
- **Petugas**: Pengguna dengan peran petugas kebersihan yang bertanggung jawab melaksanakan dan melaporkan pekerjaan kebersihan.
- **Supervisor**: Pengguna dengan peran supervisor atau PIC yang bertanggung jawab membuat penugasan, memantau, dan memverifikasi laporan.
- **Manajemen**: Pengguna dengan peran manajemen yang memiliki akses ke ringkasan kinerja dan rekapitulasi data.
- **Area**: Ruangan atau wilayah di Rumah Sakit Mesra yang menjadi objek kegiatan kebersihan.
- **QR_Code**: Kode QR unik yang digenerate per Area dan digunakan untuk identifikasi Area saat Petugas melaporkan pekerjaan.
- **Penugasan**: Instruksi pekerjaan kebersihan yang diberikan Supervisor kepada Petugas tertentu, mencakup Area, tanggal, jam rencana, dan instruksi detail.
- **Laporan_Pekerjaan**: Formulir yang diisi Petugas setelah menyelesaikan pekerjaan kebersihan pada suatu Area, dilengkapi foto dokumentasi.
- **Laporan_Area_Kotor**: Laporan insidental yang dibuat Petugas untuk melaporkan kondisi Area yang memerlukan perhatian segera.
- **Verifikasi**: Tindakan Supervisor untuk meninjau dan memberikan keputusan (disetujui / minta revisi / ditolak) atas Laporan_Pekerjaan.
- **Token**: Bearer token yang diterbitkan oleh Laravel Sanctum sebagai bukti autentikasi sesi pengguna.
- **Timestamp_Server**: Waktu yang dicatat secara otomatis oleh API saat menerima permintaan, bukan waktu dari perangkat klien.
- **Status_Penugasan**: Nilai enum yang merepresentasikan kondisi Penugasan: `dijadwalkan`, `dikerjakan`, atau `selesai`.
- **Status_Laporan_Area_Kotor**: Nilai enum yang merepresentasikan kondisi Laporan_Area_Kotor: `baru`, `diproses`, atau `selesai`.
- **Status_Verifikasi**: Nilai enum yang merepresentasikan keputusan Supervisor: `disetujui`, `minta_revisi`, atau `ditolak`.
- **Prioritas**: Tingkat urgensi pada Laporan_Area_Kotor: `rendah`, `normal`, atau `tinggi`.
- **Periode**: Rentang tanggal (tanggal mulai dan tanggal selesai) yang digunakan sebagai filter rekapitulasi data.

---

## Requirements

### Requirement 1: Autentikasi Pengguna

**User Story:** Sebagai pengguna (Petugas, Supervisor, atau Manajemen), saya ingin dapat login dan logout menggunakan kredensial akun saya, sehingga hanya pengguna yang berwenang yang dapat mengakses fitur sesuai perannya.

#### Acceptance Criteria

1. WHEN pengguna mengirimkan email dan password yang valid, THE API SHALL mengembalikan Token autentikasi Laravel Sanctum beserta data peran pengguna dalam respons JSON.
2. WHEN pengguna mengirimkan email atau password yang tidak valid, THE API SHALL mengembalikan respons HTTP 401 beserta pesan kesalahan yang menjelaskan kegagalan autentikasi.
3. WHEN pengguna melakukan permintaan logout dengan Token yang valid, THE API SHALL mencabut Token tersebut sehingga Token tidak dapat digunakan kembali pada permintaan berikutnya.
4. WHEN pengguna mengirimkan permintaan ke endpoint yang dilindungi tanpa Token, THE API SHALL mengembalikan respons HTTP 401.
5. WHEN pengguna mengirimkan permintaan ke endpoint yang dilindungi dengan Token yang telah dicabut, THE API SHALL mengembalikan respons HTTP 401.
6. THE Aplikasi SHALL menyimpan Token secara lokal di perangkat sehingga pengguna tidak perlu login ulang setelah menutup dan membuka kembali Aplikasi.
7. WHEN Token yang tersimpan di Aplikasi tidak valid atau telah dicabut, THE Aplikasi SHALL mengarahkan pengguna ke halaman login.

---

### Requirement 2: Kontrol Akses Berbasis Peran

**User Story:** Sebagai pengelola sistem, saya ingin setiap peran pengguna hanya dapat mengakses fitur yang diizinkan, sehingga data dan operasi sensitif terlindungi dari akses yang tidak berwenang.

#### Acceptance Criteria

1. WHEN Petugas mengakses endpoint yang hanya diizinkan untuk Supervisor atau Manajemen, THE API SHALL mengembalikan respons HTTP 403.
2. WHEN Supervisor mengakses endpoint yang hanya diizinkan untuk Manajemen, THE API SHALL mengembalikan respons HTTP 403.
3. WHEN Manajemen mengakses endpoint yang hanya diizinkan untuk Supervisor atau Petugas, THE API SHALL mengembalikan respons HTTP 403.
4. THE Aplikasi SHALL menampilkan menu dan navigasi yang sesuai dengan peran pengguna yang sedang login.
5. WHILE Petugas sedang login, THE Aplikasi SHALL hanya menampilkan fitur: daftar Penugasan, pelaporan pekerjaan, dan Laporan_Area_Kotor.
6. WHILE Supervisor sedang login, THE Aplikasi SHALL hanya menampilkan fitur: pengelolaan Area, penugasan, verifikasi laporan, dan monitoring status.
7. WHILE Manajemen sedang login, THE Aplikasi SHALL hanya menampilkan fitur: ringkasan kinerja dan rekapitulasi data.

---

### Requirement 3: Pengelolaan Area

**User Story:** Sebagai Supervisor, saya ingin dapat menambah, mengubah, menonaktifkan, dan mengelola Area kebersihan beserta QR Code-nya, sehingga setiap Area yang perlu dipantau terdaftar dan dapat diidentifikasi oleh Petugas.

#### Acceptance Criteria

1. WHEN Supervisor mengirimkan permintaan pembuatan Area dengan nama dan deskripsi yang valid, THE API SHALL menyimpan Area baru dengan status aktif dan mengembalikan data Area beserta ID uniknya.
2. WHEN Supervisor mengirimkan permintaan pembuatan Area dengan nama yang sudah terdaftar, THE API SHALL mengembalikan respons HTTP 422 beserta pesan bahwa nama Area sudah digunakan.
3. WHEN Supervisor mengirimkan permintaan pembaruan data Area yang ada, THE API SHALL memperbarui data Area dan mengembalikan data Area terbaru.
4. WHEN Supervisor mengaktifkan Area yang sedang nonaktif, THE API SHALL memperbarui status Area menjadi aktif.
5. WHEN Supervisor menonaktifkan Area yang sedang aktif, THE API SHALL memperbarui status Area menjadi nonaktif sehingga Area tidak dapat dipilih pada pembuatan Penugasan baru.
6. THE API SHALL generate QR_Code unik untuk setiap Area pada saat Area dibuat.
7. WHEN Supervisor meminta data QR_Code suatu Area, THE API SHALL mengembalikan data QR_Code yang dapat dirender menjadi gambar QR oleh Aplikasi.
8. THE Aplikasi SHALL menampilkan gambar QR_Code yang dapat diunduh atau dicetak oleh Supervisor.
9. THE API SHALL mengembalikan daftar seluruh Area beserta status aktif/nonaktif ketika diminta oleh Supervisor.

---

### Requirement 4: Penugasan Kebersihan

**User Story:** Sebagai Supervisor, saya ingin dapat membuat dan memantau Penugasan kebersihan kepada Petugas tertentu dengan jadwal dan instruksi yang jelas, sehingga seluruh kegiatan kebersihan terencana dan dapat dipantau statusnya.

#### Acceptance Criteria

1. WHEN Supervisor mengirimkan permintaan pembuatan Penugasan dengan ID Petugas, ID Area aktif, tanggal, jam rencana, dan instruksi yang valid, THE API SHALL menyimpan Penugasan baru dengan Status_Penugasan `dijadwalkan` dan mengembalikan data Penugasan beserta ID uniknya.
2. WHEN Supervisor mengirimkan permintaan pembuatan Penugasan dengan ID Area yang nonaktif, THE API SHALL mengembalikan respons HTTP 422 beserta pesan bahwa Area tidak aktif.
3. WHEN Supervisor mengirimkan permintaan pembuatan Penugasan dengan ID Petugas yang tidak valid, THE API SHALL mengembalikan respons HTTP 422 beserta pesan bahwa Petugas tidak ditemukan.
4. WHEN Petugas mulai mengerjakan Penugasan (mengirimkan laporan pertama), THE API SHALL memperbarui Status_Penugasan menjadi `dikerjakan`.
5. WHEN Laporan_Pekerjaan untuk suatu Penugasan mendapatkan Status_Verifikasi `disetujui`, THE API SHALL memperbarui Status_Penugasan terkait menjadi `selesai`.
6. THE API SHALL mengembalikan daftar seluruh Penugasan beserta Status_Penugasan terkininya ketika diminta oleh Supervisor.
7. WHEN Supervisor meminta daftar Penugasan dengan filter Status_Penugasan tertentu, THE API SHALL mengembalikan hanya Penugasan yang sesuai filter tersebut.
8. WHEN Petugas meminta daftar Penugasan miliknya, THE API SHALL mengembalikan hanya Penugasan yang ditugaskan kepada Petugas tersebut.

---

### Requirement 5: Pelaporan Pekerjaan oleh Petugas

**User Story:** Sebagai Petugas, saya ingin dapat melaporkan hasil pekerjaan kebersihan saya dengan memindai QR Code Area, mengisi formulir, dan mengunggah foto, sehingga Supervisor dapat mengetahui pekerjaan telah dilaksanakan beserta buktnya.

#### Acceptance Criteria

1. WHEN Petugas memindai QR_Code Area yang valid menggunakan Aplikasi, THE Aplikasi SHALL mengidentifikasi Area yang sesuai dan menampilkan detail Area serta Penugasan aktif yang terkait.
2. WHEN Petugas memindai QR_Code yang tidak valid atau tidak dikenali, THE Aplikasi SHALL menampilkan pesan bahwa QR_Code tidak dikenali oleh Sistem.
3. WHEN Petugas mengirimkan Laporan_Pekerjaan dengan ID Penugasan yang valid, deskripsi hasil kerja, dan minimal satu foto dokumentasi, THE API SHALL menyimpan laporan dan mencatat Timestamp_Server pada saat permintaan diterima.
4. WHEN Petugas mengirimkan Laporan_Pekerjaan tanpa foto dokumentasi, THE API SHALL mengembalikan respons HTTP 422 beserta pesan bahwa foto dokumentasi wajib disertakan.
5. WHEN Petugas mengirimkan Laporan_Pekerjaan dengan ID Penugasan yang bukan miliknya, THE API SHALL mengembalikan respons HTTP 403.
6. THE API SHALL menolak unggahan foto yang ukurannya melebihi 5 MB per file dan mengembalikan respons HTTP 422 beserta pesan batas ukuran file.
7. THE API SHALL menolak unggahan file yang bukan bertipe JPEG, PNG, atau WEBP dan mengembalikan respons HTTP 422 beserta pesan format file yang diizinkan.
8. WHEN Petugas meminta daftar Laporan_Pekerjaan miliknya, THE API SHALL mengembalikan daftar laporan beserta Status_Verifikasi dan catatan verifikasi terkini dari Supervisor.

---

### Requirement 6: Pelaporan Area Kotor (Insidental)

**User Story:** Sebagai Petugas, saya ingin dapat melaporkan kondisi Area yang kotor secara insidental di luar jadwal Penugasan, sehingga Supervisor dapat segera menindaklanjuti kondisi yang memerlukan perhatian.

#### Acceptance Criteria

1. WHEN Petugas mengirimkan Laporan_Area_Kotor dengan ID Area, deskripsi kondisi, foto bukti, dan Prioritas yang valid, THE API SHALL menyimpan laporan dengan Status_Laporan_Area_Kotor `baru` dan mencatat Timestamp_Server.
2. WHEN Petugas mengirimkan Laporan_Area_Kotor tanpa foto bukti, THE API SHALL mengembalikan respons HTTP 422 beserta pesan bahwa foto bukti wajib disertakan.
3. WHEN Petugas mengirimkan Laporan_Area_Kotor dengan nilai Prioritas di luar `rendah`, `normal`, atau `tinggi`, THE API SHALL mengembalikan respons HTTP 422 beserta pesan nilai Prioritas yang valid.
4. WHEN Petugas meminta daftar Laporan_Area_Kotor yang pernah dibuatnya, THE API SHALL mengembalikan daftar laporan beserta Status_Laporan_Area_Kotor terkini.
5. THE Aplikasi SHALL memungkinkan Petugas memilih Prioritas laporan dari pilihan `rendah`, `normal`, atau `tinggi` sebelum mengirimkan Laporan_Area_Kotor.

---

### Requirement 7: Verifikasi Laporan Pekerjaan oleh Supervisor

**User Story:** Sebagai Supervisor, saya ingin dapat meninjau setiap Laporan_Pekerjaan yang masuk dan memberikan keputusan verifikasi beserta catatan, sehingga kualitas pekerjaan kebersihan dapat dikendalikan secara sistematis.

#### Acceptance Criteria

1. WHEN Supervisor meminta daftar Laporan_Pekerjaan yang belum diverifikasi, THE API SHALL mengembalikan daftar laporan dengan Status_Verifikasi `null` atau belum diputuskan, beserta foto dokumentasi dan Timestamp_Server-nya.
2. WHEN Supervisor mengirimkan keputusan verifikasi `disetujui` dengan ID Laporan_Pekerjaan yang valid, THE API SHALL memperbarui Status_Verifikasi laporan menjadi `disetujui` dan memperbarui Status_Penugasan terkait menjadi `selesai`.
3. WHEN Supervisor mengirimkan keputusan verifikasi `minta_revisi` beserta catatan yang tidak kosong, THE API SHALL memperbarui Status_Verifikasi laporan menjadi `minta_revisi` dan menyimpan catatan verifikasi.
4. WHEN Supervisor mengirimkan keputusan verifikasi `minta_revisi` tanpa catatan, THE API SHALL mengembalikan respons HTTP 422 beserta pesan bahwa catatan wajib diisi saat meminta revisi.
5. WHEN Supervisor mengirimkan keputusan verifikasi `ditolak` beserta catatan yang tidak kosong, THE API SHALL memperbarui Status_Verifikasi laporan menjadi `ditolak` dan menyimpan catatan verifikasi.
6. WHEN Supervisor mengirimkan keputusan verifikasi `ditolak` tanpa catatan, THE API SHALL mengembalikan respons HTTP 422 beserta pesan bahwa catatan wajib diisi saat menolak laporan.
7. WHEN Supervisor mencoba memverifikasi Laporan_Pekerjaan yang telah memiliki Status_Verifikasi `disetujui`, THE API SHALL mengembalikan respons HTTP 422 beserta pesan bahwa laporan sudah final.

---

### Requirement 8: Tindak Lanjut Laporan Area Kotor oleh Supervisor

**User Story:** Sebagai Supervisor, saya ingin dapat memperbarui status tindak lanjut Laporan_Area_Kotor, sehingga Petugas dan Manajemen mengetahui progres penanganan setiap laporan insidental.

#### Acceptance Criteria

1. WHEN Supervisor meminta daftar Laporan_Area_Kotor, THE API SHALL mengembalikan daftar laporan beserta Prioritas, Status_Laporan_Area_Kotor, foto bukti, Timestamp_Server, dan nama Petugas pelapor.
2. WHEN Supervisor memperbarui Status_Laporan_Area_Kotor ke `diproses` pada laporan dengan status `baru`, THE API SHALL memperbarui status tersebut dan mencatat waktu perubahan.
3. WHEN Supervisor memperbarui Status_Laporan_Area_Kotor ke `selesai` pada laporan dengan status `diproses`, THE API SHALL memperbarui status tersebut dan mencatat waktu perubahan.
4. WHEN Supervisor mencoba memperbarui Status_Laporan_Area_Kotor dengan transisi yang tidak valid (misal dari `selesai` ke `baru`), THE API SHALL mengembalikan respons HTTP 422 beserta pesan transisi status yang diizinkan.

---

### Requirement 9: Monitoring Real-Time oleh Supervisor

**User Story:** Sebagai Supervisor, saya ingin dapat memantau status seluruh Penugasan dan Laporan_Area_Kotor secara real-time melalui Aplikasi, sehingga saya dapat segera merespons kondisi yang memerlukan perhatian.

#### Acceptance Criteria

1. THE API SHALL menyediakan endpoint yang mengembalikan jumlah Penugasan per Status_Penugasan (`dijadwalkan`, `dikerjakan`, `selesai`) untuk hari ini ketika diminta oleh Supervisor.
2. THE API SHALL menyediakan endpoint yang mengembalikan jumlah Laporan_Area_Kotor per Status_Laporan_Area_Kotor (`baru`, `diproses`, `selesai`) ketika diminta oleh Supervisor.
3. WHEN Supervisor meminta daftar Penugasan dengan filter tanggal, THE API SHALL mengembalikan Penugasan pada tanggal yang diminta beserta Status_Penugasan dan nama Petugas yang ditugaskan.
4. THE Aplikasi SHALL menampilkan ringkasan status Penugasan dan Laporan_Area_Kotor pada halaman utama dashboard Supervisor.

---

### Requirement 10: Rekapitulasi dan Ringkasan Kinerja untuk Manajemen

**User Story:** Sebagai Manajemen, saya ingin dapat melihat ringkasan kinerja kegiatan kebersihan dan rekap per area atau periode, sehingga saya dapat mengevaluasi kualitas layanan kebersihan rumah sakit secara keseluruhan.

#### Acceptance Criteria

1. WHEN Manajemen meminta rekapitulasi dengan filter Periode (tanggal mulai dan tanggal selesai), THE API SHALL mengembalikan jumlah total Penugasan, jumlah Penugasan `selesai`, jumlah Penugasan `dijadwalkan`, dan jumlah Penugasan `dikerjakan` pada Periode tersebut.
2. WHEN Manajemen meminta rekapitulasi per Area dengan filter Periode, THE API SHALL mengembalikan data rekap per Area yang mencakup jumlah Penugasan selesai, jumlah Laporan_Area_Kotor, dan rata-rata waktu penyelesaian pada Periode tersebut.
3. WHEN Manajemen meminta riwayat kegiatan dengan filter Periode, THE API SHALL mengembalikan daftar Laporan_Pekerjaan yang disetujui beserta nama Petugas, nama Area, dan Timestamp_Server-nya, diurutkan dari yang terbaru.
4. WHEN Manajemen mengirimkan permintaan rekapitulasi dengan tanggal mulai yang lebih besar dari tanggal selesai, THE API SHALL mengembalikan respons HTTP 422 beserta pesan bahwa rentang tanggal tidak valid.
5. THE Aplikasi SHALL menampilkan data rekapitulasi dalam format yang dapat dibaca, mencakup grafik atau tabel ringkasan jumlah per status.

---

### Requirement 11: Validasi dan Integritas Data API

**User Story:** Sebagai pengelola sistem, saya ingin seluruh permintaan ke API divalidasi dengan ketat, sehingga data yang tersimpan di database selalu konsisten dan valid.

#### Acceptance Criteria

1. WHEN API menerima permintaan dengan field yang wajib tidak diisi (missing required field), THE API SHALL mengembalikan respons HTTP 422 beserta daftar field yang gagal validasi.
2. THE API SHALL mengembalikan seluruh respons dalam format JSON dengan header `Content-Type: application/json`.
3. WHEN terjadi kesalahan internal server yang tidak tertangani, THE API SHALL mengembalikan respons HTTP 500 beserta pesan kesalahan generik tanpa mengekspos detail implementasi atau stack trace.
4. THE API SHALL mencatat Timestamp_Server menggunakan waktu server (bukan waktu klien) pada setiap Laporan_Pekerjaan dan Laporan_Area_Kotor yang diterima.
5. FOR ALL operasi penulisan data (create/update), THE API SHALL mengembalikan data terbaru setelah operasi berhasil sehingga Aplikasi dapat memperbarui tampilan tanpa permintaan tambahan.
